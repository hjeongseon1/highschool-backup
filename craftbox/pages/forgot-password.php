<?php
// forgot-password.php - 비밀번호 재설정 페이지
session_start();

// DB 연결 설정
$host = 'mysql57db.hosting.kr';
$port = '3306';
$dbname = 'hk0hwupjqi2phhjp_htmlmake';
$username = 'hk0hwupjqi2phhjp_hjeongseon';
$password = 'h4075923!!';

try {
    $pdo = new PDO("mysql:host=$host;port=$port;dbname=$dbname;charset=utf8mb4", $username, $password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch (PDOException $e) {
    $error = "데이터베이스 연결 오류: " . $e->getMessage();
}

$message = '';
$messageType = '';
$step = 'request'; // request, reset, complete

// 비밀번호 재설정 요청 처리
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    if ($_POST['action'] === 'request') {
        $email = trim($_POST['email'] ?? '');
        
        if (empty($email)) {
            $message = '이메일을 입력해주세요.';
            $messageType = 'error';
        } else {
            try {
                // 사용자 존재 확인
                $stmt = $pdo->prepare("SELECT user_id, username FROM users WHERE email = ? AND status = 'active'");
                $stmt->execute([$email]);
                $user = $stmt->fetch();
                
                if ($user) {
                    // 재설정 토큰 생성
                    $token = bin2hex(random_bytes(32));
                    $expiry = date('Y-m-d H:i:s', strtotime('+1 hour'));
                    
                    // 기존 토큰 삭제
                    $stmt = $pdo->prepare("DELETE FROM password_resets WHERE user_id = ?");
                    $stmt->execute([$user['user_id']]);
                    
                    // 새 토큰 저장
                    $stmt = $pdo->prepare("INSERT INTO password_resets (user_id, token, expires_at) VALUES (?, ?, ?)");
                    $stmt->execute([$user['user_id'], $token, $expiry]);
                    
                    // 실제 환경에서는 이메일 발송
                    // mail($email, "비밀번호 재설정", "재설정 링크: " . $_SERVER['HTTP_HOST'] . "/forgot-password.php?token=$token");
                    
                    $message = "비밀번호 재설정 링크가 이메일로 발송되었습니다.<br><br>
                             <strong>개발 환경에서는 다음 링크를 사용하세요:</strong><br>
                             <a href='?token=$token' style='color: #3498db; text-decoration: none;'>
                             비밀번호 재설정하기 →</a>";
                    $messageType = 'success';
                } else {
                    $message = '등록되지 않은 이메일 주소입니다.';
                    $messageType = 'error';
                }
            } catch (PDOException $e) {
                $message = '오류가 발생했습니다: ' . $e->getMessage();
                $messageType = 'error';
            }
        }
    } elseif ($_POST['action'] === 'reset') {
        $token = $_POST['token'] ?? '';
        $new_password = $_POST['new_password'] ?? '';
        $confirm_password = $_POST['confirm_password'] ?? '';
        
        if (empty($new_password) || empty($confirm_password)) {
            $message = '새 비밀번호를 입력해주세요.';
            $messageType = 'error';
        } elseif ($new_password !== $confirm_password) {
            $message = '비밀번호가 일치하지 않습니다.';
            $messageType = 'error';
        } elseif (strlen($new_password) < 6) {
            $message = '비밀번호는 6자 이상이어야 합니다.';
            $messageType = 'error';
        } else {
            try {
                // 토큰 유효성 확인
                $stmt = $pdo->prepare("
                    SELECT pr.user_id, u.email 
                    FROM password_resets pr 
                    JOIN users u ON pr.user_id = u.user_id 
                    WHERE pr.token = ? AND pr.expires_at > NOW() AND pr.used_at IS NULL
                ");
                $stmt->execute([$token]);
                $reset = $stmt->fetch();
                
                if ($reset) {
                    // 비밀번호 업데이트
                    $hashed_password = password_hash($new_password, PASSWORD_DEFAULT);
                    $stmt = $pdo->prepare("UPDATE users SET password = ?, updated_at = NOW() WHERE user_id = ?");
                    $stmt->execute([$hashed_password, $reset['user_id']]);
                    
                    // 토큰 사용 처리
                    $stmt = $pdo->prepare("UPDATE password_resets SET used_at = NOW() WHERE token = ?");
                    $stmt->execute([$token]);
                    
                    $step = 'complete';
                    $message = '비밀번호가 성공적으로 변경되었습니다!';
                    $messageType = 'success';
                } else {
                    $message = '유효하지 않거나 만료된 재설정 링크입니다.';
                    $messageType = 'error';
                }
            } catch (PDOException $e) {
                $message = '오류가 발생했습니다: ' . $e->getMessage();
                $messageType = 'error';
            }
        }
    }
}

// 토큰으로 접근한 경우
if (isset($_GET['token'])) {
    $token = $_GET['token'];
    try {
        $stmt = $pdo->prepare("
            SELECT pr.user_id, u.email 
            FROM password_resets pr 
            JOIN users u ON pr.user_id = u.user_id 
            WHERE pr.token = ? AND pr.expires_at > NOW() AND pr.used_at IS NULL
        ");
        $stmt->execute([$token]);
        if ($stmt->fetch()) {
            $step = 'reset';
        } else {
            $message = '유효하지 않거나 만료된 재설정 링크입니다.';
            $messageType = 'error';
            $step = 'request';
        }
    } catch (PDOException $e) {
        $message = '오류가 발생했습니다: ' . $e->getMessage();
        $messageType = 'error';
        $step = 'request';
    }
}
?>
<!DOCTYPE html>
<html lang="ko">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>비밀번호 재설정 - CraftBox</title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            display: flex;
            justify-content: center;
            align-items: center;
            min-height: 100vh;
            padding: 20px;
        }
        
        .reset-container {
            background: white;
            padding: 40px;
            border-radius: 15px;
            box-shadow: 0 15px 35px rgba(0,0,0,0.15);
            width: 100%;
            max-width: 450px;
            text-align: center;
        }
        
        .reset-header {
            margin-bottom: 30px;
        }
        
        .reset-header h1 {
            color: #2c3e50;
            font-size: 28px;
            margin-bottom: 10px;
        }
        
        .reset-header p {
            color: #7f8c8d;
            font-size: 14px;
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
            border-radius: 8px;
            font-size: 16px;
            transition: border-color 0.3s;
        }
        
        .form-group input:focus {
            outline: none;
            border-color: #3498db;
        }
        
        .btn {
            width: 100%;
            padding: 15px;
            border: none;
            border-radius: 8px;
            font-size: 16px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s;
            margin-top: 10px;
        }
        
        .btn-primary {
            background: linear-gradient(135deg, #3498db, #2980b9);
            color: white;
        }
        
        .btn-primary:hover {
            background: linear-gradient(135deg, #2980b9, #21618c);
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(52, 152, 219, 0.3);
        }
        
        .message {
            padding: 15px;
            border-radius: 8px;
            margin: 20px 0;
            text-align: center;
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
        
        .links {
            margin-top: 20px;
            padding-top: 20px;
            border-top: 1px solid #ecf0f1;
        }
        
        .links a {
            color: #3498db;
            text-decoration: none;
            margin: 0 10px;
            font-size: 14px;
        }
        
        .links a:hover {
            color: #2980b9;
            text-decoration: underline;
        }
        
        .progress-steps {
            display: flex;
            justify-content: center;
            margin-bottom: 30px;
        }
        
        .step {
            width: 30px;
            height: 30px;
            border-radius: 50%;
            background: #ecf0f1;
            color: #bdc3c7;
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0 10px;
            font-weight: bold;
            position: relative;
        }
        
        .step.active {
            background: #3498db;
            color: white;
        }
        
        .step.completed {
            background: #27ae60;
            color: white;
        }
        
        .step::after {
            content: '';
            position: absolute;
            top: 50%;
            left: 100%;
            width: 20px;
            height: 2px;
            background: #ecf0f1;
            transform: translateY(-50%);
        }
        
        .step:last-child::after {
            display: none;
        }
        
        .step.completed::after {
            background: #27ae60;
        }
        
        @media (max-width: 480px) {
            .reset-container {
                padding: 30px 20px;
            }
            
            .progress-steps {
                display: none;
            }
        }
    </style>
</head>
<body>
    <div class="reset-container">
        <div class="reset-header">
            <h1>🔑 비밀번호 재설정</h1>
            <?php if ($step === 'request'): ?>
                <p>등록하신 이메일 주소를 입력해주세요</p>
            <?php elseif ($step === 'reset'): ?>
                <p>새로운 비밀번호를 설정해주세요</p>
            <?php else: ?>
                <p>비밀번호 재설정이 완료되었습니다</p>
            <?php endif; ?>
        </div>
        
        <!-- 진행 단계 표시 -->
        <div class="progress-steps">
            <div class="step <?php echo ($step === 'request') ? 'active' : 'completed'; ?>">1</div>
            <div class="step <?php echo ($step === 'reset') ? 'active' : (($step === 'complete') ? 'completed' : ''); ?>">2</div>
            <div class="step <?php echo ($step === 'complete') ? 'active' : ''; ?>">3</div>
        </div>
        
        <?php if ($message): ?>
            <div class="message <?php echo $messageType; ?>">
                <?php echo $message; ?>
            </div>
        <?php endif; ?>
        
        <?php if ($step === 'request'): ?>
            <!-- 이메일 입력 단계 -->
            <form method="POST">
                <input type="hidden" name="action" value="request">
                
                <div class="form-group">
                    <label for="email">이메일 주소</label>
                    <input type="email" id="email" name="email" 
                           placeholder="가입하신 이메일 주소를 입력하세요" 
                           required autofocus>
                </div>
                
                <button type="submit" class="btn btn-primary">
                    재설정 링크 보내기
                </button>
            </form>
            
        <?php elseif ($step === 'reset'): ?>
            <!-- 새 비밀번호 입력 단계 -->
            <form method="POST" onsubmit="return validatePassword()">
                <input type="hidden" name="action" value="reset">
                <input type="hidden" name="token" value="<?php echo htmlspecialchars($token ?? ''); ?>">
                
                <div class="form-group">
                    <label for="new_password">새 비밀번호</label>
                    <input type="password" id="new_password" name="new_password" 
                           placeholder="새 비밀번호를 입력하세요 (6자 이상)" 
                           required autofocus>
                </div>
                
                <div class="form-group">
                    <label for="confirm_password">비밀번호 확인</label>
                    <input type="password" id="confirm_password" name="confirm_password" 
                           placeholder="비밀번호를 다시 입력하세요" 
                           required>
                </div>
                
                <button type="submit" class="btn btn-primary">
                    비밀번호 변경하기
                </button>
            </form>
            
        <?php else: ?>
            <!-- 완료 단계 -->
            <div style="text-align: center; padding: 20px 0;">
                <div style="font-size: 48px; color: #27ae60; margin-bottom: 20px;">✅</div>
                <h3 style="color: #27ae60; margin-bottom: 15px;">비밀번호 재설정 완료!</h3>
                <p style="color: #7f8c8d; margin-bottom: 30px;">
                    새로운 비밀번호로 로그인할 수 있습니다.
                </p>
                <a href="user-login.php" class="btn btn-primary">
                    로그인하러 가기
                </a>
            </div>
        <?php endif; ?>
        
        <div class="links">
            <a href="user-login.php">← 로그인 페이지로</a>
            <a href="index.php">홈으로 가기</a>
            <a href="register.php">회원가입 →</a>
        </div>
    </div>
    
    <script>
        function validatePassword() {
            const password = document.getElementById('new_password').value;
            const confirmPassword = document.getElementById('confirm_password').value;
            
            if (password.length < 6) {
                alert('비밀번호는 6자 이상이어야 합니다.');
                return false;
            }
            
            if (password !== confirmPassword) {
                alert('비밀번호가 일치하지 않습니다.');
                return false;
            }
            
            return true;
        }
        
        // 비밀번호 실시간 확인
        document.getElementById('confirm_password')?.addEventListener('input', function() {
            const password = document.getElementById('new_password').value;
            const confirmPassword = this.value;
            
            if (confirmPassword && password !== confirmPassword) {
                this.style.borderColor = '#e74c3c';
            } else {
                this.style.borderColor = '#ecf0f1';
            }
        });
    </script>
</body>
</html>