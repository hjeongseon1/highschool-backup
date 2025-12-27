<?php
// api/check-neis-compliance.php
// NEIS 기재 점검 (Hybrid: AI + Regex)

// 1. 기본 설정
ini_set('display_errors', 0);
header('Content-Type: application/json; charset=utf-8');

require_once '../includes/config.php';

// 2. DB Connection
$host = $db_config['host'];
$dbname = $db_config['dbname'];
$username_db = $db_config['username'];
$password_db = $db_config['password'];

try {
    $pdo = new PDO("mysql:host=$host;dbname=$dbname;charset=utf8mb4", $username_db, $password_db);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch (PDOException $e) {
    $pdo = null;
}

// 3. API Key & Point Logic
global $ai_config;
if (!isset($ai_config))
    $ai_config = [];

// 세션 시작 (API 호출이라도 세션 필요)
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// 로그인 체크
if (!isset($_SESSION['user_id'])) {
    echo json_encode(['success' => false, 'message' => '로그인이 필요합니다.']);
    exit;
}

$user_id = $_SESSION['user_id'];
$user_role = $_SESSION['role'] ?? 'associate';

// DB에서 사용자 키/포인트 정보 조회
$stmt = $pdo->prepare("SELECT personal_api_key, points FROM users WHERE user_id = ?");
$stmt->execute([$user_id]);
$user = $stmt->fetch(PDO::FETCH_ASSOC);

$personal_key = $user['personal_api_key'] ?? '';
$my_points = $user['points'] ?? 0;

// 키 결정 로직
// 1. 개인 키가 있으면 우선 사용 (무료)
if (!empty($personal_key)) {
    $API_KEY = trim($personal_key);
    $usage_mode = 'personal';
}
// 2. 없으면 서버 키 사용 (유료: 포인트 차감)
else {
    // 포인트 확인
    $cost = 50; // AI 1회 사용료
    if ($my_points < $cost) {
        echo json_encode([
            'success' => false,
            'error_code' => 'insufficient_points',
            'message' => '포인트가 부족합니다. (필요: 50P, 보유: ' . $my_points . 'P)',
            'redirect' => 'pages/charge-points.php' // 충전 페이지(추후 구현)
        ]);
        exit;
    }

    // 서버 키 로드
    $db_keys = [];
    $settings_table = 'gasespecial_settings';
    try {
        $stmt_settings = $pdo->query("SELECT api_key FROM $settings_table LIMIT 1"); // 단순화
        if ($row = $stmt_settings->fetch(PDO::FETCH_ASSOC)) {
            $db_keys['gemini_api_key'] = $row['api_key'];
        }
    } catch (Exception $e) {
    }

    if (empty($ai_config['gemini_api_key']) && !empty($db_keys['gemini_api_key'])) {
        $ai_config['gemini_api_key'] = $db_keys['gemini_api_key'];
    }

    $API_KEY = isset($ai_config['gemini_api_key']) ? trim($ai_config['gemini_api_key']) : '';

    if (empty($API_KEY)) {
        $API_KEY = 'AIzaSyC4u5e0AKBVuRKCORmbL-ZZ_UnAoZKPxVg'; // Fallback
    }

    $usage_mode = 'server';

    // 포인트 차감 실행
    require_once '../includes/functions.php';
    if (!changePoints($user_id, -$cost, 'ai_use', 'NEIS AI 점검 서비스 이용')) {
        echo json_encode(['success' => false, 'message' => '포인트 차감 중 오류가 발생했습니다.']);
        exit;
    }
}

if (empty($API_KEY)) {
    echo json_encode(['success' => false, 'message' => 'API Key Config Failed']);
    exit;
}

// ----------------------------------------------------------------
// [Hybrid Validation System]
// ----------------------------------------------------------------

function checkRegexRules($text)
{
    $matches = [];

    // 1. Mechanical Errors (Typo)
    if (strpos($text, '..') !== false) {
        $matches[] = ['keyword' => '..', 'type' => 'typo', 'message' => '마침표가 중복되었습니다.', 'replacement' => '.'];
    }
    if (strpos($text, '  ') !== false) {
        $matches[] = ['keyword' => '  ', 'type' => 'typo', 'message' => '띄어쓰기가 중복되었습니다.', 'replacement' => ' '];
    }
    if (strpos($text, '()') !== false) {
        $matches[] = ['keyword' => '()', 'type' => 'typo', 'message' => '빈 괄호가 있습니다.', 'replacement' => ''];
    }
    // Space before comma
    if (preg_match('/ ,/', $text)) {
        $matches[] = ['keyword' => ' ,', 'type' => 'typo', 'message' => '쉼표 앞에 공백이 있습니다.', 'replacement' => ','];
    }

    // 2. Strict Bans (Cannot be overridden by AI)
    $bans = [
        '대회' => '대회 참여 및 수상 실적은 기재 불가입니다.',
        '상장' => '상장 및 수상 실적은 기재 불가입니다.',
        '인증시험' => '공인어학시험 등 인증시험 기재 불가입니다.',
        '토익' => '공인어학시험 성적은 기재 불가입니다.',
        '토플' => '공인어학시험 성적은 기재 불가입니다.',
        'HSK' => '공인어학시험 성적은 기재 불가입니다.',
        '영재교육원' => '영재교육원 수료 여부는 기재 불가입니다.',
        '해외봉사' => '해외 봉사활동 실적은 기재 불가입니다.',
        '해외연수' => '해외 어학연수 등은 기재 불가입니다.',
        '부모' => '부모의 사회·경제적 지위 암시는 기재 불가입니다.',
        '친인척' => '친인척 관련 내용은 기재 불가입니다.',
        '논문' => '논문(학회지) 등재 내역은 기재 불가입니다.',
        '도서출판' => '도서 출판 내역은 기재 불가입니다.',
        '지식재산권' => '특허, 상표권 등 지식재산권은 기재 불가입니다.'
    ];

    foreach ($bans as $word => $msg) {
        if (mb_strpos($text, $word) !== false) {
            $matches[] = ['keyword' => $word, 'type' => 'ban', 'message' => $msg, 'replacement' => null];
        }
    }

    // 3. Strict Replacements (Common Corrections)
    $replacements = [
        '역활' => ['role' => 'replace', 'msg' => '맞춤법 오류(역할)', 'rep' => '역할'],
        '보여짐' => ['role' => 'replace', 'msg' => '이중 피동 표현', 'rep' => '보임'],
        '되어짐' => ['role' => 'replace', 'msg' => '이중 피동 표현', 'rep' => '됨'],
    ];

    foreach ($replacements as $word => $info) {
        if (mb_strpos($text, $word) !== false) {
            $matches[] = ['keyword' => $word, 'type' => $info['role'], 'message' => $info['msg'], 'replacement' => $info['rep']];
        }
    }

    return $matches;
}

// ----------------------------------------------------------------

// 4. Input Handling
$inputJSON = file_get_contents('php://input');
$input = json_decode($inputJSON, true);
$userText = $input['text'] ?? '';

if (empty($userText)) {
    echo json_encode(['success' => false, 'message' => 'No input text']);
    exit;
}

// 5. Run Regex Check First
$regexMatches = checkRegexRules($userText);

// 6. Run AI Check
$MODEL_NAME = 'gemini-2.5-flash';
$API_URL = "https://generativelanguage.googleapis.com/v1beta/models/{$MODEL_NAME}:generateContent?key=" . $API_KEY;

$systemPrompt = <<<EOD
당신은 대한민국 교육행정정보시스템(NEIS) 학교생활기록부 기재 요령 전문가입니다.
입력된 텍스트를 분석하여 '기재 금지 사항'이나 '순화가 필요한 표현'을 찾아내세요.
학생의 '이름'이 포함되어 있다면 반드시 'ban'으로 처리하세요(개인정보 보호).

[분석 기준]
1. 사교육/외부활동: 캠프, 모의고사, 사설학원 등 (엄격 금지) - '대회', '상장' 같은 명백한 건 이미 처리됨. 문맥상 유추되는 것 위주로 찾기.
2. 인적사항/이름: 학생 본인 이름이나 부모/친인척의 사회·경제적 지위 암시 (엄격 금지)
3. 과장된 표현: 엄청난, 탁월한, 전무후무한 등 (순화 필요)
4. 문맥상 비문: 주술 호응이 안 맞거나 문장이 끊긴 경우

[출력 형식]
반드시 아래 JSON 포맷으로만 응답하세요.
{
  "matches": [
    {
      "keyword": "문제가 된 단어(구절)",
      "type": "ban" (금지) | "replace" (순화) | "typo" (오타),
      "message": "이유 설명",
      "replacement": "추천 수정어 (없으면 null)"
    }
  ]
}
문제가 없다면 "matches": [] 빈 배열을 반환하세요.
EOD;

$data = [
    "contents" => [["parts" => [["text" => $systemPrompt . "\n\n[분석할 텍스트]:\n" . $userText]]]],
    "generationConfig" => ["responseMimeType" => "application/json", "temperature" => 0.1]
];

$ch = curl_init($API_URL);
curl_setopt_array($ch, [
    CURLOPT_RETURNTRANSFER => true,
    CURLOPT_POST => true,
    CURLOPT_POSTFIELDS => json_encode($data),
    CURLOPT_HTTPHEADER => ['Content-Type: application/json'],
    CURLOPT_TIMEOUT => 30
]);

$response = curl_exec($ch);
$httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
curl_close($ch);

$aiMatches = [];
if ($httpCode === 200) {
    $result = json_decode($response, true);
    if (isset($result['candidates'][0]['content']['parts'][0]['text'])) {
        $aiText = $result['candidates'][0]['content']['parts'][0]['text'];
        $cleanJson = str_replace(['```json', '```', 'json'], '', $aiText);
        $parsedData = json_decode($cleanJson, true);

        // Fallback Regex for JSON
        if (!isset($parsedData['matches'])) {
            preg_match('/\{.*\}/s', $cleanJson, $jsonMatch);
            if (isset($jsonMatch[0]))
                $parsedData = json_decode($jsonMatch[0], true);
        }

        if (isset($parsedData['matches'])) {
            $aiMatches = $parsedData['matches'];
        }
    }
}

// 7. Merge & Deduplicate
// Priority: Regex > AI. If Regex found "대회", ignore AI's "대회".
// Deduplication Key: Keyword + Matrix (Start index? We don't have start index from simple string match)
// Simple Deduplication: If keyword exists in Regex, skip AI match with same keyword.

$finalMatches = $regexMatches;
$regexKeywords = array_map(function ($m) {
    return $m['keyword'];
}, $regexMatches);

foreach ($aiMatches as $am) {
    // If exact keyword already found by regex, skip (Regex is source of truth for mechanicals)
    if (in_array($am['keyword'], $regexKeywords)) {
        continue;
    }
    $finalMatches[] = $am;
}

echo json_encode([
    'success' => true,
    'matches' => $finalMatches,
    'total_issues' => count($finalMatches),
    'debug_regex_count' => count($regexMatches),
    'debug_ai_count' => count($aiMatches)
]);
?>