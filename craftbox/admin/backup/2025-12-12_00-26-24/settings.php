<?php
// settings.php - 시스템 설정 파일
// 마지막 수정: 2025-12-11 10:36:17

// 데이터베이스 설정
define('DB_HOST', 'mysql57db.hosting.kr');
define('DB_NAME', 'hk0hwupjqi2phhjp_htmlmake');
define('DB_USER', 'hk0hwupjqi2phhjp_hjeongseon');
define('DB_PASS', 'h4075923!!');

// AI API 키들
define('CLAUDE_API_KEY', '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');
define('GEMINI_API_KEY', 'AIzaSyBDh789Pn8nPSkivTe9KKcMSuz6jedO3PA');
define('OPENAI_API_KEY', '');

// 기본 AI 설정 (claude, gemini, openai)
define('DEFAULT_AI', 'gemini');

// DB 연결 생성
try {
    $conn = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);
    $conn->set_charset('utf8mb4');
    
    if ($conn->connect_error) {
        throw new Exception('DB 연결 실패: ' . $conn->connect_error);
    }
} catch (Exception $e) {
    error_log($e->getMessage());
    $conn = null;
}
?>