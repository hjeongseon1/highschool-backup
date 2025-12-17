<?php
// 간단 버전 - 디버깅용
header('Content-Type: application/json');

$settingsFile = __DIR__ . '/settings.php';

if (!file_exists($settingsFile)) {
    echo json_encode(['error' => 'Settings file not found', 'path' => $settingsFile]);
    exit;
}

require_once $settingsFile;

echo json_encode([
    'success' => true,
    'settings' => [
        'db_host' => defined('DB_HOST') ? DB_HOST : 'UNDEFINED',
        'db_name' => defined('DB_NAME') ? DB_NAME : 'UNDEFINED',
        'db_user' => defined('DB_USER') ? DB_USER : 'UNDEFINED',
        'db_pass' => defined('DB_PASS') ? DB_PASS : 'UNDEFINED',
        'api_key' => defined('CLAUDE_API_KEY') ? CLAUDE_API_KEY : 'UNDEFINED'
    ]
]);
?>