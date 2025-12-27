<?php
// api/generate-behavior-report.php

// 1. 초기 설정 및 에러 핸들링
ob_start(); // 출력 버퍼링 시작

error_reporting(E_ALL);
ini_set('display_errors', 0); // 화면에 에러 표시 금지
ini_set('log_errors', 1);     // 에러 로그에만 기록

header('Content-Type: application/json; charset=utf-8');

// Config 로드
require_once '../includes/config.php';

// 버퍼 비우기 (Config 파일 등의 공백 제거)
ob_clean();

// 세션 체크 (Robust Version)
if (session_status() == PHP_SESSION_NONE) {
    session_start();
}
if (!isset($_SESSION['user_id'])) {
    ob_end_clean();
    echo json_encode(['success' => false, 'message' => 'Unauthorized'], JSON_UNESCAPED_UNICODE);
    exit;
}

// Release session lock immediately so other pages can load while AI is thinking
session_write_close();

// Prevent script from dying if user closes tab (crucial for long batches)
ignore_user_abort(true);
set_time_limit(600); // 10 minutes limit

// 2. DB 연결
$host = $db_config['host'];
$dbname = $db_config['dbname'];
$username_db = $db_config['username'];
$password_db = $db_config['password'];

try {
    $pdo = new PDO("mysql:host=$host;dbname=$dbname;charset=utf8mb4", $username_db, $password_db);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch (PDOException $e) {
    ob_end_clean();
    echo json_encode(['success' => false, 'message' => 'DB Connection Failed'], JSON_UNESCAPED_UNICODE);
    exit;
}

// 3. 입력값 처리
$input = json_decode(file_get_contents('php://input'), true);
$response_ids = $input['response_ids'] ?? [];
$selected_model = $input['model'] ?? 'gemini';
$embellish = $input['embellish'] ?? false; // Input from frontend

if (empty($response_ids)) {
    ob_end_clean();
    echo json_encode(['success' => false, 'message' => 'No response IDs provided'], JSON_UNESCAPED_UNICODE);
    exit;
}

// Tables
$responses_table = 'behavior_responses';
$students_table = 'students';
$questions_table = 'behavior_questions';
$generated_table = 'behavior_generated';
$settings_table = 'gasespecial_settings';

// ----------------------------------------------------------------
// 4. API Key Logic (Robust with Fallbacks - Copied from Club Reports)
// ----------------------------------------------------------------
$db_keys = [];
global $ai_config; // Ensure visibility
if (!isset($ai_config)) {
    $ai_config = [];
}

try {
    // Try to fetch settings as key-value pairs
    $stmt_settings = $pdo->query("SELECT setting_key, setting_value FROM $settings_table WHERE setting_key IN ('claude_api_key', 'gemini_api_key')");
    while ($row = $stmt_settings->fetch(PDO::FETCH_ASSOC)) {
        $db_keys[$row['setting_key']] = $row['setting_value'];
    }
} catch (Exception $e) {
    // Fallback: If table schema is old (only 'api_key' column), use it as fallback Gemini/Claude key
    try {
        $stmt = $pdo->query("SELECT api_key FROM $settings_table LIMIT 1");
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        if ($row) {
            $db_keys['gemini_api_key'] = $row['api_key']; // Default fallback
        }
    } catch (Exception $e2) {
    }
}

// Merge Logic
if (empty($ai_config['claude_api_key']) && !empty($db_keys['claude_api_key'])) {
    $ai_config['claude_api_key'] = $db_keys['claude_api_key'];
}
if (empty($ai_config['gemini_api_key']) && !empty($db_keys['gemini_api_key'])) {
    $ai_config['gemini_api_key'] = $db_keys['gemini_api_key'];
}

$active_api_key = '';

if ($selected_model === 'gemini') {
    $active_api_key = isset($ai_config['gemini_api_key']) ? trim($ai_config['gemini_api_key']) : '';
    // HARD FALLBACK
    if (empty($active_api_key)) {
        $active_api_key = 'AIzaSyC4u5e0AKBVuRKCORmbL-ZZ_UnAoZKPxVg';
    }
} else {
    // Claude
    $active_api_key = isset($ai_config['claude_api_key']) ? trim($ai_config['claude_api_key']) : '';
}

if (empty($active_api_key)) {
    ob_end_clean();
    echo json_encode(['success' => false, 'message' => "API Key for $selected_model is missing."]);
    exit;
}

// ----------------------------------------------------------------
// 4.5. Point Deduction Logic (Synced)
// ----------------------------------------------------------------
$stmt_u = $pdo->prepare("SELECT points, personal_api_key FROM users WHERE user_id = ?");
$stmt_u->execute([$_SESSION['user_id']]);
$u_info = $stmt_u->fetch(PDO::FETCH_ASSOC);

$cost = 50;
$personal_key = trim($u_info['personal_api_key'] ?? '');
$is_personal = !empty($personal_key);

// Logic: If user has personal key -> Use it (Free). Else -> Deduct Points.
$active_api_key_final = '';

if ($is_personal) {
    $active_api_key_final = $personal_key;
} else {
    // Check Points
    if (($u_info['points'] ?? 0) < $cost) {
        ob_end_clean();
        echo json_encode(['success' => false, 'code' => 'insufficient_points', 'message' => "포인트가 부족합니다. (필요: {$cost}P, 보유: " . ($u_info['points'] ?? 0) . "P)"]);
        exit;
    }

    // Deduct
    require_once '../includes/functions.php';
    if (!changePoints($_SESSION['user_id'], -$cost, 'ai_use', '행동발달 세특 생성 (AI)')) {
        ob_end_clean();
        echo json_encode(['success' => false, 'message' => "포인트 차감 실패"]);
        exit;
    }
    $active_api_key_final = $active_api_key; // Server key
}
$active_api_key = $active_api_key_final;

// ---------------------------------------------------------
// 함수 정의
// ---------------------------------------------------------

function callClaude($api_key, $model, $prompt, $max_tokens)
{
    $ch = curl_init('https://api.anthropic.com/v1/messages');
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_POST => true,
        CURLOPT_POSTFIELDS => json_encode([
            'model' => $model,
            'max_tokens' => $max_tokens,
            'messages' => [['role' => 'user', 'content' => $prompt]]
        ]),
        CURLOPT_HTTPHEADER => [
            'Content-Type: application/json',
            'x-api-key: ' . $api_key,
            'anthropic-version: 2023-06-01'
        ],
        CURLOPT_TIMEOUT => 90,
        CURLOPT_SSL_VERIFYPEER => true
    ]);

    $result = curl_exec($ch);
    $err = curl_error($ch);
    $http_code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);

    if ($err)
        return ['error' => true, 'message' => $err];
    if ($http_code !== 200)
        return ['error' => true, 'http_code' => $http_code, 'response' => $result];

    return json_decode($result, true);
}

function callGemini($api_key, $model, $prompt)
{
    // Use v1beta endpoint for experimental models
    $url = "https://generativelanguage.googleapis.com/v1beta/models/{$model}:generateContent?key={$api_key}";

    $ch = curl_init($url);
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_POST => true,
        CURLOPT_POSTFIELDS => json_encode([
            'contents' => [
                [
                    'parts' => [['text' => $prompt]]
                ]
            ],
            'generationConfig' => [
                'temperature' => 0.7,
                'maxOutputTokens' => 4000
            ]
        ]),
        CURLOPT_HTTPHEADER => ['Content-Type: application/json'],
        CURLOPT_TIMEOUT => 90,
        CURLOPT_SSL_VERIFYPEER => true
    ]);

    $result = curl_exec($ch);
    $err = curl_error($ch);
    $http_code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);

    if ($err)
        return ['error' => true, 'message' => $err];
    if ($http_code !== 200)
        return ['error' => true, 'http_code' => $http_code, 'response' => $result];

    return json_decode($result, true);
}


// 행동발달세특 프롬프트 생성 함수
// 행동발달세특 프롬프트 생성 함수
function getBehaviorPrompt($academic_year, $target_bytes = 1000, $response_quality = 'medium', $embellish = false, $student_name = '')
{
    $prompt = "당신은 고등학교 담임교사입니다.\n";
    $prompt .= "학년도: {$academic_year}학년도\n";
    $prompt .= "행동특성 및 종합의견을 학교생활기록부 기재요령에 따라 작성하세요.\n\n";

    $prompt .= "**[필수 작성 규칙 - 절대 준수]**\n";

    if ($embellish) {
        // Polishing Mode: Relaxed rules
        $prompt .= "1. **내용 풍성하게 포장(중요)**: 학생이 제공한 키워드를 바탕으로, 긍정적이고 교육적인 표현을 사용하여 내용을 풍성하게 부풀려 작성하세요.\n";
        $prompt .= "   - 단편적인 사실도 교육적 의미를 부여하여 멋지게 서술하세요.\n";
        $prompt .= "   - 문맥상 자연스럽다면 관련된 긍정적 태도를 유추하여 포함해도 좋습니다.\n";
    } else {
        // Strict Mode (Default)
        $prompt .= "1. **없는 내용 창조 금지 (매우 중요)**: 학생이 언급하지 않은 활동, 독서, 봉사 내용을 절대로 지어내지 마세요. 입력이 적으면 적은 대로 작성하세요.\n";
    }

    $prompt .= "2. **문체**: 반드시 '~함', '~임', '~보임', '~나타냄' 등의 명사형 종결어미로 끝내세요. ('~습니다' 금지)\n";

    if ($student_name) {
        $prompt .= "3. **이름 언급 금지**: 학생 이름('$student_name')을 절대 문장에 포함하지 마세요.\n";
    } else {
        $prompt .= "3. **이름 언급 금지**: 학생 이름을 절대 문장에 포함하지 마세요.\n";
    }
    $prompt .= "4. **서두 생략**: '이 학생은...' 같은 서두 떼고 바로 본론을 시작하세요.\n";
    $prompt .= "5. **긍정적 서술**: 단점보다는 장점과 성장 가능성을 중심으로 작성하세요.\n\n";

    $prompt .= "**[작성 예시]**\n";
    $prompt .= "급우들 간의 의견 충돌 시 중재 역할을 하며 원만한 해결책을 모색함. 책임감이 강하여 맡은 1인 1역 활동을 성실히 수행함.\n\n";

    $prompt .= "**구체적 작성 방법:**\n";
    if ($embellish) {
        $prompt .= "- 학생의 잠재력을 최대한 돋보이게 표현\n";
        $prompt .= "- 미사여구와 교육적 용어를 적절히 혼합하여 세련된 문장 구성\n";
    } else {
        $prompt .= "- 학생 응답에 명시된 구체적 활동과 경험만 활용\n";
        $prompt .= "- '관찰된 사실'을 중심으로 객관적 서술\n";
    }
    $prompt .= "- 교사가 직접 관찰 가능한 학교 내 활동만 기록\n";
    $prompt .= "- 추상적 표현보다 구체적 행동 서술\n\n";

    $prompt .= "**절대 사용 금지 (학교생활기록부 기재요령):**\n\n";

    $prompt .= "1. 수상 관련 모든 표현:\n";
    $prompt .= "   - 수상, 입상, 시상, 표창, 포상, 상장\n";
    $prompt .= "   - 금상, 은상, 동상, 대상, 우수상, 장려상\n";
    $prompt .= "   - 다독상, 선행상, 모범상 등 모든 상 관련 용어\n\n";

    $prompt .= "2. 대회 관련 모든 표현:\n";
    $prompt .= "   - 대회, 경연, 경시, 콘테스트, 토너먼트\n";
    $prompt .= "   - 대회참가, 대회출전, 예선, 본선 등\n\n";

    $prompt .= "3. 서열화 표현:\n";
    $prompt .= "   - 1등, 2등, 최고, 최우수, 최상위\n";
    $prompt .= "   - 상위권, 하위권, 우선순위, 톱클래스\n\n";

    $prompt .= "4. 임원 활동 표현:\n";
    $prompt .= "   - 반장, 부반장, 회장, 부회장, 부장, 차장\n";
    $prompt .= "   - 학생회, 학급임원 등 (단, 역할 수행 태도는 가능)\n\n";

    $prompt .= "5. 과장된 수식어:\n";
    $prompt .= "   - 매우, 아주, 대단히, 엄청, 굉장히\n";
    $prompt .= "   - 특별히, 유독, 월등히, 극도로\n\n";

    $prompt .= "6. 추상적 능력 표현:\n";
    $prompt .= "   - 훌륭한, 뛰어난, 우수한, 탁월한, 완벽한\n";
    $prompt .= "   - 놀라운, 감탄스러운, 독보적인, 일류의\n\n";

    $prompt .= "7. 의미 없는 수식어:\n";
    $prompt .= "   - 보임, 드러냄, 발휘함, 갖춤, 나타냄\n";
    $prompt .= "   - 다양한, 여러, 각종, 자신만의, 독특한\n\n";

    $prompt .= "8. 사교육 유발 요인:\n";
    $prompt .= "   - 학원, 과외, 사교육, 어학연수, 해외활동\n";
    $prompt .= "   - 자격증, 인증서, 토익, 토플 등\n\n";

    $prompt .= "9. 미래 예측 표현:\n";
    $prompt .= "   - ~할 것이다, ~이 기대된다, ~될 것으로 보인다\n\n";

    $prompt .= "10. 학습 결과물 직접 인용:\n";
    $prompt .= "    - 소감문에서, 보고서에서, 과제에서, 작품에서\n\n";

    $prompt .= "**작성 예시:**\n\n";

    $prompt .= "[좋은 예시 - 구체적 관찰 기반]\n";
    $prompt .= "학생: '학급 청소를 열심히 하고, 친구가 아플 때 보건실에 데려다 줬어요'\n";
    $prompt .= "행동발달: \"학급 청소 시간에 솔선수범하여 교실 환경 개선에 기여함. 몸이 불편한 급우를 보건실까지 안내하며 친구를 배려하는 따뜻한 마음을 실천함.\"\n\n";

    $prompt .= "[나쁜 예시 - 금지어 사용]\n";
    $prompt .= "❌ \"다양한 활동에서 뛰어난 리더십을 발휘하며 최우수한 성과를 거둠\"\n";
    $prompt .= "❌ \"여러 대회에 참가하여 우수한 결과를 얻음\"\n";
    $prompt .= "❌ \"반장으로서 탁월한 능력을 보여줌\"\n\n";

    $prompt .= "[올바른 예시 - 행동 중심]\n";
    $prompt .= "✅ \"급우들 간의 의견 충돌 시 중재 역할을 하며 원만한 해결책을 모색함\"\n";
    $prompt .= "✅ \"수업 준비를 철저히 하고 토론 활동에서 근거를 바탕으로 의견을 제시함\"\n";
    $prompt .= "✅ \"시간 약속을 잘 지키며 맡은 일에 대한 책임감이 강함\"\n\n";

    $prompt .= "**응답이 부족한 경우 처리:**\n";
    $prompt .= "- 구체적 내용이 없으면: '성실한 학교생활을 함'\n";
    $prompt .= "- '없음'이나 'ㅡ' 응답은: 해당 영역 생략\n";
    $prompt .= "- 짧은 응답도: 과장하지 말고 있는 그대로만 활용\n\n";

    $prompt .= "**중요한 기재 원칙:**\n";
    $prompt .= "- 교사가 직접 관찰한 학교생활 내용만 기재\n";
    $prompt .= "- 학생 응답을 바탕으로 하되 교육적 관점에서 재구성\n";
    $prompt .= "- 구체적 행동과 태도 변화에 집중\n";
    $prompt .= "- 학생의 개별적 특성이 드러나도록 작성\n";
    $prompt .= "- 다른 항목(세특, 창의적체험활동 등)과 중복 방지\n\n";

    $prompt .= "**출력 형식 (매우 중요):**\n";
    $prompt .= "- 절대 '[00000 이름]' 같은 학생 정보를 첫 줄에 적지 마세요.\n";
    $prompt .= "- 오직 생성된 '행동특성 및 종합의견' 본문 내용만 출력하세요.\n";
    $prompt .= "- 마크다운이나 **굵게** 표시를 사용하지 말고 평문으로만 작성하세요.\n";

    return $prompt;
}


// 5. 생성 루프 실행
$generated_count = 0;
$errors = [];
$warnings = [];

foreach ($response_ids as $rid) {
    $stmt = $pdo->prepare("SELECT r.*, s.name, s.student_number FROM $responses_table r LEFT JOIN $students_table s ON r.student_id = s.id WHERE r.id = ?");
    $stmt->execute([$rid]);
    $data = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$data) {
        $errors[] = "ID $rid not found";
        continue;
    }

    $cls = $data['class_name'];
    $info = "[{$data['student_number']} {$data['name']}]";
    $responses = json_decode($data['responses'], true);

    // Call with Academic Year (Default to current) and Target Bytes (1500)
    $prompt = getBehaviorPrompt(date('Y'), 1500, 'medium', $embellish, $data['name']) . "\n\n학생 정보: $info\n학급: $cls\n\n학생 응답:\n";
    if ($responses) {
        $q_map = [];
        $stmt_q = $pdo->query("SELECT id, question_text FROM $questions_table");
        while ($q = $stmt_q->fetch(PDO::FETCH_ASSOC))
            $q_map[$q['id']] = $q['question_text'];

        foreach ($responses as $qid => $ans) {
            $qt = $q_map[$qid] ?? "질문";
            $prompt .= "Q: $qt\n A: $ans\n\n";
        }
    } else {
        $prompt .= "(내용 없음)\n";
    }

    // Stronger Prompt Enforcement for Noun Endings
    $prompt .= "\n**[필수 출력 형식 - 절대 준수]**\n";
    $prompt .= "1. **문장 끝맺음**: 무조건 '~함', '~임', '~보임', '~나타냄' 등으로 끝내세요. ('~습니다', '~해요', '~이다' 절대 금지)\n";
    $prompt .= "2. **이름 언급 금지**: 학생 이름('$data[name]')을 절대 문장에 포함하지 마세요. 주어 생략하고 바로 행동부터 서술하세요.\n";
    $prompt .= "3. **바로 본론 시작**: '이 학생은...' 같은 서두 떼고 바로 '학급 내에서...' 처럼 작성하세요.\n";

    $res_text = "";
    if ($selected_model === 'gemini') {
        global $ai_config;
        $active_api_key = isset($ai_config['gemini_api_key']) ? trim($ai_config['gemini_api_key']) : '';

        // Fallback to database key if config key is empty and DB key looks valid
        if (empty($active_api_key) && !empty($db_key) && strpos($db_key, 'AIza') === 0) {
            $active_api_key = trim($db_key);
        }

        // HARD FALLBACK: If still empty, use the user-provided working key
        if (empty($active_api_key)) {
            $active_api_key = 'AIzaSyC4u5e0AKBVuRKCORmbL-ZZ_UnAoZKPxVg';
        }
        // Keeping verified experimental model 'gemini-2.0-flash-exp'
        // If user explicitly wants 2.5, they can change it here, but 2.0 is the safer known-working one.
        $resp = callGemini($active_api_key, 'gemini-2.5-flash', $prompt);

        if (!isset($resp['error']) && isset($resp['candidates'][0]['content']['parts'][0]['text'])) {
            $res_text = trim($resp['candidates'][0]['content']['parts'][0]['text']);
        } else {
            $msg = $resp['message'] ?? 'Unknown Gemini Error';
            if (isset($resp['response'])) {
                // Return detailed error response for debugging
                $msg .= " (" . substr(print_r($resp['response'], true), 0, 200) . ")";
            }
            $errors[] = "Gemini Error (ID $rid): $msg";
        }
    } else {
        // Claude 사용
        global $ai_config;
        $claude_key = isset($ai_config['claude_api_key']) ? trim($ai_config['claude_api_key']) : '';

        if (empty($claude_key)) {
            $errors[] = "Claude API key not found (ID $rid)";
            continue;
        }

        // subject-report.php와 동일한 모델 사용
        $resp = callClaude($claude_key, 'claude-sonnet-4-20250514', $prompt, 4000);

        if (!isset($resp['error']) && isset($resp['content'][0]['text'])) {
            $res_text = trim($resp['content'][0]['text']);
        } else {
            $msg = $resp['message'] ?? 'Unknown Claude Error';
            if (isset($resp['response'])) {
                $msg .= " (" . substr(print_r($resp['response'], true), 0, 200) . ")";
            }
            $errors[] = "Claude Error (ID $rid): $msg";
        }
    }

    if ($res_text) {
        $pdo->prepare("DELETE FROM $generated_table WHERE response_id = ?")->execute([$rid]);
        $pdo->prepare("INSERT INTO $generated_table (response_id, generated_text, final_text, created_at) VALUES (?, ?, ?, NOW())")->execute([$rid, $res_text, $res_text]);
        $generated_count++;
    }
}

ob_end_clean();
echo json_encode([
    'success' => $generated_count > 0,
    'message' => $generated_count > 0 ? "$generated_count generated ($selected_model)" : "Generation failed",
    'errors' => $errors
], JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
?>