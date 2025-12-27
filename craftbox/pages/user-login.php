<?php
// user-login.php - 사용자 로그인 페이지
// session_start() 대신 통합 auth.php 사용 (쿠키 경로 문제 해결)
require_once '../includes/auth.php';

// DB 연결 설정
require_once '../includes/config.php';

$host = $db_config['host'];
$dbname = $db_config['dbname'];
$username = $db_config['username'];
$password = $db_config['password'];

try {
    $pdo = new PDO("mysql:host=$host;dbname=$dbname;charset=utf8", $username, $password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch (PDOException $e) {
    // AJAX 요청인 경우 JSON 에러 반환
    if (!empty($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) == 'xmlhttprequest') {
        header('Content-Type: application/json');
        echo json_encode(['success' => false, 'message' => "DB 연결 오류: " . $e->getMessage()]);
        exit;
    }
    die("DB 연결 오류: " . $e->getMessage());
}

$message = '';
$messageType = '';

// 이미 로그인된 경우 메인 페이지로 리다이렉트
if (isset($_SESSION['user_id'])) {
    header('Location: ../index.php');
    exit;
}

// 로그인 처리
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'login') {
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';

    // AJAX 요청 여부 확인
    $isAjax = !empty($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) ==
        'xmlhttprequest';

    if (empty($email) || empty($password)) {
        $message = '이메일과 비밀번호를 모두 입력해주세요.';

        if ($isAjax) {
            header('Content-Type: application/json');
            echo json_encode(['success' => false, 'message' => $message]);
            exit;
        }
    } else {
        try {
            // 사용자 조회 (이메일 또는 사용자명으로) - role 추가
            $stmt = $pdo->prepare("SELECT user_id, username, email, password_hash, status, role FROM users WHERE (email = ? OR
username = ?) AND status = 'active'");
            $stmt->execute([$email, $email]);
            $user = $stmt->fetch(PDO::FETCH_ASSOC);

            // 비밀번호 확인 (password -> password_hash)
            if ($user && password_verify($password, $user['password_hash'])) {
                // 로그인 성공
                $_SESSION['user_id'] = $user['user_id'];
                $_SESSION['username'] = $user['username'];
                $_SESSION['email'] = $user['email'];
                $_SESSION['role'] = $user['role']; // 역할 저장
                $_SESSION['login_time'] = time();

                // 관리자 권한 부여 (admin 계정 통합)
                if ($user['role'] === 'admin') {
                    $_SESSION['admin_logged_in'] = true;
                }

                // 로그인 세션 기록
                $stmt = $pdo->prepare("INSERT INTO user_sessions (user_id, session_token, ip_address, user_agent, login_time) VALUES (?,
?, ?, ?, NOW())");
                $sessionToken = bin2hex(random_bytes(32));
                $stmt->execute([
                    $user['user_id'],
                    $sessionToken,
                    $_SERVER['REMOTE_ADDR'] ?? '',
                    $_SERVER['HTTP_USER_AGENT'] ?? ''
                ]);
                $_SESSION['session_token'] = $sessionToken;

                $redirect = $_GET['redirect'] ?? '../index.php';

                // AJAX 성공 응답
                if ($isAjax) {
                    header('Content-Type: application/json');
                    echo json_encode(['success' => true, 'redirect' => $redirect]);
                    exit;
                }

                // 일반 요청 리다이렉트
                header('Location: ' . $redirect);
                exit;
            } else {
                $message = '이메일 또는 비밀번호가 올바르지 않습니다.';
                if ($isAjax) {
                    header('Content-Type: application/json');
                    echo json_encode(['success' => false, 'message' => $message]);
                    exit;
                }
            }
        } catch (PDOException $e) {
            $message = '로그인 중 오류가 발생했습니다: ' . $e->getMessage();
            if ($isAjax) {
                header('Content-Type: application/json');
                echo json_encode(['success' => false, 'message' => $message]);
                exit;
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="ko">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>로그인 - CraftBox</title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Noto Sans KR', sans-serif;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            display: flex;
            justify-content: center;
            align-items: center;
            min-height: 100vh;
            padding: 20px;
        }

        .login-container {
            background: white;
            padding: 40px;
            border-radius: 20px;
            box-shadow: 0 20px 40px rgba(0, 0, 0, 0.1);
            width: 100%;
            max-width: 450px;
            text-align: center;
            backdrop-filter: blur(10px);
        }

        .logo {
            font-size: 48px;
            margin-bottom: 20px;
        }

        .login-header h1 {
            color: #2c3e50;
            margin-bottom: 10px;
            font-size: 28px;
            font-weight: 700;
        }

        .login-header p {
            color: #7f8c8d;
            margin-bottom: 30px;
            font-size: 16px;
        }

        .form-group {
            margin-bottom: 20px;
            text-align: left;
        }

        .form-group label {
            display: block;
            margin-bottom: 8px;
            color: #2c3e50;
            font-weight: 500;
            font-size: 14px;
        }

        .form-group input {
            width: 100%;
            padding: 15px;
            border: 2px solid #ecf0f1;
            border-radius: 10px;
            font-size: 16px;
            transition: all 0.3s;
            box-sizing: border-box;
        }

        .form-group input:focus {
            outline: none;
            border-color: #3498db;
            box-shadow: 0 0 0 3px rgba(52, 152, 219, 0.1);
        }

        .login-button {
            width: 100%;
            padding: 15px;
            background: linear-gradient(135deg, #3498db, #2980b9);
            color: white;
            border: none;
            border-radius: 10px;
            cursor: pointer;
            font-size: 16px;
            font-weight: 600;
            transition: all 0.3s;
            margin: 20px 0;
        }

        .login-button:hover {
            background: linear-gradient(135deg, #2980b9, #21618c);
            transform: translateY(-2px);
            box-shadow: 0 10px 20px rgba(52, 152, 219, 0.3);
        }

        .message {
            padding: 15px;
            border-radius: 10px;
            margin-bottom: 20px;
            font-size: 14px;
            animation: slideIn 0.3s;
        }

        .message.success {
            background: #d4edda;
            color: #155724;
            border: 1px solid #c3e6cb;
        }

        .message.error {
            background: #f8d7da;
            color: #721c24;
            border: 1px solid #f5c6cb;
        }

        .divider {
            margin: 30px 0;
            position: relative;
        }

        .divider::before {
            content: '';
            position: absolute;
            top: 50%;
            left: 0;
            right: 0;
            height: 1px;
            background: #ecf0f1;
        }

        .divider span {
            background: white;
            padding: 0 20px;
            color: #7f8c8d;
            font-size: 14px;
        }

        .auth-links {
            display: flex;
            justify-content: space-between;
            margin-top: 20px;
        }

        .auth-links a {
            color: #3498db;
            text-decoration: none;
            font-size: 14px;
            transition: color 0.3s;
        }

        .auth-links a:hover {
            color: #2980b9;
            text-decoration: underline;
        }

        .home-link {
            margin-top: 30px;
            padding-top: 20px;
            border-top: 1px solid #ecf0f1;
        }

        .home-link a {
            color: #7f8c8d;
            text-decoration: none;
            font-size: 14px;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            transition: color 0.3s;
        }

        .home-link a:hover {
            color: #3498db;
        }

        .register-prompt {
            background: #e8f4f8;
            padding: 20px;
            border-radius: 10px;
            margin-top: 20px;
            border: 1px solid #b8e6f0;
        }

        .register-prompt p {
            color: #2c3e50;
            margin-bottom: 15px;
            font-size: 14px;
        }

        .register-button {
            background: linear-gradient(135deg, #27ae60, #229954);
            color: white;
            padding: 12px 24px;
            border: none;
            border-radius: 8px;
            text-decoration: none;
            display: inline-block;
            font-size: 14px;
            font-weight: 500;
            transition: all 0.3s;
        }

        .register-button:hover {
            background: linear-gradient(135deg, #229954, #1e8449);
            transform: translateY(-1px);
            box-shadow: 0 5px 15px rgba(39, 174, 96, 0.3);
        }

        @keyframes slideIn {
            from {
                transform: translateY(-20px);
                opacity: 0;
            }

            to {
                transform: translateY(0);
                opacity: 1;
            }
        }

        @media (max-width: 480px) {
            .login-container {
                padding: 30px 25px;
                margin: 10px;
            }

            .login-header h1 {
                font-size: 24px;
            }

            .auth-links {
                flex-direction: column;
                gap: 10px;
                text-align: center;
            }
        }
    </style>
</head>

<body>
    <div class="login-container">
        <div class="logo">🔐</div>
        <div class="login-header">
            <h1>로그인</h1>
            <p>계정에 로그인하여 더 많은 기능을 이용하세요</p>
        </div>

        <?php if ($message): ?>
            <div class="message <?php echo $messageType; ?>">
                <?php echo $messageType === 'error' ? '❌' : '✅'; ?>     <?php echo htmlspecialchars($message); ?>
            </div>
        <?php endif; ?>

        <form method="POST">
            <input type="hidden" name="action" value="login">

            <div class="form-group">
                <label for="email">이메일 또는 사용자명</label>
                <input type="text" id="email" name="email"
                    value="<?php echo htmlspecialchars($_POST['email'] ?? ''); ?>" placeholder="이메일 주소 또는 사용자명을 입력하세요"
                    required autofocus>
            </div>

            <div class="form-group">
                <label for="password">비밀번호</label>
                <input type="password" id="password" name="password" placeholder="비밀번호를 입력하세요" required>
            </div>

            <button type="submit" class="login-button">🚀 로그인</button>
        </form>

        <div class="auth-links">
            <a href="forgot-password.php">비밀번호를 잊으셨나요?</a>
            <a href="register.php">계정이 없으신가요?</a>
        </div>

        <div class="register-prompt">
            <p><strong>아직 계정이 없으신가요?</strong></p>
            <p>지금 가입하고 더 많은 기능을 이용해보세요!</p>
            <a href="register.php" class="register-button">✨ 회원가입</a>
        </div>

        <div class="home-link">
            <a href="index.php">
                ← 메인 페이지로 돌아가기
            </a>
        </div>
    </div>

    <script>
        // Enter 키로 로그인
        document.addEventListener('keypress', function (e) {
            if (e.key === 'Enter' && e.target.type !== 'submit') {
                document.querySelector('form').submit();
            }
        });
    </script>
</body>

</html>