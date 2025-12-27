<?php
header('Content-Type: application/json');
session_start();

// POST 요청만 허용
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => '잘못된 요청 방식입니다.']);
    exit;
}

// 로그인 상태 확인
if (!isset($_SESSION['user_id'])) {
    echo json_encode(['success' => false, 'message' => '로그인되어 있지 않습니다.']);
    exit;
}

// DB 연결 설정 (세션 종료 기록용)
$host = 'mysql57db.hosting.kr';
$dbname = 'hk0hwupjqi2phhjp_htmlmake';
$username_db = 'hk0hwupjqi2phhjp_hjeongseon';
$password_db = 'h4075923!!';

try {
    $pdo = new PDO("mysql:host=$host;dbname=$dbname;charset=utf8", $username_db, $password_db);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    
    // 현재 세션을 종료된 것으로 기록
    if (isset($_SESSION['session_token'])) {
        $stmt = $pdo->prepare("
            UPDATE user_sessions 
            SET logout_time = NOW(), is_active = 0 
            WHERE session_token = ? AND user_id = ?
        ");
        $stmt->execute([$_SESSION['session_token'], $_SESSION['user_id']]);
    }
} catch (Exception $e) {
    // DB 오류가 있어도 로그아웃은 진행
}

// 사용자 정보 백업 (응답용)
$username = $_SESSION['username'] ?? '사용자';

// 세션 완전 삭제
session_unset();
session_destroy();

// 새 세션 시작 (보안상 권장)
session_start();
session_regenerate_id(true);

// 성공 응답
echo json_encode([
    'success' => true,
    'message' => $username . '님, 안전하게 로그아웃되었습니다.'
]);
?>