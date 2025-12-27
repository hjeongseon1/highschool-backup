<?php
// fix_db_now.php - DB 수동 업데이트 (브라우저 실행용)
require_once 'includes/config.php';
echo "<h1>DB 수동 업데이트 도구</h1>";
try {
    $pdo = new PDO(
        "mysql:host={$db_config['host']};dbname={$db_config['dbname']};charset=utf8",
        $db_config['username'],
        $db_config['password']
    );
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    // 1. users 테이블 컬럼 추가
    echo "<h3>1. Users 테이블 업데이트</h3>";
    // personal_api_key
    try {
        $pdo->query("SELECT personal_api_key FROM users LIMIT 1");
        echo "✅ personal_api_key: 이미 존재함<br>";
    } catch (Exception $e) {
        $pdo->exec("ALTER TABLE users ADD COLUMN personal_api_key VARCHAR(255) NULL AFTER role");
        echo "✨ personal_api_key 컬럼 추가 완료!<br>";
    }
    // last_session_id
    try {
        $pdo->query("SELECT last_session_id FROM users LIMIT 1");
        echo "✅ last_session_id: 이미 존재함<br>";
    } catch (Exception $e) {
        $pdo->exec("ALTER TABLE users ADD COLUMN last_session_id VARCHAR(255) NULL AFTER personal_api_key");
        echo "✨ last_session_id 컬럼 추가 완료!<br>";
    }
    // points
    try {
        $pdo->query("SELECT points FROM users LIMIT 1");
        echo "✅ points: 이미 존재함<br>";
    } catch (Exception $e) {
        $pdo->exec("ALTER TABLE users ADD COLUMN points INT DEFAULT 0 COMMENT '현재 보유 포인트'");
        echo "✨ points 컬럼 추가 완료!<br>";
    }
    // 2. point_logs 테이블 생성
    echo "<h3>2. Point Logs 테이블 생성</h3>";
    $pdo->exec("CREATE TABLE IF NOT EXISTS point_logs (
        log_id INT AUTO_INCREMENT PRIMARY KEY,
        user_id INT NOT NULL,
        amount INT NOT NULL,
        current_balance INT NOT NULL,
        type VARCHAR(50) NOT NULL,
        description VARCHAR(255),
        created_at DATETIME DEFAULT CURRENT_TIMESTAMP
        -- FOREIGN KEY 생략 (호환성 위함)
    )");
    echo "✅ Point Logs 테이블 준비 완료<br>";
    // 3. User points 초기화 (NULL -> 0)
    $pdo->exec("UPDATE users SET points = 0 WHERE points IS NULL");
    echo "<h2 style='color:green'>모든 DB 업데이트가 완료되었습니다!</h2>";
    echo "<p>이제 <a href='index.php'>메인으로 돌아가기</a>를 눌러보세요.</p>";
} catch (PDOException $e) {
    echo "<h2 style='color:red'>오류 발생: " . $e->getMessage() . "</h2>";
}
?>