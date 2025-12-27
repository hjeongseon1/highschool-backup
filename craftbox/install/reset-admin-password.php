<?php
// reset-admin-password.php - 관리자 계정(admin) 비밀번호 초기화 도구

// DB 연결
$host = 'mysql57db.hosting.kr';
$dbname = 'hk0hwupjqi2phhjp_htmlmake';
$username_db = 'hk0hwupjqi2phhjp_hjeongseon';
$password_db = 'h4075923!!';

try {
    $pdo = new PDO("mysql:host=$host;dbname=$dbname;charset=utf8", $username_db, $password_db);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

    // 비밀번호 '12341234' 해싱
    $newPassword = password_hash('12341234', PASSWORD_DEFAULT);

    // admin 사용자 비밀번호 업데이트
    $stmt = $pdo->prepare("UPDATE users SET password_hash = ? WHERE username = 'admin'");
    $stmt->execute([$newPassword]);

    if ($stmt->rowCount() > 0) {
        echo "<h1>✅ 성공!</h1>";
        echo "<p>'admin' 계정의 비밀번호가 <strong>12341234</strong>로 초기화되었습니다.</p>";
        echo "<p><a href='index.php'>메인으로 돌아가서 로그인하기</a></p>";
    } else {
        echo "<h1>⚠️ 확인 필요</h1>";
        echo "<p>'admin' 사용자를 찾았지만 비밀번호가 이미 12341234이거나 업데이트되지 않았습니다.</p>";
        // 혹시 admin 계정이 없는 경우를 대비해 확인
        $check = $pdo->query("SELECT count(*) FROM users WHERE username = 'admin'")->fetchColumn();
        if ($check == 0) {
            echo "<p>❌ 'admin'이라는 아이디를 가진 사용자가 없습니다. DB를 확인해주세요.</p>";
        } else {
            echo "<p>비밀번호가 이미 <code>12341234</code> 일 수 있습니다. <a href='index.php'>로그인 시도</a> 해보세요.</p>";
        }
    }

} catch (PDOException $e) {
    die("오류 발생: " . $e->getMessage());
}
?>