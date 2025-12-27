<?php
require_once 'includes/config.php';
$host = $db_config['host'];
$dbname = $db_config['dbname'];
$username = $db_config['username'];
$password = $db_config['password'];
try {
    // Match exactly with create_custom_tables.php regarding charset
    $pdo = new PDO("mysql:host=$host;dbname=$dbname;charset=utf8", $username, $password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    // Drop tables to reset
    $pdo->exec("DROP TABLE IF EXISTS behavior_generated");
    $pdo->exec("DROP TABLE IF EXISTS behavior_responses");
    $pdo->exec("DROP TABLE IF EXISTS behavior_questions");
    $pdo->exec("DROP TABLE IF EXISTS behavior_tokens");
    $sql = "
    -- 1. Tokens specifically for Behavioral Helper (Class-based)
    CREATE TABLE behavior_tokens (
        id INT AUTO_INCREMENT PRIMARY KEY,
        token VARCHAR(64) NOT NULL UNIQUE,
        teacher_id INT NOT NULL,
        class_name VARCHAR(50) NOT NULL COMMENT 'e.g. 3-1, Music Class',
        expires_at DATETIME,
        uses_count INT DEFAULT 0,
        is_active TINYINT(1) DEFAULT 1,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    ) DEFAULT CHARSET=utf8;
    -- 2. Questions for Behavioral Helper
    CREATE TABLE behavior_questions (
        id INT AUTO_INCREMENT PRIMARY KEY,
        teacher_id INT NOT NULL,
        class_name VARCHAR(50) NOT NULL,
        question_text TEXT NOT NULL,
        order_num INT DEFAULT 0,
        is_active TINYINT(1) DEFAULT 1,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    ) DEFAULT CHARSET=utf8;
    -- 3. Student Responses
    CREATE TABLE behavior_responses (
        id INT AUTO_INCREMENT PRIMARY KEY,
        student_id INT, 
        token_id INT,
        class_name VARCHAR(50),
        responses JSON,
        temp_student_number VARCHAR(20),
        temp_student_name VARCHAR(50),
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        INDEX (student_id),
        INDEX (class_name)
    ) DEFAULT CHARSET=utf8;
    -- 4. AI Generated Reports
    CREATE TABLE behavior_generated (
        id INT AUTO_INCREMENT PRIMARY KEY,
        response_id INT,
        generated_text TEXT,
        final_text TEXT,
        is_edited TINYINT(1) DEFAULT 0,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        unique key (response_id)
    ) DEFAULT CHARSET=utf8;
    ";
    $pdo->exec($sql);
    echo "<h1>성공 (UTF-8)</h1>";
    echo "<p>테이블이 기존 시스템과 동일한 환경(UTF-8)으로 재설정되었습니다.</p>";
    echo "<p><a href='pages/behavior-reports.php'>돌아가기</a></p>";
} catch (PDOException $e) {
    echo "<h1>오류 발생</h1>";
    echo "Table creation failed: " . $e->getMessage();
}
?>