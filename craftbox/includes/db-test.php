<?php
// DB 연결 테스트 파일
header('Content-Type: text/html; charset=utf-8');

// DB 설정
$host = 'mysql57db.hosting.kr';
$dbname = 'hk0hwupjqi2phhjp_htmlmake';
$username = 'hk0hwupjqi2phhjp_hjeongseon';
$password = 'h4075923!!';  // ⬅️ 실제 비밀번호로 수정하세요!

echo "<h2>데이터베이스 연결 테스트</h2>";
echo "<hr>";

try {
    // PDO를 사용한 MySQL 연결
    $dsn = "mysql:host=$host;dbname=$dbname;charset=utf8mb4";
    $options = [
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES   => false,
    ];
    
    echo "연결 시도 중...<br>";
    echo "호스트: $host<br>";
    echo "데이터베이스: $dbname<br>";
    echo "사용자: $username<br>";
    echo "<hr>";
    
    $pdo = new PDO($dsn, $username, $password, $options);
    
    echo "<div style='color: green; font-size: 18px; font-weight: bold;'>";
    echo "✅ 데이터베이스 연결 성공!<br>";
    echo "</div>";
    
    // MySQL 버전 확인
    $version = $pdo->query('SELECT VERSION()')->fetchColumn();
    echo "MySQL 버전: $version<br>";
    
    // 현재 시간 확인
    $currentTime = $pdo->query('SELECT NOW()')->fetchColumn();
    echo "DB 서버 시간: $currentTime<br>";
    
    // 데이터베이스 정보
    echo "연결된 데이터베이스: " . $pdo->query('SELECT DATABASE()')->fetchColumn() . "<br>";
    
    // 테이블 목록
    echo "<h3>테이블 목록:</h3>";
    $tables = $pdo->query("SHOW TABLES")->fetchAll(PDO::FETCH_COLUMN);
    if (count($tables) > 0) {
        echo "<ul>";
        foreach ($tables as $table) {
            // 각 테이블의 행 수 확인
            $count = $pdo->query("SELECT COUNT(*) FROM `$table`")->fetchColumn();
            echo "<li><strong>$table</strong> ($count 행)</li>";
        }
        echo "</ul>";
    } else {
        echo "테이블이 없습니다.<br>";
    }
    
} catch (PDOException $e) {
    echo "<div style='color: red; font-size: 18px; font-weight: bold;'>";
    echo "❌ 데이터베이스 연결 실패!<br><br>";
    echo "</div>";
    echo "<strong>오류 메시지:</strong> " . $e->getMessage() . "<br>";
    echo "<strong>오류 코드:</strong> " . $e->getCode() . "<br>";
    
    echo "<h3>가능한 원인:</h3>";
    echo "<ul>";
    echo "<li>잘못된 비밀번호</li>";
    echo "<li>데이터베이스 서버가 실행되지 않음</li>";
    echo "<li>방화벽 또는 포트 차단 (MySQL 기본 포트: 3306)</li>";
    echo "<li>호스팅 서버에서 외부 DB 접속 차단</li>";
    echo "</ul>";
}

// mysqli를 사용한 대체 연결 테스트
echo "<hr>";
echo "<h3>MySQLi 연결 테스트</h3>";

try {
    $mysqli = new mysqli($host, $username, $password, $dbname);
    
    if ($mysqli->connect_error) {
        throw new Exception("Connection failed: " . $mysqli->connect_error);
    }
    
    echo "<div style='color: green;'>";
    echo "✅ MySQLi 연결도 성공!<br>";
    echo "</div>";
    
    $mysqli->close();
    
} catch (Exception $e) {
    echo "<div style='color: red;'>";
    echo "❌ MySQLi 연결 실패: " . $e->getMessage() . "<br>";
    echo "</div>";
}

echo "<hr>";
echo "<p><strong>참고:</strong> 연결 성공 후에는 이 파일을 삭제하는 것이 좋습니다 (보안상).</p>";
?>