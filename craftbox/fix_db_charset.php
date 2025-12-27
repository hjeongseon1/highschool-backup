<?php
// fix_db_charset.php - DB 문자셋을 utf8mb4로 강제 변환
// 이 파일은 "Illegal mix of collations" 오류를 해결하기 위해 한 번만 실행하면 됩니다.

require_once 'includes/config.php';

$host = $db_config['host'];
$dbname = $db_config['dbname'];
$username = $db_config['username'];
$password = $db_config['password'];

try {
    $pdo = new PDO("mysql:host=$host;dbname=$dbname;charset=utf8mb4", $username, $password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

    $tables = [
        'students',
        'gasespecial_settings',
        'gasespecial_tokens',
        'gasespecial_questions',
        'gasespecial_responses',
        'gasespecial_generated'
    ];

    echo "<h3>데이터베이스 문자셋 변환 시작...</h3><ul>";

    foreach ($tables as $table) {
        $sql = "ALTER TABLE $table CONVERT TO CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci";
        $pdo->exec($sql);
        echo "<li>✅ <strong>$table</strong> 테이블 변환 완료 (utf8mb4)</li>";
    }

    echo "</ul><h3>모든 작업이 완료되었습니다. 이제 오류가 해결되었을 것입니다.</h3>";

} catch (PDOException $e) {
    echo "<h3>❌ 오류 발생: " . $e->getMessage() . "</h3>";
    echo "<p>DB 설정을 확인해주세요.</p>";
}
?>