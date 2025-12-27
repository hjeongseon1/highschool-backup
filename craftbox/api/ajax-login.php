<?php
header('Content-Type: application/json');
session_start();

// POST 요청만 허용
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => '잘못된 요청 방식입니다.']);
    exit;
}

// DB 연결 설정
$host = 'mysql57db.hosting.kr';
$dbname = 'hk0hwupjqi2phhjp_htmlmake';
$username_db = 'hk0hwupjqi2phhjp_hjeongseon';
$password_db = 'h4075923!!';

try {
    $pdo = new PDO("mysql:host=$host;dbname=$dbname;charset=utf8", $username_db, $password_db);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch (PDOException $e) {
    echo json_encode(['success' => false, 'message' => '데이터베이스 연결에 실패했습니다.']);
    exit;
}

// 입력값 검증
$username = trim($_POST['username'] ?? '');
$password = $_POST['password'] ?? '';

if (empty($username) || empty($password)) {
    echo json_encode(['success' => false, 'message' => '이메일/사용자명과 비밀번호를 모두 입력해주세요.']);
    exit;
}

try {
    // 이메일 또는 사용자명으로 사용자 조회
    $stmt = $pdo->prepare("
        SELECT user_id, username, email, password_hash, status, role, created_at 
        FROM users 
        WHERE email = ? OR username = ?
    ");
    $stmt->execute([$username, $username]);
    $user = $stmt->fetch();

    if (!$user) {
        echo json_encode(['success' => false, 'message' => '등록되지 않은 사용자입니다.']);
        exit;
    }

    // 계정 상태 확인
    if ($user['status'] !== 'active') {
        echo json_encode(['success' => false, 'message' => '비활성화된 계정입니다. 관리자에게 문의하세요.']);
        exit;
    }

    // 비밀번호 확인
    if (!password_verify($password, $user['password_hash'])) {
        echo json_encode(['success' => false, 'message' => '비밀번호가 일치하지 않습니다.']);
        exit;
    }

    // 세션 하이재킹 방지 및 세션 고정 공격 방지
    session_regenerate_id(true);

    // 세션 설정
    $_SESSION['user_id'] = $user['user_id'];
    $_SESSION['username'] = $user['username'];
    $_SESSION['email'] = $user['email'];
    $_SESSION['role'] = $user['role']; // 역할 저장
    $_SESSION['login_time'] = time();

    // [Security] 현재 세션 ID를 DB에 저장 (동시 접속 차단용)
    try {
        $current_sid = session_id();
        $upStmt = $pdo->prepare("UPDATE users SET last_session_id = ? WHERE user_id = ?");
        $upStmt->execute([$current_sid, $user['user_id']]);
    } catch (Exception $e) {
        // 컬럼이 없거나 실패해도 로그인은 진행 (초기 호환성)
    }

    // 로그인 세션 기록 (user_sessions 테이블에 저장)
    try {
        $sessionToken = bin2hex(random_bytes(32));
        $stmt = $pdo->prepare("
            INSERT INTO user_sessions (user_id, session_token, ip_address, user_agent, login_time) 
            VALUES (?, ?, ?, ?, NOW())
        ");
        $stmt->execute([
            $user['user_id'],
            $sessionToken,
            $_SERVER['REMOTE_ADDR'] ?? '',
            $_SERVER['HTTP_USER_AGENT'] ?? ''
        ]);

        $_SESSION['session_token'] = $sessionToken;
    } catch (Exception $e) {
        // 세션 기록 실패해도 로그인은 성공으로 처리
    }

    // 성공 응답
    echo json_encode([
        'success' => true,
        'message' => '로그인 성공!',
        'user' => [
            'username' => $user['username'],
            'email' => $user['email']
        ]
    ]);

} catch (PDOException $e) {
    echo json_encode(['success' => false, 'message' => '로그인 처리 중 오류가 발생했습니다.']);
} catch (Exception $e) {
    echo json_encode(['success' => false, 'message' => '예상치 못한 오류가 발생했습니다.']);
}
?>