<?php
// login.php - 로그인 처리 페이지
// 생성일: 2024-xx-xx

require_once 'auth.php';

// 이미 로그인된 경우 메인 페이지로 리디렉션
if (isLoggedIn()) {
    header('Location: index.php');
    exit;
}

// 로그인 처리
$loginResult = handleLogin();
$errorMessage = null;

if ($loginResult === false) {
    $errorMessage = '비밀번호가 틀렸습니다.';
}

// 로그아웃 요청 처리
if (isset($_GET['action']) && $_GET['action'] === 'logout') {
    handleLogout();
}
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
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            display: flex; 
            justify-content: center; 
            align-items: center; 
            height: 100vh; 
            margin: 0;
        }
        
        .login-container { 
            background: white; 
            padding: 50px 40px; 
            border-radius: 12px; 
            box-shadow: 0 10px 30px rgba(0,0,0,0.2);
            width: 100%;
            max-width: 400px;
            text-align: center;
        }
        
        .login-header {
            margin-bottom: 30px;
        }
        
        .login-header h1 { 
            margin: 0 0 10px 0; 
            color: #2c3e50; 
            font-size: 28px;
            font-weight: 700;
        }
        
        .login-header p {
            color: #7f8c8d;
            margin: 0;
            font-size: 14px;
        }
        
        .login-form {
            width: 100%;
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
        
        .form-group input[type="password"] { 
            width: 100%;
            padding: 15px;
            border: 2px solid #ecf0f1;
            border-radius: 8px;
            font-size: 16px;
            transition: border-color 0.3s;
            box-sizing: border-box;
        }
        
        .form-group input[type="password"]:focus {
            outline: none;
            border-color: #3498db;
        }
        
        .login-button { 
            width: 100%;
            padding: 15px;
            background: linear-gradient(135deg, #3498db, #2980b9);
            color: white; 
            border: none; 
            border-radius: 8px; 
            cursor: pointer; 
            font-size: 16px;
            font-weight: 600;
            transition: all 0.3s;
            margin-top: 10px;
        }
        
        .login-button:hover { 
            background: linear-gradient(135deg, #2980b9, #21618c);
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(52, 152, 219, 0.3);
        }
        
        .error-message { 
            color: #e74c3c; 
            margin-top: 15px; 
            font-size: 14px;
            background: #fdf2f2;
            padding: 10px;
            border-radius: 6px;
            border: 1px solid #f5c6cb;
        }
        
        .home-link {
            margin-top: 20px;
        }
        
        .home-link a {
            color: #7f8c8d;
            text-decoration: none;
            font-size: 14px;
            transition: color 0.3s;
        }
        
        .home-link a:hover {
            color: #3498db;
        }
        
        @media (max-width: 480px) {
            .login-container {
                margin: 20px;
                padding: 30px 25px;
            }
        }
    </style>
</head>
<body>
    <div class="login-container">
        <div class="login-header">
            <h1>🔐 관리자 로그인</h1>
            <p>시스템 관리자 권한이 필요합니다</p>
        </div>
        
        <form class="login-form" method="POST">
            <div class="form-group">
                <label for="password">비밀번호</label>
                <input type="password" 
                       id="password"
                       name="password" 
                       placeholder="관리자 비밀번호를 입력하세요" 
                       required 
                       autofocus>
            </div>
            
            <button type="submit" class="login-button">로그인</button>
            
            <?php if ($errorMessage): ?>
                <div class="error-message">
                    ❌ <?php echo htmlspecialchars($errorMessage); ?>
                </div>
            <?php endif; ?>
        </form>
        
        <div class="home-link">
            <a href="index.php">← 메인 페이지로 돌아가기</a>
        </div>
    </div>
</body>
</html>