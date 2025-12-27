<?php
// 데이터베이스 구조 수정 및 복구 파일
$host = 'mysql57db.hosting.kr';
$dbname = 'hk0hwupjqi2phhjp_htmlmake';
$username = 'hk0hwupjqi2phhjp_hjeongseon';
$password = 'h4075923!!';

try {
    $pdo = new PDO("mysql:host=$host;dbname=$dbname;charset=utf8mb4", $username, $password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    
    echo "<h2>🔧 데이터베이스 구조 수정</h2>";
    
    // 현재 테이블 상태 확인
    echo "<h3>📊 현재 테이블 상태:</h3>";
    $tables = $pdo->query("SHOW TABLES")->fetchAll(PDO::FETCH_COLUMN);
    foreach ($tables as $table) {
        echo "<p>✅ 테이블: $table</p>";
    }
    
    // users 테이블이 없으면 생성
    $createUsersTable = "
    CREATE TABLE IF NOT EXISTS users (
        id INT PRIMARY KEY AUTO_INCREMENT,
        username VARCHAR(50) UNIQUE,
        email VARCHAR(100) UNIQUE NOT NULL,
        password VARCHAR(255) NOT NULL,
        full_name VARCHAR(100),
        phone VARCHAR(20),
        status ENUM('active', 'inactive', 'suspended') DEFAULT 'active',
        is_admin BOOLEAN DEFAULT FALSE,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        INDEX idx_email (email),
        INDEX idx_username (username),
        INDEX idx_status (status)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci";
    
    $pdo->exec($createUsersTable);
    echo "<p>✅ users 테이블 확인/생성 완료</p>";
    
    // user_sessions 테이블 삭제 후 재생성 (구조 문제 해결)
    $pdo->exec("DROP TABLE IF EXISTS user_sessions");
    echo "<p>🗑️ 기존 user_sessions 테이블 삭제</p>";
    
    $createSessionsTable = "
    CREATE TABLE user_sessions (
        id INT PRIMARY KEY AUTO_INCREMENT,
        user_id INT NOT NULL,
        session_token VARCHAR(255) UNIQUE NOT NULL,
        ip_address VARCHAR(45),
        user_agent TEXT,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        expires_at TIMESTAMP NULL,
        is_active BOOLEAN DEFAULT TRUE,
        INDEX idx_user_id (user_id),
        INDEX idx_session_token (session_token),
        INDEX idx_expires_at (expires_at),
        FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci";
    
    $pdo->exec($createSessionsTable);
    echo "<p>✅ user_sessions 테이블 재생성 완료</p>";
    
    // password_resets 테이블 생성
    $createPasswordResetsTable = "
    CREATE TABLE IF NOT EXISTS password_resets (
        id INT PRIMARY KEY AUTO_INCREMENT,
        user_id INT NOT NULL,
        token VARCHAR(255) UNIQUE NOT NULL,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        expires_at TIMESTAMP NOT NULL,
        used_at TIMESTAMP NULL,
        INDEX idx_token (token),
        INDEX idx_user_id (user_id),
        INDEX idx_expires_at (expires_at),
        FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci";
    
    $pdo->exec($createPasswordResetsTable);
    echo "<p>✅ password_resets 테이블 확인/생성 완료</p>";
    
    // user_profiles 테이블 생성
    $createProfilesTable = "
    CREATE TABLE IF NOT EXISTS user_profiles (
        id INT PRIMARY KEY AUTO_INCREMENT,
        user_id INT UNIQUE NOT NULL,
        avatar VARCHAR(255),
        bio TEXT,
        website VARCHAR(255),
        location VARCHAR(100),
        birth_date DATE,
        gender ENUM('male', 'female', 'other'),
        preferences JSON,
        last_login TIMESTAMP NULL,
        login_count INT DEFAULT 0,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        INDEX idx_user_id (user_id),
        FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci";
    
    $pdo->exec($createProfilesTable);
    echo "<p>✅ user_profiles 테이블 확인/생성 완료</p>";
    
    // 관리자 계정 확인 및 생성
    $checkAdmin = $pdo->prepare("SELECT COUNT(*) FROM users WHERE email = ? OR username = ?");
    $checkAdmin->execute(['admin@example.com', 'admin']);
    
    if ($checkAdmin->fetchColumn() == 0) {
        $adminPassword = password_hash('admin123!@#', PASSWORD_DEFAULT);
        $insertAdmin = $pdo->prepare("
            INSERT INTO users (username, email, password, full_name, is_admin, status) 
            VALUES (?, ?, ?, ?, ?, ?)
        ");
        $insertAdmin->execute([
            'admin', 
            'admin@example.com', 
            $adminPassword, 
            '시스템 관리자', 
            true, 
            'active'
        ]);
        
        // 관리자 프로필 생성
        $adminUserId = $pdo->lastInsertId();
        $insertAdminProfile = $pdo->prepare("
            INSERT INTO user_profiles (user_id, bio, login_count) 
            VALUES (?, ?, ?)
        ");
        $insertAdminProfile->execute([
            $adminUserId, 
            '시스템 관리자 계정입니다.', 
            0
        ]);
        
        echo "<p>🔑 관리자 계정 생성 완료 - admin@example.com / admin123!@#</p>";
    } else {
        echo "<p>ℹ️ 관리자 계정이 이미 존재합니다.</p>";
    }
    
    // 데이터베이스 상태 최종 확인
    echo "<h3>📈 최종 테이블 상태:</h3>";
    $finalTables = [
        'users' => 'SELECT COUNT(*) FROM users',
        'user_sessions' => 'SELECT COUNT(*) FROM user_sessions',
        'password_resets' => 'SELECT COUNT(*) FROM password_resets',
        'user_profiles' => 'SELECT COUNT(*) FROM user_profiles'
    ];
    
    foreach ($finalTables as $tableName => $query) {
        try {
            $count = $pdo->query($query)->fetchColumn();
            echo "<p>📊 $tableName: $count 개 레코드</p>";
        } catch (PDOException $e) {
            echo "<p>❌ $tableName: 오류 - " . $e->getMessage() . "</p>";
        }
    }
    
    echo "<hr>";
    echo "<h2>🎉 데이터베이스 수정 완료!</h2>";
    echo "<p>이제 로그인 시스템이 정상적으로 작동할 것입니다.</p>";
    echo "<p><a href='index.php'>메인 페이지로 돌아가기</a></p>";
    
} catch (PDOException $e) {
    echo "<h2>❌ 오류 발생</h2>";
    echo "<p>오류 내용: " . $e->getMessage() . "</p>";
    echo "<p>파일: " . $e->getFile() . "</p>";
    echo "<p>라인: " . $e->getLine() . "</p>";
}
?>

<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <title>데이터베이스 수정</title>
    <style>
        body { font-family: Arial, sans-serif; max-width: 800px; margin: 50px auto; padding: 20px; }
        h2 { color: #333; border-bottom: 2px solid #007bff; padding-bottom: 10px; }
        h3 { color: #666; margin-top: 30px; }
        p { margin: 10px 0; padding: 8px; background-color: #f8f9fa; border-left: 4px solid #007bff; }
        .error { border-left-color: #dc3545; background-color: #f8d7da; }
        .success { border-left-color: #28a745; background-color: #d4edda; }
        a { color: #007bff; text-decoration: none; font-weight: bold; }
        a:hover { text-decoration: underline; }
        hr { margin: 30px 0; border: none; border-top: 2px solid #dee2e6; }
    </style>
</head>
<body>
</body>
</html>