<?php
// api/generate-club-report.php
session_start();
header('Content-Type: application/json; charset=utf-8');

// 1. Config & DB
require_once '../includes/config.php';
require_once '../includes/auth.php'; // Check if this file exists or standard session check is needed

// Standard Auth Check
if (!isset($_SESSION['user_id'])) {
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit;
}
// Release session lock immediately so other pages (tabs) can load while AI is thinking
session_write_close();

// DB Connection
$host = $db_config['host'];
$dbname = $db_config['dbname'];
$username_db = $db_config['username'];
$password_db = $db_config['password'];

try {
    $pdo = new PDO("mysql:host=$host;dbname=$dbname;charset=utf8mb4", $username_db, $password_db);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch (PDOException $e) {
    echo json_encode(['success' => false, 'message' => 'DB Connection Failed']);
    exit;
}

// 2. Constants & Tables
$responses_table = 'clubspecial_responses';
$students_table = 'students';
$questions_table = 'clubspecial_questions';
$generated_table = 'clubspecial_generated';
$settings_table = 'gasespecial_settings'; // Shared settings table

// 3. Input Handling
$input = json_decode(file_get_contents('php://input'), true);
$response_ids = $input['response_ids'] ?? [];
$selected_model = $input['model'] ?? 'gemini'; // Default to Gemini as per preference

if (empty($response_ids)) {
    echo json_encode(['success' => false, 'message' => '응답 ID가 없습니다.']);
    exit;
}

// 4. API Key Logic (Robust with Fallbacks)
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

// ----------------------------------------------------------------
// 4.5. Point Deduction Logic (Synced with Subject/NEIS)
// ----------------------------------------------------------------
$stmt_u = $pdo->prepare("SELECT points, personal_api_key FROM users WHERE user_id = ?");
$stmt_u->execute([$_SESSION['user_id']]);
$u_info = $stmt_u->fetch(PDO::FETCH_ASSOC);

$cost = 50;
$personal_key = trim($u_info['personal_api_key'] ?? '');
$is_personal = !empty($personal_key);

// If using server key (not personal), deduct points
// Logic: If personal key exists in DB for this user, we assume they are using it (or we should enforce it).
// The logic above sets $db_keys. The merging logic in "4. API Key Logic" prioritizes $db_keys which comes from settings table (system-wide).
// Wait, the "API Key Logic" in this file is fetching System Settings, NOT User Settings.
// I need to update the Key Logic to look at User's personal key too.

// RE-WRITING KEY LOGIC TO INCLUDE PERSONAL KEY PRIORITY
$active_api_key_final = '';

if ($is_personal) {
    // User has personal key -> Use it -> Free
    $active_api_key_final = $personal_key;
} else {
    // User has no personal key -> Use Server Key -> Deduct Points
    if (($u_info['points'] ?? 0) < $cost) {
        echo json_encode(['success' => false, 'code' => 'insufficient_points', 'message' => "포인트가 부족합니다. (필요: {$cost}P, 보유: " . ($u_info['points'] ?? 0) . "P)"]);
        exit;
    }

    // Deduct
    require_once '../includes/functions.php';
    if (!changePoints($_SESSION['user_id'], -$cost, 'ai_use', '동아리 세특 생성 (AI)')) {
        echo json_encode(['success' => false, 'message' => "포인트 차감 실패"]);
        exit;
    }
    $active_api_key_final = $active_api_key; // Use the one fetched from settings (lines 82-93)
}

// Update the variable used below
$active_api_key = $active_api_key_final;

// ----------------------------------------------------------------
// 5. Helper Functions (From User Snippet)
// ----------------------------------------------------------------

function getForbiddenWords()
{
    return [
        '1등',
        '2등',
        '3등',
        '일등',
        '이등',
        '삼등',
        '최고',
        '최우수',
        '최상',
        '최고의',
        '최상위',
        '최고수준',
        '1위',
        '2위',
        '3위',
        '일위',
        '이위',
        '삼위',
        '1등급',
        '2등급',
        '3등급',
        '상위권',
        '최상위권',
        '1순위',
        '2순위',
        '수상',
        '입상',
        '수상자',
        '입상자',
        '수상함',
        '입상함',
        '상을',
        '상을 받',
        '대상',
        '금상',
        '은상',
        '동상',
        '최우수상',
        '우수상',
        '장려상',
        '특별상',
        '공로상',
        '대회',
        '경시대회',
        '올림피아드',
        '콩쿠르',
        '반장',
        '부반장',
        '회장',
        '부회장',
        '학급반장',
        '학급회장',
        '학생회장',
        '학생회',
        '부장',
        '차장',
        '총무',
        '서기',
        '매우',
        '아주',
        '대단히',
        '엄청',
        '굉장히',
        '엄청나게',
        '정말',
        '너무나',
        '상당히',
        '심히',
        '무척',
        '훌륭하다',
        '훌륭한',
        '훌륭하게',
        '훌륭히',
        '멋지다',
        '멋진',
        '멋지게',
        '대단하다',
        '대단한',
        '대단하게',
        '뛰어나다',
        '뛰어난',
        '뛰어나게',
        '우수하다',
        '우수한',
        '우수하게',
        '탁월하다',
        '탁월한',
        '탁월하게',
        '출중하다',
        '출중한',
        '~할 것이다',
        '~이 기대된다',
        '~할 것으로 보인다',
        '~이 예상된다',
        '~할 것으로 기대',
        '~이 예견된다',
        '장래가',
        '미래의',
        '보임',
        '드러냄',
        '발휘함',
        '갖춤',
        '지님',
        '나타냄',
        '보여줌',
        '보여주었음',
        '부모',
        '아버지',
        '어머니',
        '형제',
        '자매',
        '가족',
        '학원',
        '과외',
        '사교육',
        '종교',
        '교회',
        '성당',
        '절',
        '사찰',
        '타의 추종을 불허',
        '단연',
        '압도적',
        '넘버원',
        'No.1',
        'number one',
        '최단시간',
        '최다',
        '자격증',
        '인증서',
        '수료증',
        '토익',
        'TOEIC',
        '토플',
        'TOEFL',
        '텝스',
        'TEPS',
        'HSK',
        'JLPT',
        'JPT',
    ];
}

function checkForbiddenWords($text)
{
    $forbidden = getForbiddenWords();
    $found = [];
    foreach ($forbidden as $word) {
        if (mb_strpos($text, $word) !== false) {
            $found[] = $word;
        }
    }
    return $found;
}

function getCharCount($text)
{
    return mb_strlen($text, 'UTF-8');
}
function getByteSize($text)
{
    return strlen($text);
}
function countSentences($text)
{
    $sentences = preg_split('/[.!?]\s+/', $text);
    return count(array_filter($sentences, function ($s) {
        return trim($s) !== '';
    }));
}

function analyzeResponses($responses, $questions)
{
    $has_content = false;
    $response_quality = 'low';
    $meaningful_count = 0;
    $total_length = 0;

    foreach ($responses as $q_id => $answer) {
        if (isset($questions[$q_id]) && !empty($answer)) {
            $answer = trim($answer);
            $answer_length = mb_strlen($answer, 'UTF-8');
            if ($answer_length > 20 && !in_array($answer, ['없음', 'ㅡ', '없어요']) && !preg_match('/^[ㅡ\-\.]+$/', $answer)) {
                $has_content = true;
                $meaningful_count++;
                $total_length += $answer_length;
            }
        }
    }

    $avg_length = $meaningful_count > 0 ? $total_length / $meaningful_count : 0;
    if ($meaningful_count >= 4 && $avg_length >= 50)
        $response_quality = 'very_high';
    elseif ($meaningful_count >= 3 && $avg_length >= 40)
        $response_quality = 'high';
    elseif ($meaningful_count >= 2 && $avg_length >= 30)
        $response_quality = 'medium';
    else
        $response_quality = 'low';

    return ['has_content' => $has_content, 'quality' => $response_quality, 'count' => $meaningful_count, 'avg_length' => round($avg_length)];
}

function getClubPrompt($club_name, $target_bytes, $response_quality = 'medium')
{
    $target_chars = round($target_bytes / 3);
    $prompt = "당신은 고등학교 동아리 담당 교사입니다.\n";
    $prompt .= "동아리: {$club_name}\n";
    $prompt .= "학생 응답의 모든 내용을 활용하여 풍부하고 자연스러운 동아리세특을 작성하세요.\n\n";
    $prompt .= "**동아리 세특 작성 규정:**\n";
    $prompt .= "1. 목표: 약 {$target_bytes}바이트 (약 {$target_chars}자)\n";
    $prompt .= "2. 최대 제한: 500자(1500바이트) 이내\n";
    $prompt .= "3. 수상 경력, 학급 임원 활동 기재 절대 금지\n";
    $prompt .= "4. 서열화 표현 사용 금지\n";
    $prompt .= "5. 구체적 사실만 기록 (추상적 칭찬 금지)\n\n";
    $prompt .= "**자연스러운 문체 작성법:**\n";
    $prompt .= "1. 적절한 연결: '~하였으며', '~하는 과정에서', '~을 통해' 등을 자연스럽게 사용\n";
    $prompt .= "2. 문장 길이: 한 문장당 50-100자 정도 (너무 짧게 끊지 말 것)\n";
    $prompt .= "3. 흐름: 3-4개의 관련 활동을 하나의 문장으로 연결\n";
    $prompt .= "4. 마침표: 큰 단락이 끝날 때만 사용 (너무 자주 끊지 말 것)\n";
    $prompt .= "5. 자연스러운 서술: 이야기하듯 흘러가는 문장 구성\n\n";

    if ($response_quality === 'very_high' || $response_quality === 'high') {
        $prompt .= "**학생 응답이 풍부합니다!**\n- 모든 구체적 정보를 활용\n- 시작, 과정, 어려움, 해결, 결과를 자연스럽게 연결\n- 목표 바이트에 가깝게 작성\n- 5-7개 문장 권장\n\n";
    } elseif ($response_quality === 'medium') {
        $prompt .= "**학생 응답이 적절합니다.**\n- 언급 내용 모두 포함\n- 목표 바이트 준수\n- 4-6개 문장 권장\n\n";
    } else {
        $prompt .= "**학생 응답이 부실합니다.**\n- 있는 내용만으로 간략히 작성\n- 3-4개 문장 권장\n\n";
    }

    $prompt .= "**핵심 작성 원칙:**\n";
    $prompt .= "1. 시간 순서대로 서술 (시작 → 과정 → 결과)\n";
    $prompt .= "2. 사실 중심 서술: '~함', '~하였으며', '~하는 과정에서'\n";
    $prompt .= "3. 구체적 활동명, 방법, 도구 명시\n";
    $prompt .= "4. 협력 과정, 문제 해결 과정 상세히\n";
    $prompt .= "5. 학생 응답의 표현을 최대한 살려서 작성\n\n";
    $prompt .= "**절대 사용 금지 표현:**\n(수상, 서열, 임원, 추상적 칭찬 등 금지어 목록 준수)\n\n";

    if (strpos($club_name, '컴퓨터') !== false || strpos($club_name, '프로그래밍') !== false || strpos($club_name, '코딩') !== false || strpos($club_name, 'SW') !== false) {
        $prompt .= "**컴퓨터/프로그래밍 동아리 작성 예시:**\n";
        $prompt .= "학교 동아리 소개 웹페이지 제작 프로젝트에 참여하여 HTML을 활용한 기본 구조 설계와 CSS를 이용한 레이아웃 디자인 작업을 담당함. 초기 단계에서 의도한 대로 레이아웃이 구현되지 않는 문제를 해결하기 위해 여러 방법을 시도하며 원인을 분석하는 과정을 거침. 반복적인 테스트를 통해 레이아웃 오류를 수정하였고, 선배들의 지도를 받아 PHP를 학습하여 게시판 기능을 추가하는 과정에서 데이터베이스 연결 코드를 작성함. 글이 저장되지 않는 오류를 발견하고 코드를 분석한 결과 데이터베이스 연결 부분의 오타를 찾아 수정하였으며, 동아리원들과 협력하여 문제를 해결하고 완성된 웹사이트가 정상적으로 작동하는 것을 확인하는 경험을 통해 웹 개발에 대한 흥미와 프로그래밍 학습 의욕을 갖게 됨.\n\n";
    }

    $prompt .= "**나쁜 작성 예시 (금지):**\n\"웹페이지 제작에 참여했습니다. HTML을 설계했습니다. CSS도 하고 고쳤습니다.\"\n❌ 문제점: '했습니다' 같은 경어체 사용 금지, 문장이 너무 짧고 끊김\n\n";

    // Stronger Prompt Enforcement for Noun Endings (Added based on User Feedback)
    $prompt .= "\n**[필수 출력 형식 - 절대 준수]**\n";
    $prompt .= "1. **문장 끝맺음**: 무조건 '~함', '~임', '~보임', '~나타냄', '~가짐', '~기여함' 등으로 끝내세요. ('~습니다', '~해요', '~이다' 절대 금지)\n";
    $prompt .= "2. **이름 언급 금지**: 학생 이름을 절대 문장에 포함하지 마세요.\n";
    $prompt .= "3. **바로 본론 시작**: '이 학생은...' 같은 서두 떼고 바로 '학급 내에서...' 또는 '동아리에서...' 처럼 작성하세요.\n";

    return $prompt;
}

// 6. Model Callers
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
        CURLOPT_HTTPHEADER => ['Content-Type: application/json', 'x-api-key: ' . $api_key, 'anthropic-version: 2023-06-01'],
        CURLOPT_TIMEOUT => 90,
        CURLOPT_SSL_VERIFYPEER => true
    ]);
    $result = curl_exec($ch);
    $http_code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);
    if ($http_code !== 200)
        return ['error' => true, 'response' => $result];
    return json_decode($result, true);
} // Missing Call Gemini
function callGemini($api_key, $model, $prompt, $max_tokens)
{
    $url = "https://generativelanguage.googleapis.com/v1beta/models/{$model}:generateContent?key={$api_key}";
    $ch = curl_init($url);
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_POST => true,
        CURLOPT_POSTFIELDS => json_encode([
            'contents' => [['parts' => [['text' => $prompt]]]],
            'generationConfig' => ['temperature' => 0.7, 'maxOutputTokens' => $max_tokens]
        ]),
        CURLOPT_HTTPHEADER => ['Content-Type: application/json'],
        CURLOPT_TIMEOUT => 90,
        CURLOPT_SSL_VERIFYPEER => true
    ]);
    $result = curl_exec($ch);
    $http_code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);
    if ($http_code !== 200)
        return ['error' => true, 'response' => $result];
    return json_decode($result, true);
}

// 7. Execution Loop
$generated_count = 0;
$errors = [];
$warnings = [];

// Prepare questions map
$q_map = [];
try {
    $stmt_q = $pdo->query("SELECT id, question_text FROM $questions_table");
    while ($q = $stmt_q->fetch(PDO::FETCH_ASSOC)) {
        $q_map[$q['id']] = $q['question_text'];
    }
} catch (Exception $e) {
}

foreach ($response_ids as $rid) {
    $stmt = $pdo->prepare("SELECT r.*, s.name as student_name FROM $responses_table r LEFT JOIN $students_table s ON r.student_id = s.id WHERE r.id = ?");
    $stmt->execute([$rid]);
    $row = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$row) {
        $errors[] = "ID $rid not found";
        continue;
    }

    $student_name = $row['student_name'] ?? $row['temp_student_name'] ?? '익명';
    $club_name = $row['club_name'];
    $responses = json_decode($row['responses'], true);

    $analysis = analyzeResponses($responses, $q_map);

    // Set targets based on quality
    $target_bytes = 1350;
    $max_tokens = 2100;
    if ($analysis['quality'] === 'very_high') {
        $target_bytes = 1450;
        $max_tokens = 2500;
    } elseif ($analysis['quality'] === 'low') {
        $target_bytes = 900;
        $max_tokens = 1300;
    }

    // Build Prompt
    $prompt = getClubPrompt($club_name, $target_bytes, $analysis['quality']);
    $prompt .= "\n**학생 응답 내용:**\n";
    foreach ($responses as $qid => $ans) {
        if (isset($q_map[$qid]) && !empty($ans)) {
            $ans = trim($ans);
            if (mb_strlen($ans) > 5) {
                $prompt .= "Q: " . $q_map[$qid] . "\nLength: " . mb_strlen($ans) . "\nA: $ans\n\n";
            }
        }
    }

    $res_text = "";
    if ($selected_model === 'gemini') {
        $resp = callGemini($active_api_key, 'gemini-2.5-flash', $prompt, 4000); // 4000 for safety
        if (isset($resp['candidates'][0]['content']['parts'][0]['text'])) {
            $res_text = trim($resp['candidates'][0]['content']['parts'][0]['text']);
        } else {
            $errors[] = "Gemini Error ($student_name): " . substr(print_r($resp, true), 0, 100);
        }
    } else {
        $resp = callClaude($active_api_key, 'claude-sonnet-4-20250514', $prompt, 4000);
        if (isset($resp['content'][0]['text'])) {
            $res_text = trim($resp['content'][0]['text']);
        } else {
            $errors[] = "Claude Error ($student_name): " . substr(print_r($resp, true), 0, 100);
        }
    }

    if ($res_text) {
        // Checking warnings
        $biso = checkForbiddenWords($res_text);
        if ($biso)
            $warnings[] = "$student_name: 금지어 Found (" . implode(", ", $biso) . ")";

        // Save
        $pdo->prepare("DELETE FROM $generated_table WHERE response_id = ?")->execute([$rid]);
        $pdo->prepare("INSERT INTO $generated_table (response_id, generated_text, final_text, created_at) VALUES (?, ?, ?, NOW())")->execute([$rid, $res_text, $res_text]);
        $generated_count++;
    }
}

echo json_encode([
    'success' => $generated_count > 0,
    'message' => "Generated $generated_count ($selected_model)",
    'warnings' => $warnings,
    'errors' => $errors
], JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
?>