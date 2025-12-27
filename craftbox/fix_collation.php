<?php
// fix_collation.php
require_once 'includes/config.php';
$host = $db_config['host'];
$dbname = $db_config['dbname'];
$username = $db_config['username'];
$password = $db_config['password'];
try {
    $pdo = new PDO("mysql:host=$host;dbname=$dbname;charset=utf8mb4", $username, $password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    echo "<h1>Database Collation Fix Tool</h1>";
    echo "<p>Converting tables to utf8mb4_unicode_ci to resolve 'Illegal mix of collations' error...</p>";
    echo "<ul>";
    // 1. Convert DB default
    $pdo->exec("ALTER DATABASE `$dbname` CHARACTER SET = utf8mb4 COLLATE = utf8mb4_unicode_ci");
    echo "<li>Database default charset set to utf8mb4.</li>";
    // 2. Convert Tables
    $tables = [
        'students',
        'clubspecial_questions',
        'clubspecial_responses',
        'clubspecial_generated',
        'gasespecial_tokens' // Also convert tokens table just in case
    ];
    foreach ($tables as $table) {
        try {
            // Check if table exists
            $pdo->query("SELECT 1 FROM $table LIMIT 1");
            // Convert Table Charset
            $sql = "ALTER TABLE `$table` CONVERT TO CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci";
            $pdo->exec($sql);
            echo "<li style='color:green'>Converted table: <strong>$table</strong></li>";
        } catch (PDOException $e) {
            echo "<li style='color:orange'>Skipped $table (or error): " . $e->getMessage() . "</li>";
        }
    }
    echo "</ul>";
    echo "<h3>Done! Please try the Club Reports page again.</h3>";
    echo "<a href='pages/club-reports.php'>Go back to Club Reports</a>";
} catch (PDOException $e) {
    echo "<h3>Error: " . $e->getMessage() . "</h3>";
}
?>