<?php
// auth.php - 인증 처리

// 세션 설정을 session_start() 전에
if (session_status() === PHP_SESSION_NONE) {
    // 세션 쿠키가 모든 경로에서 유효하도록 설정
    session_set_cookie_params(0, '/');
    ini_set('session.cookie_httponly', 1);
    ini_set('session.use_only_cookies', 1);
    session_start();
}

// [Security] 동시 접속 차단 (Concurrent Login Control)
// 로그인 상태라면 DB의 last_session_id와 현재 session_id를 비교
if (isset($_SESSION['user_id'])) {
    require_once dirname(__FILE__) . '/config.php'; // DB 연결 정보 확보
    try {
        $checkPdo = new PDO(
            "mysql:host={$db_config['host']};dbname={$db_config['dbname']};charset=utf8",
            $db_config['username'],
            $db_config['password']
        );
        $checkStmt = $checkPdo->prepare("SELECT last_session_id FROM users WHERE user_id = ?");
        $checkStmt->execute([$_SESSION['user_id']]);
        $dbSessionId = $checkStmt->fetchColumn();

        // DB에 세션값이 있고, 내 세션과 다르다면 -> 다른 기기에서 로그인했다는 뜻
        if ($dbSessionId && $dbSessionId !== session_id()) {
            // 세션 파괴 및 로그아웃 처리
            session_unset();
            session_destroy();
            echo "<script>
                alert('다른 기기나 브라우저에서 로그인되어 현재 접속이 종료되었습니다.\\n(본인이 아니라면 비밀번호를 변경해주세요.)');
                location.href = '" . (strpos($_SERVER['PHP_SELF'], '/admin/') !== false ? '../index.php' : 'index.php') . "';
            </script>";
            exit;
        }
    } catch (Exception $e) {
        // DB 에러 등 검사 실패 시에는 일단 통과 (사용성 보장)
    }
}

// 관리자 비밀번호
define('ADMIN_PASSWORD', 'h4075923!!');

// 로그인 체크 함수
function isLoggedIn()
{
    return isset($_SESSION['admin_logged_in']) && $_SESSION['admin_logged_in'] === true;
}

// 로그인 처리
function handleLogin()
{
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
function handleLogout()
{
    session_destroy();

    $redirect = 'index.php';
    if (isset($GLOBALS['rel_path'])) {
        $redirect = $GLOBALS['rel_path'] . 'index.php';
    }

    header("Location: $redirect");
    exit;
}

// 로그인 페이지 표시
function showLoginPage($error = null)
{
    ?>
    <!DOCTYPE html>
    <html lang="ko">

    <head>
        <meta charset="UTF-8">
        <meta name="viewport" content="width=device-width, initial-scale=1.0">
        <title>관리자 로그인</title>
        <style>
            body {
                font-family: 'Noto Sans KR', sans-serif;
                background: #f5f5f5;
                display: flex;
                justify-content: center;
                align-items: center;
                height: 100vh;
                margin: 0;
            }

            .login-box {
                background: white;
                padding: 40px;
                border-radius: 8px;
                box-shadow: 0 2px 10px rgba(0, 0, 0, 0.1);
            }

            h2 {
                margin-bottom: 20px;
                color: #2c3e50;
            }

            input[type="password"] {
                padding: 10px;
                width: 250px;
                border: 1px solid #ddd;
                border-radius: 4px;
                font-size: 14px;
            }

            button {
                padding: 10px 20px;
                background: #3498db;
                color: white;
                border: none;
                border-radius: 4px;
                cursor: pointer;
                margin-top: 10px;
                width: 100%;
                font-size: 14px;
            }

            button:hover {
                background: #2980b9;
            }

            .error {
                color: #e74c3c;
                margin-top: 10px;
                font-size: 14px;
            }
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
function requireAuth()
{
    $loginResult = handleLogin();

    if ($loginResult === false) {
        showLoginPage('비밀번호가 틀렸습니다.');
    }

    if (!isLoggedIn()) {
        showLoginPage();
    }
}
?>