<?php
// api/generate-subject-report.php
ob_start(); // Buffer output to prevent stray whitespace
header('Content-Type: application/json; charset=utf-8');
require_once '../includes/config.php';
// Clear buffer before proceeding to logic
ob_clean();
// 세션 체크
// 세션 체크
if (session_status() == PHP_SESSION_NONE) {
    session_start();
}
if (!isset($_SESSION['user_id'])) {
    echo json_encode(['success' => false, 'message' => 'Unauthorized'], JSON_UNESCAPED_UNICODE);
    exit;
}
// 🚀 핵심: 긴 작업 중에도 다른 페이지 접속이 가능하도록 세션 잠금 해제
session_write_close();
// 사용자가 페이지를 떠나도 백그라운드에서 작업 완료 (선택 사항)
ignore_user_abort(true);
set_time_limit(300); // 5분으로 연장
// DB 연결
$host = $db_config['host'];
$dbname = $db_config['dbname'];
$username_db = $db_config['username'];
$password_db = $db_config['password'];
try {
    $pdo = new PDO("mysql:host=$host;dbname=$dbname;charset=utf8mb4", $username_db, $password_db);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch (PDOException $e) {
    echo json_encode(['success' => false, 'message' => 'DB Connection Failed: ' . $e->getMessage()], JSON_UNESCAPED_UNICODE);
    exit;
}
// 테이블명
$responses_table = 'gasespecial_responses';
$students_table = 'students';
$questions_table = 'gasespecial_questions';
$generated_table = 'gasespecial_generated';
$settings_table = 'gasespecial_settings';
// 입력값 처리
$input = json_decode(file_get_contents('php://input'), true);
$response_ids = $input['response_ids'] ?? [];
$selected_model = $input['model'] ?? 'claude';
if (empty($response_ids)) {
    echo json_encode(['success' => false, 'message' => 'No response IDs provided'], JSON_UNESCAPED_UNICODE);
    exit;
}
// Claude API 호출 함수
function call_claude($api_key, $model, $prompt, $max_tokens)
{
    $data = [
        'model' => $model,
        'max_tokens' => $max_tokens,
        'messages' => [
            ['role' => 'user', 'content' => $prompt]
        ]
    ];
    $ch = curl_init('https://api.anthropic.com/v1/messages');
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_POST => true,
        CURLOPT_POSTFIELDS => json_encode($data),
        CURLOPT_HTTPHEADER => [
            'Content-Type: application/json',
            'x-api-key: ' . $api_key,
            'anthropic-version: 2023-06-01'
        ],
        CURLOPT_TIMEOUT => 90,
        CURLOPT_SSL_VERIFYPEER => true
    ]);
    $result = curl_exec($ch);
    $http_code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $err = curl_error($ch);
    curl_close($ch);
    if ($err) {
        return ['error' => true, 'message' => "Curl Error: $err"];
    }
    if ($http_code !== 200) {
        return ['error' => true, 'http_code' => $http_code, 'response' => $result];
    }
    return json_decode($result, true);
}
// Gemini API 호출 함수 (v1beta로 업그레이드)
function call_gemini($api_key, $model, $prompt, $max_tokens = 4000)
{
    // Use v1beta endpoint for newer models (Gemini 1.5/2.0/2.5)
    $url = "https://generativelanguage.googleapis.com/v1beta/models/$model:generateContent?key=$api_key";
    $data = [
        'contents' => [
            [
                'parts' => [
                    ['text' => $prompt]
                ]
            ]
        ],
        'generationConfig' => [
            'temperature' => 0.7,
            'maxOutputTokens' => $max_tokens
        ]
    ];
    $ch = curl_init($url);
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_POST => true,
        CURLOPT_POSTFIELDS => json_encode($data),
        CURLOPT_HTTPHEADER => ['Content-Type: application/json'],
        CURLOPT_TIMEOUT => 90,
        CURLOPT_SSL_VERIFYPEER => true
    ]);
    $result = curl_exec($ch);
    $http_code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $err = curl_error($ch);
    curl_close($ch);
    if ($err) {
        return ['error' => true, 'message' => "Curl Error: $err"];
    }
    if ($http_code !== 200) {
        return ['error' => true, 'http_code' => $http_code, 'response' => $result];
    }
    return json_decode($result, true);
}
// 프롬프트 생성 함수
// 프롬프트 생성 함수
function getSubjectPrompt($subject)
{
    $prompt = "당신은 고등학교 $subject 교사입니다. 학생의 응답을 바탕으로 학교생활기록부 과목별 세부능력 및 특기사항(세특)을 작성해주는 전문가입니다.\n\n" .
        "다음 지침을 철저히 준수하여 작성하세요:\n\n" .
        "**[필수 작성 규칙 - 절대 준수]**\n" .
        "1. **문체**: 반드시 '~함', '~임', '~보임', '~나타냄', '~드러냄' 등의 명사형 종결어미로 끝내세요.\n" .
        "   - 금지: '~습니다', '~해요', '~이다', '~했음', '~되었음' (절대 사용 금지)\n" .
        "2. **이름 언급 금지**: 학생의 이름은 절대 포함하지 마세요.\n" .
        "3. **서두 생략**: '이 학생은...', '$subject 시간에는...' 같은 서두 없이 바로 내용을 시작하세요.\n" .
        "4. **없는 내용 창조 금지 (매우 중요)**:\n" .
        "   - **학생이 답변에서 언급하지 않은 책, 활동, 개념을 절대로 지어내지 마세요.**\n" .
        "   - 답변 내용이 부실하면 부실한 대로 짧게 작성하세요. 살을 붙이기 위해 거짓 내용을 쓰면 안 됩니다.\n" .
        "   - 학생이 읽지 않은 책 제목을 임의로 넣지 마세요.\n" .
        "5. **내용 구성**: 학생의 구체적인 활동, 탐구 내용, 학습 태도, 성장을 중심으로 작성하세요.\n" .
        "6. **분량**: 학생 답변 내용을 기반으로 최대한 풍부하게 쓰되, 1500바이트 한도를 넘지 마세요.\n\n" .
        "**[책 제목 표기 규칙]**\n" .
        "- 책 언급 시 반드시 '책제목(저자명)' 형식을 지키세요.\n" .
        "- 예: '이기적 유전자(리처드 도킨스)'\n" .
        "- (주의) 학생이 책을 언급했을 때만 적용하세요. 없으면 책 내용을 쓰지 마세요.\n\n" .
        "**[작성 예시]**\n" .
        "수업 시간에 '유전자 가위 기술의 윤리적 문제'를 주제로 토론 활동에 참여함. 기술 발전의 긍정적 측면뿐만 아니라 예상되는 부작용에 대해 심도 있게 탐구함. 과학적 근거를 바탕으로 자신의 주장을 논리적으로 펼치는 모습이 인상적임.";
    return $prompt;
}
// ----------------------------------------------------------------
// 4. API Key Logic (Robust with Fallbacks - Copied from Club Reports)
// ----------------------------------------------------------------
$db_keys = [];
global $ai_config; // Ensure visibility
if (!isset($ai_config)) {
    $ai_config = [];
}
try {
    // User requested: Try to fetch settings as key-value pairs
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
    echo json_encode(['success' => false, 'message' => "API Key for $selected_model is missing."]);
    exit;
}
// 생성 처리
$generated_count = 0;
$errors = [];
foreach ($response_ids as $rid) {
    // 응답 데이터 조회
    $stmt = $pdo->prepare("
        SELECT r.*, s.name as student_name, s.student_number 
        FROM $responses_table r 
        LEFT JOIN $students_table s ON r.student_id = s.id 
        WHERE r.id = ?
    ");
    $stmt->execute([$rid]);
    $data = $stmt->fetch(PDO::FETCH_ASSOC);
    if (!$data) {
        $errors[] = "ID $rid not found";
        continue;
    }
    $subject = $data['subject'];
    $student_info = "[{$data['student_number']} {$data['student_name']}]";
    $responses = json_decode($data['responses'], true);
    // 프롬프트 생성
    $prompt = getSubjectPrompt($subject) . "\n\n";
    $prompt .= "학생 정보: $student_info\n";
    $prompt .= "과목: $subject\n\n";
    $prompt .= "학생 응답:\n";
    if ($responses && is_array($responses)) {
        // 질문 텍스트 맵 생성
        $q_map = [];
        $q_stmt = $pdo->query("SELECT id, question_text FROM $questions_table");
        while ($q = $q_stmt->fetch(PDO::FETCH_ASSOC)) {
            $q_map[$q['id']] = $q['question_text'];
        }
        foreach ($responses as $qid => $ans) {
            $q_text = $q_map[$qid] ?? "질문";
            $prompt .= "Q: $q_text\n";
            $prompt .= "A: $ans\n\n";
        }
    } else {
        $prompt .= "(답변 없음)\n";
    }
    // API 호출
    $result_text = '';
    if ($selected_model === 'gemini') {
        // Sync with Club: gemini-2.5-flash
        $response = call_gemini($active_api_key, 'gemini-2.5-flash', $prompt);
        if (!isset($response['error']) && isset($response['candidates'][0]['content']['parts'][0]['text'])) {
            $result_text = trim($response['candidates'][0]['content']['parts'][0]['text']);
        } else {
            $errMsg = "Gemini API Error for ID $rid";
            if (isset($response['error'])) {
                $errMsg .= ": " . ($response['message'] ?? json_encode($response['response'] ?? 'Unknown'));
            }
            $errors[] = $errMsg;
            continue;
        }
    } else {
        // Sync with Club: claude-sonnet-4-20250514
        $claude_model = 'claude-sonnet-4-20250514';
        $response = call_claude($active_api_key, $claude_model, $prompt, 4000); // 4000 tokens
        if (!isset($response['error']) && isset($response['content'][0]['text'])) {
            $result_text = trim($response['content'][0]['text']);
        } else {
            $errMsg = "Claude API Error for ID $rid";
            if (isset($response['error'])) {
                $detail = $response['message'] ?? '';
                if (empty($detail) && isset($response['response'])) {
                    $decoded = json_decode($response['response'], true);
                    $detail = $decoded['error']['message'] ?? $response['response'];
                }
                $errMsg .= ": " . $detail;
            }
            $errors[] = $errMsg;
            continue;
        }
    }
    if (!empty($result_text)) {
        // DB 저장 (Logic: Delete then Insert as requested)
        $check = $pdo->prepare("SELECT id FROM $generated_table WHERE response_id = ?");
        $check->execute([$rid]);
        $exists = $check->fetch();
        if ($exists) {
            // Delete ALL existing records for this response to prevent duplicates
            $del = $pdo->prepare("DELETE FROM $generated_table WHERE response_id = ?");
            $del->execute([$rid]);
        }
        // Always Insert new record
        $ins = $pdo->prepare("
            INSERT INTO $generated_table (response_id, generated_text, final_text, created_at) 
            VALUES (?, ?, ?, NOW())
        ");
        $ins->execute([$rid, $result_text, $result_text]);
        $generated_count++;
    }
}
// 결과 반환
$output = [
    'success' => $generated_count > 0,
    'message' => $generated_count > 0
        ? "{$generated_count}개 생성 완료 (모델: $selected_model)"
        : "생성 실패",
    'generated_count' => $generated_count,
    'total_requested' => count($response_ids),
    'errors' => $errors
];
echo json_encode($output, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
?>