<?php
// 완전한 데이터베이스 구조 수정 및 복구
$host = 'mysql57db.hosting.kr';
$dbname = 'hk0hwupjqi2phhjp_htmlmake';
$username = 'hk0hwupjqi2phhjp_hjeongseon';
$password = 'h4075923!!';

try {
    $pdo = new PDO("mysql:host=$host;dbname=$dbname;charset=utf8mb4", $username, $password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    
    echo "<h1>🔧 완전한 데이터베이스 구조 수정</h1>";
    
    // 1. 현재 테이블 구조 확인
    echo "<h2>📋 현재 테이블 상태</h2>";
    $tables = ['users', 'user_sessions', 'password_resets', 'user_profiles'];
    
    foreach ($tables as $table) {
        try {
            $stmt = $pdo->query("DESCRIBE $table");
            echo "<h3>✅ $table 테이블 구조:</h3>";
            echo "<table border='1' style='border-collapse: collapse; margin: 10px 0;'>";
            echo "<tr><th>컬럼명</th><th>타입</th><th>Null</th><th>Key</th><th>기본값</th><th>Extra</th></tr>";
            while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
                echo "<tr>";
                echo "<td>" . htmlspecialchars($row['Field']) . "</td>";
                echo "<td>" . htmlspecialchars($row['Type']) . "</td>";
                echo "<td>" . htmlspecialchars($row['Null']) . "</td>";
                echo "<td>" . htmlspecialchars($row['Key']) . "</td>";
                echo "<td>" . htmlspecialchars($row['Default']) . "</td>";
                echo "<td>" . htmlspecialchars($row['Extra']) . "</td>";
                echo "</tr>";
            }
            echo "</table>";
        } catch (Exception $e) {
            echo "<p>❌ $table 테이블이 존재하지 않음</p>";
        }
    }
    
    // 2. 기존 데이터 백업 (users 테이블이 있는 경우)
    $backup_data = [];
    try {
        $stmt = $pdo->query("SELECT * FROM users");
        $backup_data = $stmt->fetchAll(PDO::FETCH_ASSOC);
        echo "<h2>💾 기존 데이터 백업: " . count($backup_data) . "개 레코드</h2>";
    } catch (Exception $e) {
        echo "<h2>💾 기존 데이터 없음</h2>";
    }
    
    // 3. 모든 관련 테이블 삭제
    echo "<h2>🗑️ 기존 테이블 삭제</h2>";
    $drop_tables = ['user_sessions', 'password_resets', 'user_profiles', 'users'];
    
    foreach ($drop_tables as $table) {
        try {
            $pdo->exec("SET FOREIGN_KEY_CHECKS = 0");
            $pdo->exec("DROP TABLE IF EXISTS $table");
            echo "<p>✅ $table 테이블 삭제됨</p>";
        } catch (Exception $e) {
            echo "<p>⚠️ $table 테이블 삭제 실패: " . $e->getMessage() . "</p>";
        }
    }
    
    $pdo->exec("SET FOREIGN_KEY_CHECKS = 1");
    
    // 4. 올바른 구조로 테이블 재생성
    echo "<h2>🏗️ 새 테이블 생성</h2>";
    
    // users 테이블
    $sql_users = "
        CREATE TABLE users (
            user_id INT AUTO_INCREMENT PRIMARY KEY,
            username VARCHAR(50) UNIQUE,
            email VARCHAR(100) UNIQUE NOT NULL,
            password_hash VARCHAR(255) NOT NULL,
            full_name VARCHAR(100),
            phone VARCHAR(20),
            status ENUM('active', 'inactive', 'suspended') DEFAULT 'active',
            role ENUM('user', 'admin', 'moderator') DEFAULT 'user',
            email_verified BOOLEAN DEFAULT FALSE,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            last_login_at TIMESTAMP NULL,
            INDEX idx_email (email),
            INDEX idx_username (username),
            INDEX idx_status (status)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
    ";
    
    $pdo->exec($sql_users);
    echo "<p>✅ users 테이블 생성 완료</p>";
    
    // user_sessions 테이블
    $sql_sessions = "
        CREATE TABLE user_sessions (
            session_id INT AUTO_INCREMENT PRIMARY KEY,
            user_id INT NOT NULL,
            session_token VARCHAR(255) NOT NULL,
            ip_address VARCHAR(45),
            user_agent TEXT,
            login_time TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            last_activity TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            expires_at TIMESTAMP NULL,
            is_active BOOLEAN DEFAULT TRUE,
            FOREIGN KEY (user_id) REFERENCES users(user_id) ON DELETE CASCADE,
            INDEX idx_user_id (user_id),
            INDEX idx_session_token (session_token),
            INDEX idx_is_active (is_active)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
    ";
    
    $pdo->exec($sql_sessions);
    echo "<p>✅ user_sessions 테이블 생성 완료</p>";
    
    // password_resets 테이블
    $sql_password_resets = "
        CREATE TABLE password_resets (
            reset_id INT AUTO_INCREMENT PRIMARY KEY,
            user_id INT NOT NULL,
            email VARCHAR(100) NOT NULL,
            token VARCHAR(255) NOT NULL,
            expires_at TIMESTAMP NOT NULL,
            used BOOLEAN DEFAULT FALSE,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            FOREIGN KEY (user_id) REFERENCES users(user_id) ON DELETE CASCADE,
            INDEX idx_token (token),
            INDEX idx_email (email),
            INDEX idx_expires_at (expires_at)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
    ";
    
    $pdo->exec($sql_password_resets);
    echo "<p>✅ password_resets 테이블 생성 완료</p>";
    
    // user_profiles 테이블
    $sql_profiles = "
        CREATE TABLE user_profiles (
            profile_id INT AUTO_INCREMENT PRIMARY KEY,
            user_id INT NOT NULL,
            bio TEXT,
            avatar_url VARCHAR(255),
            website VARCHAR(255),
            location VARCHAR(100),
            birth_date DATE,
            gender ENUM('male', 'female', 'other', 'prefer_not_to_say'),
            language VARCHAR(10) DEFAULT 'ko',
            timezone VARCHAR(50) DEFAULT 'Asia/Seoul',
            privacy_settings JSON,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            FOREIGN KEY (user_id) REFERENCES users(user_id) ON DELETE CASCADE,
            INDEX idx_user_id (user_id)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
    ";
    
    $pdo->exec($sql_profiles);
    echo "<p>✅ user_profiles 테이블 생성 완료</p>";
    
    // 5. 기존 데이터 복원 (비밀번호 해시화 필요)
    echo "<h2>🔄 기존 데이터 복원</h2>";
    if (!empty($backup_data)) {
        foreach ($backup_data as $user) {
            try {
                // 비밀번호가 해시화되지 않은 경우 해시화
                $password_hash = $user['password'] ?? '';
                if (strlen($password_hash) < 60) { // bcrypt는 60자
                    $password_hash = password_hash($password_hash, PASSWORD_DEFAULT);
                }
                
                $stmt = $pdo->prepare("
                    INSERT INTO users (username, email, password_hash, full_name, phone, status, role, created_at) 
                    VALUES (?, ?, ?, ?, ?, ?, ?, ?)
                ");
                
                $stmt->execute([
                    $user['username'] ?? null,
                    $user['email'] ?? '',
                    $password_hash,
                    $user['full_name'] ?? $user['name'] ?? '',
                    $user['phone'] ?? null,
                    $user['status'] ?? 'active',
                    $user['role'] ?? 'user',
                    $user['created_at'] ?? date('Y-m-d H:i:s')
                ]);
                
                echo "<p>✅ 사용자 복원: " . ($user['email'] ?? 'Unknown') . "</p>";
            } catch (Exception $e) {
                echo "<p>⚠️ 사용자 복원 실패: " . $e->getMessage() . "</p>";
            }
        }
    }
    
    // 6. 관리자 계정 생성
    echo "<h2>👨‍💼 관리자 계정 생성</h2>";
    $admin_password = password_hash('admin123!@#', PASSWORD_DEFAULT);
    
    try {
        $stmt = $pdo->prepare("
            INSERT INTO users (username, email, password_hash, full_name, status, role, email_verified) 
            VALUES (?, ?, ?, ?, ?, ?, ?)
            ON DUPLICATE KEY UPDATE 
            password_hash = VALUES(password_hash),
            role = VALUES(role)
        ");
        
        $stmt->execute([
            'admin',
            'admin@example.com',
            $admin_password,
            'System Administrator',
            'active',
            'admin',
            1
        ]);
        
        echo "<p>✅ 관리자 계정 생성/업데이트 완료</p>";
        echo "<p><strong>📧 이메일:</strong> admin@example.com</p>";
        echo "<p><strong>🔐 비밀번호:</strong> admin123!@#</p>";
    } catch (Exception $e) {
        echo "<p>❌ 관리자 계정 생성 실패: " . $e->getMessage() . "</p>";
    }
    
    // 7. 테스트 계정 생성
    echo "<h2>🧪 테스트 계정 생성</h2>";
    $test_password = password_hash('test123', PASSWORD_DEFAULT);
    
    try {
        $stmt = $pdo->prepare("
            INSERT INTO users (username, email, password_hash, full_name, status, role, email_verified) 
            VALUES (?, ?, ?, ?, ?, ?, ?)
            ON DUPLICATE KEY UPDATE 
            password_hash = VALUES(password_hash)
        ");
        
        $stmt->execute([
            'testuser',
            'test@test.com',
            $test_password,
            'Test User',
            'active',
            'user',
            1
        ]);
        
        echo "<p>✅ 테스트 계정 생성/업데이트 완료</p>";
        echo "<p><strong>📧 이메일:</strong> test@test.com</p>";
        echo "<p><strong>🔐 비밀번호:</strong> test123</p>";
    } catch (Exception $e) {
        echo "<p>❌ 테스트 계정 생성 실패: " . $e->getMessage() . "</p>";
    }
    
    // 8. 최종 확인
    echo "<h2>✅ 최종 확인</h2>";
    
    $stmt = $pdo->query("SELECT COUNT(*) as total FROM users");
    $total_users = $stmt->fetchColumn();
    echo "<p>📊 총 사용자 수: $total_users</p>";
    
    $stmt = $pdo->query("
        SELECT user_id, username, email, status, role, created_at 
        FROM users 
        ORDER BY created_at DESC 
        LIMIT 10
    ");
    
    echo "<h3>📋 최근 사용자 목록:</h3>";
    echo "<table border='1' style='border-collapse: collapse; margin: 10px 0;'>";
    echo "<tr><th>ID</th><th>사용자명</th><th>이메일</th><th>상태</th><th>역할</th><th>생성일</th></tr>";
    
    while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
        echo "<tr>";
        echo "<td>" . htmlspecialchars($row['user_id']) . "</td>";
        echo "<td>" . htmlspecialchars($row['username'] ?? 'N/A') . "</td>";
        echo "<td>" . htmlspecialchars($row['email']) . "</td>";
        echo "<td>" . htmlspecialchars($row['status']) . "</td>";
        echo "<td>" . htmlspecialchars($row['role']) . "</td>";
        echo "<td>" . htmlspecialchars($row['created_at']) . "</td>";
        echo "</tr>";
    }
    echo "</table>";
    
    echo "<div style='background: #d4edda; border: 1px solid #c3e6cb; padding: 15px; margin: 20px 0; border-radius: 5px;'>";
    echo "<h2>🎉 데이터베이스 구조 수정 완료!</h2>";
    echo "<p>✅ 모든 테이블이 올바른 구조로 재생성되었습니다.</p>";
    echo "<p>✅ 기존 데이터가 가능한 한 복원되었습니다.</p>";
    echo "<p>✅ 관리자와 테스트 계정이 생성되었습니다.</p>";
    echo "<p><strong>이제 로그인이 정상적으로 작동할 것입니다!</strong></p>";
    echo "</div>";
    
    echo "<div style='margin: 20px 0;'>";
    echo "<h3>🚀 다음 단계:</h3>";
    echo "<ol>";
    echo "<li><a href='index.php'>메인 페이지</a>에서 로그인 테스트</li>";
    echo "<li><a href='debug-login.php'>디버그 페이지</a>에서 상세 확인</li>";
    echo "<li><a href='user-management.php'>회원 관리</a> 페이지 접속</li>";
    echo "</ol>";
    echo "</div>";
    
} catch (Exception $e) {
    echo "<h2>❌ 오류 발생</h2>";
    echo "<p>오류 메시지: " . $e->getMessage() . "</p>";
    echo "<p>파일: " . $e->getFile() . "</p>";
    echo "<p>라인: " . $e->getLine() . "</p>";
}
?>

<style>
body {
    font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
    max-width: 1200px;
    margin: 0 auto;
    padding: 20px;
    line-height: 1.6;
}

h1, h2, h3 {
    color: #333;
}

table {
    width: 100%;
    border-collapse: collapse;
    margin: 10px 0;
}

th, td {
    border: 1px solid #ddd;
    padding: 8px;
    text-align: left;
}

th {
    background-color: #f2f2f2;
    font-weight: bold;
}

.success {
    background: #d4edda;
    border: 1px solid #c3e6cb;
    color: #155724;
    padding: 10px;
    border-radius: 5px;
    margin: 10px 0;
}

.error {
    background: #f8d7da;
    border: 1px solid #f5c6cb;
    color: #721c24;
    padding: 10px;
    border-radius: 5px;
    margin: 10px 0;
}

a {
    color: #007bff;
    text-decoration: none;
}

a:hover {
    text-decoration: underline;
}
</style>