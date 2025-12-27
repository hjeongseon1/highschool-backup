<?php
require_once 'includes/config.php';

$host = $db_config['host'];
$dbname = $db_config['dbname'];
$username = $db_config['username'];
$password = $db_config['password'];

try {
    $pdo = new PDO("mysql:host=$host;dbname=$dbname;charset=utf8", $username, $password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

    $sql = "
    CREATE TABLE IF NOT EXISTS students (
        id INT AUTO_INCREMENT PRIMARY KEY,
        teacher_id INT NOT NULL,
        name VARCHAR(50) NOT NULL,
        student_number VARCHAR(20) NOT NULL,
        class VARCHAR(20) NOT NULL,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        INDEX (teacher_id)
    );

    CREATE TABLE IF NOT EXISTS gasespecial_settings (
        id INT AUTO_INCREMENT PRIMARY KEY,
        api_key VARCHAR(255),
        common_inputs TEXT,
        updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
    );

    CREATE TABLE IF NOT EXISTS gasespecial_tokens (
        id INT AUTO_INCREMENT PRIMARY KEY,
        token VARCHAR(64) NOT NULL UNIQUE,
        teacher_id INT NOT NULL,
        subject VARCHAR(50) NOT NULL,
        student_number VARCHAR(20),
        student_name VARCHAR(50),
        expires_at DATETIME,
        max_uses INT DEFAULT 1,
        uses_count INT DEFAULT 0,
        is_active TINYINT(1) DEFAULT 1,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    );

    CREATE TABLE IF NOT EXISTS gasespecial_questions (
        id INT AUTO_INCREMENT PRIMARY KEY,
        teacher_id INT NOT NULL,
        subject VARCHAR(50) NOT NULL,
        question_text TEXT NOT NULL,
        order_num INT DEFAULT 0,
        is_active TINYINT(1) DEFAULT 1,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    );

    CREATE TABLE IF NOT EXISTS gasespecial_responses (
        id INT AUTO_INCREMENT PRIMARY KEY,
        student_id INT,
        token_id INT,
        subject VARCHAR(50),
        responses JSON,
        temp_student_number VARCHAR(20),
        temp_student_name VARCHAR(50),
        temp_student_class VARCHAR(20),
        is_claimed TINYINT(1) DEFAULT 0,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
    );

    CREATE TABLE IF NOT EXISTS gasespecial_generated (
        id INT AUTO_INCREMENT PRIMARY KEY,
        response_id INT,
        generated_text TEXT,
        final_text TEXT,
        is_edited TINYINT(1) DEFAULT 0,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    );
    ";

    $pdo->exec($sql);
    echo "Tables created successfully.";

} catch (PDOException $e) {
    echo "Creation failed: " . $e->getMessage();
}
?>