<?php
// settings-api.php - 설정 관리 API
require_once '../includes/auth.php';
requireAuth(); // 관리자만 접근 가능

header('Content-Type: application/json');

$configFile = __DIR__ . '/../includes/config.php';
require $configFile; // 기존 설정 로드

// 요청 처리
$input = json_decode(file_get_contents('php://input'), true);
$action = $input['action'] ?? '';

if ($action === 'get') {
    // 설정 조회
    echo json_encode([
        'success' => true,
        'settings' => [
            'db_host' => $db_config['host'] ?? '',
            'db_name' => $db_config['dbname'] ?? '',
            'db_user' => $db_config['username'] ?? '',
            'db_pass' => $db_config['password'] ?? '',
            'claude_api_key' => $ai_config['claude_api_key'] ?? '',
            'gemini_api_key' => $ai_config['gemini_api_key'] ?? '',
            'openai_api_key' => $ai_config['openai_api_key'] ?? '',
            'default_ai' => $ai_config['default_ai'] ?? 'claude',
            'remote_url' => $remote_config['url'] ?? '',
            'remote_key' => $remote_config['secret_key'] ?? ''
        ]
    ]);
    exit;
} elseif ($action === 'save') {
    // 설정 저장
    $new_db_config = [
        'host' => $input['db_host'] ?? $db_config['host'],
        'dbname' => $input['db_name'] ?? $db_config['dbname'],
        'username' => $input['db_user'] ?? $db_config['username'],
        'password' => $input['db_pass'] ?? $db_config['password']
    ];

    $new_ai_config = [
        'default_ai' => $input['default_ai'] ?? ($ai_config['default_ai'] ?? 'claude'),
        'claude_api_key' => $input['claude_api_key'] ?? ($ai_config['claude_api_key'] ?? ''),
        'gemini_api_key' => $input['gemini_api_key'] ?? ($ai_config['gemini_api_key'] ?? ''),
        'openai_api_key' => $input['openai_api_key'] ?? ($ai_config['openai_api_key'] ?? '')
    ];

    $new_remote_config = [
        'url' => $input['remote_url'] ?? '',
        'secret_key' => $input['remote_key'] ?? ''
    ];

    // config.php 재생성
    $phpCode = "<?php\n";
    $phpCode .= "// config.php - 통합 설정 파일\n";
    $phpCode .= "// 수정일: " . date('Y-m-d H:i:s') . "\n\n";

    $phpCode .= "// 데이터베이스 설정\n";
    $phpCode .= "\$db_config = " . var_export($new_db_config, true) . ";\n\n";

    $phpCode .= "// AI API 설정\n";
    $phpCode .= "\$ai_config = " . var_export($new_ai_config, true) . ";\n\n";

    $phpCode .= "// 원격 서버 설정 (HTTP Bridge)\n";
    $phpCode .= "\$remote_config = " . var_export($new_remote_config, true) . ";\n\n";

    // 카테고리는 기존 값을 유지
    $phpCode .= "// 카테고리 및 링크 데이터\n";
    $phpCode .= "\$categories = " . var_export($categories, true) . ";\n";
    $phpCode .= "?>\n";

    if (file_put_contents($configFile, $phpCode)) {
        echo json_encode(['success' => true, 'message' => '설정이 저장되었습니다.']);
    } else {
        echo json_encode(['success' => false, 'message' => '설정 파일 쓰기 실패']);
    }
    exit;
}

echo json_encode(['success' => false, 'message' => '잘못된 요청']);
?>