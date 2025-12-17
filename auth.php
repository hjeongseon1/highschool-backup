<?php
// auth.php - 인증 처리

// 세션 설정을 session_start() 전에
if (session_status() === PHP_SESSION_NONE) {
    ini_set('session.cookie_httponly', 1);
    ini_set('session.use_only_cookies', 1);
    session_start();
}

// 관리자 비밀번호
define('ADMIN_PASSWORD', 'h4075923!!');

// 로그인 체크 함수
function isLoggedIn() {
    return isset($_SESSION['admin_logged_in']) && $_SESSION['admin_logged_in'] === true;
}

// 로그인 처리
function handleLogin() {
    if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['password'])) {
        if ($_POST['password'] === ADMIN_PASSWORD) {
            $_SESSION['admin_logged_in'] = true;
            return true;
        }
        return false;
    }
    return null;
}

// 로그아웃 처리
function handleLogout() {
    session_destroy();
    header('Location: admin.php');
    exit;
}

// 로그인 페이지 표시
function showLoginPage($error = null) {
    ?>
    <!DOCTYPE html>
    <html lang="ko">
    <head>
        <meta charset="UTF-8">
        <meta name="viewport" content="width=device-width, initial-scale=1.0">
        <title>관리자 로그인</title>
        <style>
            body { font-family: 'Noto Sans KR', sans-serif; background: #f5f5f5; display: flex; justify-content: center; align-items: center; height: 100vh; margin: 0; }
            .login-box { background: white; padding: 40px; border-radius: 8px; box-shadow: 0 2px 10px rgba(0,0,0,0.1); }
            h2 { margin-bottom: 20px; color: #2c3e50; }
            input[type="password"] { padding: 10px; width: 250px; border: 1px solid #ddd; border-radius: 4px; font-size: 14px; }
            button { padding: 10px 20px; background: #3498db; color: white; border: none; border-radius: 4px; cursor: pointer; margin-top: 10px; width: 100%; font-size: 14px; }
            button:hover { background: #2980b9; }
            .error { color: #e74c3c; margin-top: 10px; font-size: 14px; }
        </style>
    </head>
    <body>
        <div class="login-box">
            <h2>🔐 관리자 로그인</h2>
            <form method="POST">
                <input type="password" name="password" placeholder="비밀번호" required autofocus>
                <button type="submit">로그인</button>
                <?php if ($error): ?>
                    <div class="error"><?php echo htmlspecialchars($error); ?></div>
                <?php endif; ?>
            </form>
        </div>
    </body>
    </html>
    <?php
    exit;
}

// 인증 필요 페이지 보호
function requireAuth() {
    $loginResult = handleLogin();
    
    if ($loginResult === false) {
        showLoginPage('비밀번호가 틀렸습니다.');
    }
    
    if (!isLoggedIn()) {
        showLoginPage();
    }
}
?>