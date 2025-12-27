<?php
// api/phase1_migration.php
require_once '../includes/config.php';

try {
    $pdo = new PDO(
        "mysql:host={$db_config['host']};dbname={$db_config['dbname']};charset=utf8",
        $db_config['username'],
        $db_config['password']
    );
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

    echo "Starting Phase 1 Migration...\n";

    // 1. Add personal_api_key
    $checkKey = $pdo->query("SHOW COLUMNS FROM users LIKE 'personal_api_key'");
    if ($checkKey->rowCount() == 0) {
        $pdo->exec("ALTER TABLE users ADD COLUMN personal_api_key VARCHAR(255) NULL AFTER role");
        echo "[Success] Added 'personal_api_key' column.\n";
    } else {
        echo "[Info] 'personal_api_key' already exists.\n";
    }

    // 2. Add last_session_id
    $checkSession = $pdo->query("SHOW COLUMNS FROM users LIKE 'last_session_id'");
    if ($checkSession->rowCount() == 0) {
        $pdo->exec("ALTER TABLE users ADD COLUMN last_session_id VARCHAR(255) NULL AFTER personal_api_key");
        echo "[Success] Added 'last_session_id' column.\n";
    } else {
        echo "[Info] 'last_session_id' already exists.\n";
    }

    echo "Phase 1 Migration Complete.";

} catch (PDOException $e) {
    echo "Error: " . $e->getMessage();
}
?>