<?php
// api/add_role_column.php - 마이그레이션 스크립트
require_once '../includes/config.php';
try {
    $pdo = new PDO(
        "mysql:host={$db_config['host']};dbname={$db_config['dbname']};charset=utf8",
        $db_config['username'],
        $db_config['password']
    );
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    // 컬럼 존재 여부 확인
    $stmt = $pdo->query("SHOW COLUMNS FROM resources LIKE 'role'");
    if ($stmt->fetch()) {
        echo "Column 'role' already exists in 'resources' table.";
    } else {
        // 컬럼 추가
        $pdo->exec("ALTER TABLE resources ADD COLUMN role VARCHAR(20) DEFAULT 'associate' AFTER description");
        echo "Successfully added 'role' column to 'resources' table.";
    }
} catch (PDOException $e) {
    echo "Error: " . $e->getMessage();
}
?>