<?php
// 데이터베이스 설정 및 초기화 파일
// Database Setup and Initialization

// DB 연결 설정
$host = 'mysql57db.hosting.kr';
$dbname = 'hk0hwupjqi2phhjp_htmlmake';
$username = 'hk0hwupjqi2phhjp_hjeongseon';
$password = 'h4075923!!';

try {
    // PDO 연결
    $pdo = new PDO("mysql:host=$host;dbname=$dbname;charset=utf8mb4", $username, $password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    
    echo "<!DOCTYPE html>
    <html lang='ko'>
    <head>
        <meta charset='UTF-8'>
        <meta name='viewport' content='width=device-width, initial-scale=1.0'>
        <title>데이터베이스 설정</title>
        <style>
            body {
                font-family: 'Arial', sans-serif;
                background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
                margin: 0;
                padding: 20px;
                min-height: 100vh;
            }
            .container {
                max-width: 800px;
                margin: 0 auto;
                background: white;
                border-radius: 10px;
                box-shadow: 0 10px 30px rgba(0,0,0,0.3);
                overflow: hidden;
            }
            .header {
                background: linear-gradient(135deg, #4facfe 0%, #00f2fe 100%);
                color: white;
                padding: 20px;
                text-align: center;
            }
            .content {
                padding: 30px;
            }
            .success {
                background: #d4edda;
                border: 1px solid #c3e6cb;
                color: #155724;
                padding: 15px;
                border-radius: 5px;
                margin: 10px 0;
            }
            .error {
                background: #f8d7da;
                border: 1px solid #f5c6cb;
                color: #721c24;
                padding: 15px;
                border-radius: 5px;
                margin: 10px 0;
            }
            .info {
                background: #d1ecf1;
                border: 1px solid #bee5eb;
                color: #0c5460;
                padding: 15px;
                border-radius: 5px;
                margin: 10px 0;
            }
            .btn {
                background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
                color: white;
                padding: 12px 25px;
                border: none;
                border-radius: 5px;
                cursor: pointer;
                text-decoration: none;
                display: inline-block;
                margin: 10px 5px;
                font-size: 16px;
                transition: transform 0.3s;
            }
            .btn:hover {
                transform: translateY(-2px);
            }
            pre {
                background: #f8f9fa;
                padding: 15px;
                border-radius: 5px;
                overflow-x: auto;
                font-size: 14px;
            }
        </style>
    </head>
    <body>
        <div class='container'>
            <div class='header'>
                <h1>🛠️ 데이터베이스 설정</h1>
                <p>회원가입 시스템을 위한 데이터베이스 초기화</p>
            </div>
            <div class='content'>";
    
    echo "<div class='success'>✅ <strong>데이터베이스 연결 성공!</strong></div>";
    
    // 1. users 테이블 생성/확인
    $createUsersTable = "
        CREATE TABLE IF NOT EXISTS users (
            id INT AUTO_INCREMENT PRIMARY KEY,
            username VARCHAR(50) NOT NULL UNIQUE,
            email VARCHAR(100) NOT NULL UNIQUE,
            password VARCHAR(255) NOT NULL,
            full_name VARCHAR(100),
            phone VARCHAR(20),
            profile_image VARCHAR(255),
            email_verified BOOLEAN DEFAULT FALSE,
            is_active BOOLEAN DEFAULT TRUE,
            last_login DATETIME,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            INDEX idx_username (username),
            INDEX idx_email (email),
            INDEX idx_created_at (created_at)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
    ";
    
    $pdo->exec($createUsersTable);
    echo "<div class='success'>✅ <strong>users 테이블</strong> 생성/확인 완료</div>";
    
    // 2. user_sessions 테이블 (세션 관리)
    $createSessionsTable = "
        CREATE TABLE IF NOT EXISTS user_sessions (
            id INT AUTO_INCREMENT PRIMARY KEY,
            user_id INT NOT NULL,
            session_token VARCHAR(255) NOT NULL UNIQUE,
            ip_address VARCHAR(45),
            user_agent TEXT,
            expires_at DATETIME NOT NULL,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
            INDEX idx_session_token (session_token),
            INDEX idx_user_id (user_id),
            INDEX idx_expires_at (expires_at)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
    ";
    
    $pdo->exec($createSessionsTable);
    echo "<div class='success'>✅ <strong>user_sessions 테이블</strong> 생성/확인 완료</div>";
    
    // 3. password_resets 테이블 (비밀번호 재설정)
    $createPasswordResetsTable = "
        CREATE TABLE IF NOT EXISTS password_resets (
            id INT AUTO_INCREMENT PRIMARY KEY,
            email VARCHAR(100) NOT NULL,
            token VARCHAR(255) NOT NULL UNIQUE,
            expires_at DATETIME NOT NULL,
            used BOOLEAN DEFAULT FALSE,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            INDEX idx_email (email),
            INDEX idx_token (token),
            INDEX idx_expires_at (expires_at)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
    ";
    
    $pdo->exec($createPasswordResetsTable);
    echo "<div class='success'>✅ <strong>password_resets 테이블</strong> 생성/확인 완료</div>";
    
    // 4. user_profiles 테이블 (확장 프로필 정보)
    $createUserProfilesTable = "
        CREATE TABLE IF NOT EXISTS user_profiles (
            id INT AUTO_INCREMENT PRIMARY KEY,
            user_id INT NOT NULL UNIQUE,
            bio TEXT,
            website VARCHAR(255),
            location VARCHAR(100),
            birth_date DATE,
            gender ENUM('male', 'female', 'other', 'prefer_not_to_say'),
            timezone VARCHAR(50) DEFAULT 'Asia/Seoul',
            language VARCHAR(10) DEFAULT 'ko',
            notification_email BOOLEAN DEFAULT TRUE,
            notification_sms BOOLEAN DEFAULT FALSE,
            privacy_profile ENUM('public', 'friends', 'private') DEFAULT 'public',
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
    ";
    
    $pdo->exec($createUserProfilesTable);
    echo "<div class='success'>✅ <strong>user_profiles 테이블</strong> 생성/확인 완료</div>";
    
    // 5. 테스트 관리자 계정 생성 (선택사항)
    $checkAdmin = $pdo->prepare("SELECT COUNT(*) FROM users WHERE username = 'admin'");
    $checkAdmin->execute();
    $adminExists = $checkAdmin->fetchColumn();
    
    if (!$adminExists) {
        $adminPassword = password_hash('admin123!@#', PASSWORD_DEFAULT);
        $createAdmin = $pdo->prepare("
            INSERT INTO users (username, email, password, full_name, is_active) 
            VALUES ('admin', 'admin@example.com', ?, '관리자', 1)
        ");
        $createAdmin->execute([$adminPassword]);
        
        // 관리자 프로필도 생성
        $adminId = $pdo->lastInsertId();
        $createAdminProfile = $pdo->prepare("
            INSERT INTO user_profiles (user_id, bio, privacy_profile) 
            VALUES (?, '시스템 관리자입니다.', 'private')
        ");
        $createAdminProfile->execute([$adminId]);
        
        echo "<div class='info'>ℹ️ <strong>테스트 관리자 계정</strong> 생성됨<br>
              📧 사용자명: <code>admin</code><br>
              🔑 비밀번호: <code>admin123!@#</code></div>";
    } else {
        echo "<div class='info'>ℹ️ 관리자 계정이 이미 존재합니다.</div>";
    }
    
    // 6. 데이터베이스 상태 확인
    echo "<h3>📊 데이터베이스 현황</h3>";
    
    $tables = ['users', 'user_sessions', 'password_resets', 'user_profiles'];
    foreach ($tables as $table) {
        $stmt = $pdo->prepare("SELECT COUNT(*) FROM $table");
        $stmt->execute();
        $count = $stmt->fetchColumn();
        echo "<div class='info'>📋 <strong>$table</strong>: {$count}개 레코드</div>";
    }
    
    // 7. 테이블 구조 정보
    echo "<h3>🏗️ 생성된 테이블 구조</h3>";
    echo "<pre>";
    echo "📊 users - 기본 사용자 정보\n";
    echo "🔐 user_sessions - 로그인 세션 관리\n";
    echo "🔄 password_resets - 비밀번호 재설정\n";
    echo "👤 user_profiles - 확장 프로필 정보\n\n";
    echo "💡 모든 테이블에 적절한 인덱스와 외래키 제약조건이 설정되었습니다.\n";
    echo "🛡️ 데이터 무결성과 보안을 위한 설정이 완료되었습니다.\n";
    echo "</pre>";
    
    echo "<div class='success'>
          <h3>🎉 데이터베이스 설정 완료!</h3>
          <p>회원가입 시스템을 사용할 준비가 끝났습니다.</p>
          </div>";
    
    echo "<div style='text-align: center; margin-top: 30px;'>
          <a href='index.php' class='btn'>🏠 메인 페이지로</a>
          <a href='register.php' class='btn'>✍️ 회원가입 테스트</a>
          <a href='db-test.php' class='btn'>🔍 DB 연결 테스트</a>
          </div>";

} catch (PDOException $e) {
    echo "<!DOCTYPE html>
    <html lang='ko'>
    <head>
        <meta charset='UTF-8'>
        <meta name='viewport' content='width=device-width, initial-scale=1.0'>
        <title>데이터베이스 오류</title>
        <style>
            body { font-family: Arial, sans-serif; background: #f8d7da; padding: 20px; }
            .error { background: white; padding: 30px; border-radius: 10px; max-width: 600px; margin: 0 auto; }
        </style>
    </head>
    <body>
        <div class='error'>
            <h1>❌ 데이터베이스 연결 오류</h1>
            <p><strong>오류 메시지:</strong> " . htmlspecialchars($e->getMessage()) . "</p>
            <p>데이터베이스 연결 설정을 확인해주세요.</p>
            <a href='db-test.php' style='background: #007bff; color: white; padding: 10px 20px; text-decoration: none; border-radius: 5px;'>DB 테스트 페이지로</a>
        </div>
    </body>
    </html>";
}
?>

            </div>
        </div>
    </body>
    </html>