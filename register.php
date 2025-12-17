<!DOCTYPE html>
<html lang="ko">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>CraftBox - 회원가입</title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { 
            font-family: 'Noto Sans KR', sans-serif; 
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
        }

        .register-container {
            background: white;
            padding: 40px;
            border-radius: 15px;
            box-shadow: 0 15px 35px rgba(0,0,0,0.1);
            width: 100%;
            max-width: 450px;
            position: relative;
        }

        .register-header {
            text-align: center;
            margin-bottom: 30px;
        }

        .register-header h1 {
            color: #2c3e50;
            font-size: 28px;
            margin-bottom: 5px;
        }

        .register-header p {
            color: #7f8c8d;
            font-size: 14px;
        }

        .form-group {
            margin-bottom: 20px;
            position: relative;
        }

        .form-group label {
            display: block;
            color: #2c3e50;
            font-weight: bold;
            margin-bottom: 5px;
            font-size: 14px;
        }

        .form-group input {
            width: 100%;
            padding: 12px 15px;
            border: 2px solid #ecf0f1;
            border-radius: 8px;
            font-size: 14px;
            transition: all 0.3s;
            background: #f8f9fa;
        }

        .form-group input:focus {
            outline: none;
            border-color: #3498db;
            background: white;
            box-shadow: 0 0 0 3px rgba(52, 152, 219, 0.1);
        }

        .password-requirements {
            margin-top: 5px;
            padding: 10px;
            background: #ecf0f1;
            border-radius: 5px;
            font-size: 12px;
            color: #7f8c8d;
        }

        .requirement {
            margin: 2px 0;
            display: flex;
            align-items: center;
        }

        .requirement.valid {
            color: #27ae60;
        }

        .requirement .icon {
            margin-right: 5px;
            width: 12px;
        }

        .register-btn {
            width: 100%;
            padding: 14px;
            background: linear-gradient(135deg, #3498db, #2980b9);
            color: white;
            border: none;
            border-radius: 8px;
            font-size: 16px;
            font-weight: bold;
            cursor: pointer;
            transition: all 0.3s;
            margin-top: 10px;
        }

        .register-btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(52, 152, 219, 0.3);
        }

        .register-btn:disabled {
            background: #bdc3c7;
            cursor: not-allowed;
            transform: none;
            box-shadow: none;
        }

        .login-link {
            text-align: center;
            margin-top: 20px;
            padding-top: 20px;
            border-top: 1px solid #ecf0f1;
        }

        .login-link a {
            color: #3498db;
            text-decoration: none;
            font-weight: bold;
        }

        .login-link a:hover {
            text-decoration: underline;
        }

        .back-home {
            position: absolute;
            top: 15px;
            left: 15px;
            color: #7f8c8d;
            text-decoration: none;
            font-size: 14px;
            display: flex;
            align-items: center;
        }

        .back-home:hover {
            color: #3498db;
        }

        .alert {
            padding: 12px;
            border-radius: 8px;
            margin-bottom: 20px;
            font-size: 14px;
        }

        .alert.success {
            background: #d4edda;
            border: 1px solid #c3e6cb;
            color: #155724;
        }

        .alert.error {
            background: #f8d7da;
            border: 1px solid #f5c6cb;
            color: #721c24;
        }

        .email-notice {
            background: #e3f2fd;
            border: 1px solid #bbdefb;
            color: #1565c0;
            padding: 10px;
            border-radius: 5px;
            font-size: 12px;
            margin-bottom: 15px;
            display: flex;
            align-items: center;
        }

        .email-notice .icon {
            margin-right: 8px;
            font-size: 16px;
        }

        @media (max-width: 480px) {
            .register-container {
                margin: 20px;
                padding: 30px 25px;
            }
        }
    </style>
</head>
<body>
    <?php
    session_start();
    
    // DB 연결 설정
    $host = 'mysql57db.hosting.kr';
    $dbname = 'hk0hwupjqi2phhjp_htmlmake';
    $username = 'hk0hwupjqi2phhjp_hjeongseon';
    $password = 'h4075923!!';
    
    $message = '';
    $messageType = '';
    
    if ($_SERVER['REQUEST_METHOD'] == 'POST') {
        $username_input = trim($_POST['username']);
        $email = trim($_POST['email']);
        $password_input = $_POST['password'];
        $confirm_password = $_POST['confirm_password'];
        
        // 유효성 검사
        $errors = [];
        
        if (empty($username_input)) {
            $errors[] = '사용자명을 입력해주세요.';
        } elseif (strlen($username_input) < 3) {
            $errors[] = '사용자명은 3자 이상이어야 합니다.';
        }
        
        if (empty($email)) {
            $errors[] = '이메일을 입력해주세요.';
        } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $errors[] = '올바른 이메일 주소를 입력해주세요.';
        }
        
        if (empty($password_input)) {
            $errors[] = '비밀번호를 입력해주세요.';
        } elseif (strlen($password_input) < 6) {
            $errors[] = '비밀번호는 6자 이상이어야 합니다.';
        }
        
        if ($password_input !== $confirm_password) {
            $errors[] = '비밀번호가 일치하지 않습니다.';
        }
        
        if (empty($errors)) {
            try {
                // DB 연결
                $pdo = new PDO("mysql:host=$host;dbname=$dbname;charset=utf8", $username, $password);
                $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
                
                // users 테이블이 없으면 생성
                $createTable = "CREATE TABLE IF NOT EXISTS users (
                    id INT AUTO_INCREMENT PRIMARY KEY,
                    username VARCHAR(50) UNIQUE NOT NULL,
                    email VARCHAR(100) UNIQUE NOT NULL,
                    password VARCHAR(255) NOT NULL,
                    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                    status ENUM('active', 'inactive') DEFAULT 'active'
                )";
                $pdo->exec($createTable);
                
                // 중복 검사
                $checkUser = $pdo->prepare("SELECT * FROM users WHERE username = ? OR email = ?");
                $checkUser->execute([$username_input, $email]);
                
                if ($checkUser->rowCount() > 0) {
                    $existing = $checkUser->fetch();
                    if ($existing['username'] === $username_input) {
                        $message = '이미 사용중인 사용자명입니다.';
                    } else {
                        $message = '이미 사용중인 이메일입니다.';
                    }
                    $messageType = 'error';
                } else {
                    // 비밀번호 해시화
                    $hashedPassword = password_hash($password_input, PASSWORD_DEFAULT);
                    
                    // 사용자 등록
                    $insertUser = $pdo->prepare("INSERT INTO users (username, email, password) VALUES (?, ?, ?)");
                    $insertUser->execute([$username_input, $email, $hashedPassword]);
                    
                    $message = '회원가입이 완료되었습니다! 로그인해주세요.';
                    $messageType = 'success';
                    
                    // 3초 후 로그인 페이지로 리다이렉트
                    header("refresh:3;url=user-login.php");
                }
            } catch (PDOException $e) {
                $message = 'DB 연결 오류: ' . $e->getMessage();
                $messageType = 'error';
            }
        } else {
            $message = implode('<br>', $errors);
            $messageType = 'error';
        }
    }
    ?>

    <div class="register-container">
        <a href="index.php" class="back-home">← 홈으로</a>
        
        <div class="register-header">
            <h1>🛠️ CraftBox</h1>
            <p>새 계정을 만들어보세요</p>
        </div>

        <!-- 이메일 사용 안내 -->
        <div class="email-notice">
            <span class="icon">ℹ️</span>
            <div>
                <strong>중요:</strong> 이메일 주소가 로그인 아이디로 사용됩니다.<br>
                이메일 또는 사용자명 둘 다로 로그인 가능합니다.
            </div>
        </div>

        <?php if ($message): ?>
        <div class="alert <?php echo $messageType; ?>">
            <?php echo $message; ?>
        </div>
        <?php endif; ?>

        <form method="POST" id="registerForm">
            <div class="form-group">
                <label for="username">사용자명 (닉네임)</label>
                <input type="text" id="username" name="username" required 
                       value="<?php echo isset($_POST['username']) ? htmlspecialchars($_POST['username']) : ''; ?>"
                       placeholder="3자 이상의 사용자명 (선택적 로그인용)">
            </div>

            <div class="form-group">
                <label for="email">이메일 주소 (로그인 아이디)</label>
                <input type="email" id="email" name="email" required 
                       value="<?php echo isset($_POST['email']) ? htmlspecialchars($_POST['email']) : ''; ?>"
                       placeholder="example@email.com (필수 로그인 아이디)">
            </div>

            <div class="form-group">
                <label for="password">비밀번호</label>
                <input type="password" id="password" name="password" required 
                       placeholder="6자 이상의 비밀번호" onkeyup="checkPassword()">
                <div class="password-requirements" id="passwordRequirements" style="display: none;">
                    <div class="requirement" id="length">
                        <span class="icon">❌</span> 6자 이상
                    </div>
                    <div class="requirement" id="number">
                        <span class="icon">❌</span> 숫자 포함
                    </div>
                    <div class="requirement" id="special">
                        <span class="icon">❌</span> 특수문자 포함
                    </div>
                </div>
            </div>

            <div class="form-group">
                <label for="confirm_password">비밀번호 확인</label>
                <input type="password" id="confirm_password" name="confirm_password" required 
                       placeholder="비밀번호를 다시 입력하세요" onkeyup="checkPasswordMatch()">
                <div id="passwordMatch" style="margin-top: 5px; font-size: 12px;"></div>
            </div>

            <button type="submit" class="register-btn" id="submitBtn" disabled>
                회원가입
            </button>
        </form>

        <div class="login-link">
            이미 계정이 있으신가요? <a href="user-login.php">로그인하기</a>
        </div>
    </div>

    <script>
    function checkPassword() {
        const password = document.getElementById('password').value;
        const requirements = document.getElementById('passwordRequirements');
        
        if (password.length > 0) {
            requirements.style.display = 'block';
        } else {
            requirements.style.display = 'none';
        }
        
        // 길이 체크
        const lengthReq = document.getElementById('length');
        if (password.length >= 6) {
            lengthReq.classList.add('valid');
            lengthReq.querySelector('.icon').textContent = '✅';
        } else {
            lengthReq.classList.remove('valid');
            lengthReq.querySelector('.icon').textContent = '❌';
        }
        
        // 숫자 체크
        const numberReq = document.getElementById('number');
        if (/\d/.test(password)) {
            numberReq.classList.add('valid');
            numberReq.querySelector('.icon').textContent = '✅';
        } else {
            numberReq.classList.remove('valid');
            numberReq.querySelector('.icon').textContent = '❌';
        }
        
        // 특수문자 체크
        const specialReq = document.getElementById('special');
        if (/[!@#$%^&*(),.?":{}|<>]/.test(password)) {
            specialReq.classList.add('valid');
            specialReq.querySelector('.icon').textContent = '✅';
        } else {
            specialReq.classList.remove('valid');
            specialReq.querySelector('.icon').textContent = '❌';
        }
        
        checkPasswordMatch();
        updateSubmitButton();
    }
    
    function checkPasswordMatch() {
        const password = document.getElementById('password').value;
        const confirmPassword = document.getElementById('confirm_password').value;
        const matchDiv = document.getElementById('passwordMatch');
        
        if (confirmPassword.length > 0) {
            if (password === confirmPassword) {
                matchDiv.innerHTML = '<span style="color: #27ae60;">✅ 비밀번호가 일치합니다</span>';
            } else {
                matchDiv.innerHTML = '<span style="color: #e74c3c;">❌ 비밀번호가 일치하지 않습니다</span>';
            }
        } else {
            matchDiv.innerHTML = '';
        }
        
        updateSubmitButton();
    }
    
    function updateSubmitButton() {
        const username = document.getElementById('username').value;
        const email = document.getElementById('email').value;
        const password = document.getElementById('password').value;
        const confirmPassword = document.getElementById('confirm_password').value;
        const submitBtn = document.getElementById('submitBtn');
        
        // 모든 필드가 채워지고 비밀번호가 일치하고 요구사항을 만족하는지 체크
        const isValid = username.length >= 3 &&
                       email.includes('@') &&
                       password.length >= 6 &&
                       /\d/.test(password) &&
                       /[!@#$%^&*(),.?":{}|<>]/.test(password) &&
                       password === confirmPassword;
        
        submitBtn.disabled = !isValid;
    }
    
    // 실시간 유효성 검사
    document.getElementById('username').addEventListener('input', updateSubmitButton);
    document.getElementById('email').addEventListener('input', updateSubmitButton);
    </script>
</body>
</html>