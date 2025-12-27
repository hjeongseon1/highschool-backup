<?php
// settings.php - API 키 및 설정 상수 정의
require_once dirname(__DIR__) . '/includes/config.php';

// 상수 정의 (claude-api.php 등에서 사용)
define('CLAUDE_API_KEY', $ai_config['claude_api_key'] ?? '');
define('GEMINI_API_KEY', $ai_config['gemini_api_key'] ?? '');
define('OPENAI_API_KEY', $ai_config['openai_api_key'] ?? '');
define('DEFAULT_AI', $ai_config['default_ai'] ?? 'claude');

// DB 설정 전역 변수 (필요 시 사용)
global $db_config;
$db_host = $db_config['host'];
$db_name = $db_config['dbname'];
$db_user = $db_config['username'];
$db_pass = $db_config['password'];

// DB 연결 (claude-api.php에서 사용)
$conn = new mysqli($db_host, $db_user, $db_pass, $db_name);
if ($conn->connect_error) {
    // API 요청일 수 있으므로 조용히 실패 처리하거나 에러 로그 기록
    // die("DB Connection Failed: " . $conn->connect_error);
}
$conn->set_charset("utf8");
?>