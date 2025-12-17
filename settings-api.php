<?php
// 에러 표시
error_reporting(E_ALL);
ini_set('display_errors', 1);

session_start();

// 디버깅: 세션 확인
if (!isset($_SESSION['admin_logged_in'])) {
    header('Content-Type: application/json');
    echo json_encode(['error' => 'Not logged in', 'session' => $_SESSION]);
    exit;
}

if ($_SESSION['admin_logged_in'] !== true) {
    header('Content-Type: application/json');
    echo json_encode(['error' => 'Unauthorized', 'logged_in' => $_SESSION['admin_logged_in']]);
    exit;
}

// POST로 action 받기
$input = json_decode(file_get_contents('php://input'), true);
$action = $input['action'] ?? $_POST['action'] ?? $_GET['action'] ?? '';

// 현재 설정 읽기
if ($action === 'get') {
    $settingsFile = __DIR__ . '/settings.php';
    
    if (!file_exists($settingsFile)) {
        header('Content-Type: application/json');
        echo json_encode([
            'error' => 'Settings file not found', 
            'path' => $settingsFile,
            'dir' => __DIR__
        ]);
        exit;
    }
    
    // settings.php를 include해서 상수 읽기
    require_once $settingsFile;
    
    header('Content-Type: application/json');
    echo json_encode([
        'success' => true,
        'settings' => [
            'db_host' => defined('DB_HOST') ? DB_HOST : '',
            'db_name' => defined('DB_NAME') ? DB_NAME : '',
            'db_user' => defined('DB_USER') ? DB_USER : '',
            'db_pass' => defined('DB_PASS') ? DB_PASS : '',
            'claude_api_key' => defined('CLAUDE_API_KEY') ? CLAUDE_API_KEY : '',
            'gemini_api_key' => defined('GEMINI_API_KEY') ? GEMINI_API_KEY : '',
            'openai_api_key' => defined('OPENAI_API_KEY') ? OPENAI_API_KEY : '',
            'default_ai' => defined('DEFAULT_AI') ? DEFAULT_AI : 'claude'
        ]
    ]);
    exit;
}

// 설정 저장
if ($action === 'save') {
    $input = json_decode(file_get_contents('php://input'), true);
    
    $dbHost = addslashes($input['db_host'] ?? '');
    $dbName = addslashes($input['db_name'] ?? '');
    $dbUser = addslashes($input['db_user'] ?? '');
    $dbPass = addslashes($input['db_pass'] ?? '');
    $claudeKey = addslashes($input['claude_api_key'] ?? '');
    $geminiKey = addslashes($input['gemini_api_key'] ?? '');
    $openaiKey = addslashes($input['openai_api_key'] ?? '');
    $defaultAI = addslashes($input['default_ai'] ?? 'claude');
    
    $newContent = "<?php
// settings.php - 시스템 설정 파일
// 마지막 수정: " . date('Y-m-d H:i:s') . "

// 데이터베이스 설정
define('DB_HOST', '$dbHost');
define('DB_NAME', '$dbName');
define('DB_USER', '$dbUser');
define('DB_PASS', '$dbPass');

// AI API 키들
define('CLAUDE_API_KEY', '$claudeKey');
define('GEMINI_API_KEY', '$geminiKey');
define('OPENAI_API_KEY', '$openaiKey');

// 기본 AI 설정 (claude, gemini, openai)
define('DEFAULT_AI', '$defaultAI');

// DB 연결 생성
try {
    \$conn = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);
    \$conn->set_charset('utf8mb4');
    
    if (\$conn->connect_error) {
        throw new Exception('DB 연결 실패: ' . \$conn->connect_error);
    }
} catch (Exception \$e) {
    error_log(\$e->getMessage());
    \$conn = null;
}
?>";
    
    $settingsFile = __DIR__ . '/settings.php';
    
    if (file_put_contents($settingsFile, $newContent) !== false) {
        header('Content-Type: application/json');
        echo json_encode(['success' => true, 'message' => '설정이 저장되었습니다']);
    } else {
        header('Content-Type: application/json');
        echo json_encode(['success' => false, 'message' => '설정 저장 실패']);
    }
    exit;
}

header('Content-Type: application/json');
echo json_encode(['error' => 'Unknown action', 'action' => $action, 'get' => $_GET]);
?>