<?php
// session_start() 대신 통합 auth.php 사용 (쿠키 경로 문제 해결)
require_once '../includes/auth.php';

// AJAX 요청 확인
$isAjax = (isset($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) == 'xmlhttprequest') || isset($_GET['ajax']);

// 모든 세션 변수 삭제
$_SESSION = array();

// 세션 쿠키가 있다면 삭제
if (ini_get("session.use_cookies")) {
    $params = session_get_cookie_params();
    setcookie(
        session_name(),
        '',
        time() - 42000,
        $params["path"],
        $params["domain"],
        $params["secure"],
        $params["httponly"]
    );
}

// 세션 파괴
session_destroy();

// AJAX 요청이면 JSON 응답 후 종료
if ($isAjax) {
    header('Content-Type: application/json');
    echo json_encode(['success' => true]);
    exit;
}

// 메시지와 함께 홈페이지로 리다이렉트 (일반 요청)
?>
<!DOCTYPE html>
<html lang="ko">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>CraftBox - 로그아웃</title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Noto Sans KR', sans-serif;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
        }

        .logout-container {
            background: white;
            padding: 40px;
            border-radius: 15px;
            box-shadow: 0 15px 35px rgba(0, 0, 0, 0.1);
            text-align: center;
            max-width: 400px;
            width: 100%;
            margin: 20px;
        }

        .logout-icon {
            font-size: 48px;
            margin-bottom: 20px;
        }

        .logout-container h2 {
            color: #2c3e50;
            margin-bottom: 10px;
            font-size: 24px;
        }

        .logout-container p {
            color: #7f8c8d;
            margin-bottom: 30px;
            line-height: 1.6;
        }

        .btn-home {
            display: inline-block;
            padding: 12px 24px;
            background: linear-gradient(135deg, #3498db, #2980b9);
            color: white;
            text-decoration: none;
            border-radius: 8px;
            font-weight: bold;
            transition: all 0.3s;
        }

        .btn-home:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(52, 152, 219, 0.3);
        }

        .redirect-info {
            margin-top: 20px;
            padding-top: 20px;
            border-top: 1px solid #ecf0f1;
            color: #95a5a6;
            font-size: 14px;
        }

        .countdown {
            font-weight: bold;
            color: #3498db;
        }
    </style>
    <script>
        let countdown = 3;
        function updateCountdown() {
            document.getElementById('countdown').textContent = countdown;
            countdown--;
            if (countdown < 0) {
                window.location.href = '../index.php';
            }
        }
        setInterval(updateCountdown, 1000);
    </script>
</head>

<body>
    <div class="logout-container">
        <div class="logout-icon">👋</div>
        <h2>로그아웃 완료</h2>
        <p>안전하게 로그아웃되었습니다.<br>CraftBox를 이용해 주셔서 감사합니다!</p>

        <a href="../index.php" class="btn-home">🏠 홈으로 돌아가기</a>

        <div class="redirect-info">
            <span class="countdown" id="countdown">3</span>초 후 자동으로 홈페이지로 이동합니다.
        </div>
    </div>
</body>

</html>