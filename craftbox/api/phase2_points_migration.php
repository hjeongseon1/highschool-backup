<?php
// api/phase2_points_migration.php
require_once '../includes/config.php';

try {
    $pdo = new PDO(
        "mysql:host={$db_config['host']};dbname={$db_config['dbname']};charset=utf8",
        $db_config['username'],
        $db_config['password']
    );
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

    echo "Starting Phase 2 (Points) Migration...\n";

    // 1. Add points column to users
    $checkPoints = $pdo->query("SHOW COLUMNS FROM users LIKE 'points'");
    if ($checkPoints->rowCount() == 0) {
        $pdo->exec("ALTER TABLE users ADD COLUMN points INT DEFAULT 0 COMMENT '현재 보유 포인트'");
        echo "[Success] Added 'points' column to users.\n";
    }

    // 2. Create point_logs table
    $pdo->exec("CREATE TABLE IF NOT EXISTS point_logs (
        log_id INT AUTO_INCREMENT PRIMARY KEY,
        user_id INT NOT NULL,
        amount INT NOT NULL,
        current_balance INT NOT NULL,
        type VARCHAR(50) NOT NULL,
        description VARCHAR(255),
        created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (user_id) REFERENCES users(user_id) ON DELETE CASCADE
    )");
    echo "[Success] Created/Checked 'point_logs' table.\n";

    // 3. Update board_posts table (if exists)
    // Check if board_posts exists first
    $tables = $pdo->query("SHOW TABLES LIKE 'board_posts'");
    if ($tables->rowCount() > 0) {
        $checkBounty = $pdo->query("SHOW COLUMNS FROM board_posts LIKE 'bounty_points'");
        if ($checkBounty->rowCount() == 0) {
            $pdo->exec("ALTER TABLE board_posts ADD COLUMN bounty_points INT DEFAULT 0 COMMENT '질문에 건 포인트'");
            $pdo->exec("ALTER TABLE board_posts ADD COLUMN is_solved TINYINT(1) DEFAULT 0 COMMENT '해결 여부'");
            echo "[Success] Updated 'board_posts' table.\n";
        }
    } else {
        echo "[Info] 'board_posts' table not found. Skipping board updates.\n";
    }

    echo "Phase 2 Migration Complete.";

} catch (PDOException $e) {
    echo "Error: " . $e->getMessage();
}
?>