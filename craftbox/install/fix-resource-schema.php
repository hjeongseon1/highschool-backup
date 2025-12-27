<?php
// fix-resource-schema.php - 리소스 테이블에 작성자(user_id) 컬럼 추가
require_once 'header.php';

// 관리자만 실행 가능
if (!$isAdmin) {
    die("관리자만 실행할 수 있습니다.");
}

try {
    echo "<h1>DB 스키마 업데이트 중...</h1>";

    // 1. user_id 컬럼 확인 및 추가
    $stmt = $pdo->query("SHOW COLUMNS FROM resources LIKE 'user_id'");
    $exists = $stmt->fetch();

    if (!$exists) {
        // user_id 컬럼 추가 (users 테이블의 user_id와 연결될 외래키 후보)
        // INT 타입, NULL 허용 (기존 데이터 호환성 위해)
        $sql = "ALTER TABLE resources ADD COLUMN user_id INT NULL AFTER id";
        $pdo->exec($sql);
        echo "<p>✅ 'user_id' 컬럼이 성공적으로 추가되었습니다.</p>";

        // 인덱스 추가 (검색 속도 향상)
        $pdo->exec("ALTER TABLE resources ADD INDEX idx_user_id (user_id)");
        echo "<p>✅ 'user_id' 인덱스 추가 완료.</p>";

    } else {
        echo "<p>ℹ️ 'user_id' 컬럼이 이미 존재합니다. 패스.</p>";
    }

    // 2. 기존 데이터 보정 (관리자(1번) 소유로 할당? 또는 그대로 둠?)
    // 여기서는 일단 NULL로 두되, 나중에 '작자 미상'으로 처리하거나 관리자가 소유권을 가져갈 수 있음.

    echo "<h2>작업이 완료되었습니다.</h2>";
    echo "<p><a href='index.php'>메인으로 돌아가기</a></p>";

} catch (PDOException $e) {
    echo "<h1>오류 발생</h1>";
    echo "<p>" . $e->getMessage() . "</p>";
}
?>