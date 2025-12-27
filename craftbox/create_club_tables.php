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
    CREATE TABLE IF NOT EXISTS clubspecial_questions (
        id INT AUTO_INCREMENT PRIMARY KEY,
        teacher_id INT NOT NULL,
        club_name VARCHAR(100) NOT NULL,
        question_text TEXT NOT NULL,
        order_num INT DEFAULT 0,
        is_active TINYINT(1) DEFAULT 1,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        INDEX (teacher_id)
    );
    CREATE TABLE IF NOT EXISTS clubspecial_responses (
        id INT AUTO_INCREMENT PRIMARY KEY,
        student_id INT,
        token_id INT,
        club_name VARCHAR(100),
        responses JSON,
        temp_student_number VARCHAR(20),
        temp_student_name VARCHAR(50),
        temp_student_class VARCHAR(20),
        is_claimed TINYINT(1) DEFAULT 0,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        INDEX (student_id),
        INDEX (club_name)
    );
    CREATE TABLE IF NOT EXISTS clubspecial_generated (
        id INT AUTO_INCREMENT PRIMARY KEY,
        response_id INT,
        generated_text TEXT,
        final_text TEXT,
        is_edited TINYINT(1) DEFAULT 0,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        INDEX (response_id)
    );
    ";
    $pdo->exec($sql);
    echo "Club Special Tables created successfully.";
} catch (PDOException $e) {
    echo "Creation failed: " . $e->getMessage();
}
?>