<?php
session_start();

// DB 연결 설정
$host = 'mysql57db.hosting.kr';
$dbname = 'hk0hwupjqi2phhjp_htmlmake';
$username_db = 'hk0hwupjqi2phhjp_hjeongseon';
$password_db = 'h4075923!!';

?>
<!DOCTYPE html>
<html lang="ko">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>로그인 디버깅</title>
    <style>
        body { font-family: Arial, sans-serif; max-width: 800px; margin: 0 auto; padding: 20px; }
        .test-section { margin: 20px 0; padding: 20px; border: 1px solid #ddd; border-radius: 8px; }
        .success { background-color: #d4edda; border-color: #c3e6cb; }
        .error { background-color: #f8d7da; border-color: #f5c6cb; }
        .info { background-color: #d1ecf1; border-color: #bee5eb; }
        pre { background: #f8f9fa; padding: 10px; border-radius: 4px; overflow-x: auto; }
        .btn { padding: 10px 20px; margin: 5px; border: none; border-radius: 4px; cursor: pointer; }
        .btn-primary { background: #007bff; color: white; }
        .btn-success { background: #28a745; color: white; }
        input, select { padding: 8px; margin: 5px; width: 200px; }
    </style>
</head>
<body>
    <h1>🔍 로그인 시스템 디버깅</h1>
    
    <?php
    try {
        $pdo = new PDO("mysql:host=$host;dbname=$dbname;charset=utf8", $username_db, $password_db);
        $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        echo '<div class="test-section success">✅ 데이터베이스 연결: 성공</div>';
    } catch(PDOException $e) {
        echo '<div class="test-section error">❌ DB 연결 실패: ' . $e->getMessage() . '</div>';
        exit;
    }
    ?>

    <!-- 1. 등록된 사용자 조회 -->
    <div class="test-section info">
        <h3>📋 등록된 사용자 목록</h3>
        <?php
        try {
            $stmt = $pdo->query("SELECT user_id, username, email, status, created_at FROM users ORDER BY created_at DESC LIMIT 10");
            $users = $stmt->fetchAll();
            
            if ($users) {
                echo '<table border="1" style="width: 100%; border-collapse: collapse;">';
                echo '<tr><th>ID</th><th>사용자명</th><th>이메일</th><th>상태</th><th>가입일</th></tr>';
                foreach ($users as $user) {
                    echo '<tr>';
                    echo '<td>' . $user['user_id'] . '</td>';
                    echo '<td>' . htmlspecialchars($user['username']) . '</td>';
                    echo '<td>' . htmlspecialchars($user['email']) . '</td>';
                    echo '<td>' . $user['status'] . '</td>';
                    echo '<td>' . $user['created_at'] . '</td>';
                    echo '</tr>';
                }
                echo '</table>';
            } else {
                echo '<p>등록된 사용자가 없습니다.</p>';
            }
        } catch (Exception $e) {
            echo '<p class="error">사용자 조회 오류: ' . $e->getMessage() . '</p>';
        }
        ?>
    </div>

    <!-- 2. 로그인 테스트 폼 -->
    <div class="test-section">
        <h3>🔐 로그인 테스트</h3>
        <form method="POST" action="">
            <div>
                <label>이메일/사용자명:</label><br>
                <input type="text" name="test_username" value="<?= $_POST['test_username'] ?? '' ?>" placeholder="이메일 또는 사용자명">
            </div>
            <div>
                <label>비밀번호:</label><br>
                <input type="password" name="test_password" value="<?= $_POST['test_password'] ?? '' ?>" placeholder="비밀번호">
            </div>
            <button type="submit" name="test_login" class="btn btn-primary">로그인 테스트</button>
        </form>

        <?php
        if (isset($_POST['test_login'])) {
            $test_username = trim($_POST['test_username'] ?? '');
            $test_password = $_POST['test_password'] ?? '';
            
            echo '<h4>🔍 로그인 테스트 결과:</h4>';
            echo '<pre>입력값 - 사용자명/이메일: ' . htmlspecialchars($test_username) . '</pre>';
            echo '<pre>입력값 - 비밀번호: ' . (empty($test_password) ? '(비어있음)' : '(입력됨)') . '</pre>';
            
            if (empty($test_username) || empty($test_password)) {
                echo '<div class="error">❌ 사용자명/이메일 또는 비밀번호가 비어있습니다.</div>';
            } else {
                try {
                    // 사용자 조회
                    $stmt = $pdo->prepare("
                        SELECT user_id, username, email, password_hash, status, created_at 
                        FROM users 
                        WHERE email = ? OR username = ?
                    ");
                    $stmt->execute([$test_username, $test_username]);
                    $user = $stmt->fetch();
                    
                    if (!$user) {
                        echo '<div class="error">❌ 사용자를 찾을 수 없습니다.</div>';
                    } else {
                        echo '<div class="success">✅ 사용자 찾음: ' . htmlspecialchars($user['username']) . ' (' . htmlspecialchars($user['email']) . ')</div>';
                        echo '<pre>상태: ' . $user['status'] . '</pre>';
                        
                        if ($user['status'] !== 'active') {
                            echo '<div class="error">❌ 계정이 비활성화 상태입니다.</div>';
                        } else {
                            // 비밀번호 확인
                            if (password_verify($test_password, $user['password_hash'])) {
                                echo '<div class="success">✅ 비밀번호 일치!</div>';
                                
                                // 세션 설정 테스트
                                $_SESSION['user_id'] = $user['user_id'];
                                $_SESSION['username'] = $user['username'];
                                $_SESSION['email'] = $user['email'];
                                $_SESSION['login_time'] = time();
                                
                                echo '<div class="success">✅ 세션 설정 완료!</div>';
                                echo '<pre>세션 정보: ' . print_r($_SESSION, true) . '</pre>';
                                
                            } else {
                                echo '<div class="error">❌ 비밀번호가 일치하지 않습니다.</div>';
                                echo '<pre>저장된 해시: ' . substr($user['password_hash'], 0, 30) . '...</pre>';
                                
                                // 테스트용 비밀번호 해시 생성
                                echo '<pre>입력된 비밀번호의 해시: ' . substr(password_hash($test_password, PASSWORD_DEFAULT), 0, 30) . '...</pre>';
                            }
                        }
                    }
                } catch (Exception $e) {
                    echo '<div class="error">❌ 쿼리 오류: ' . $e->getMessage() . '</div>';
                }
            }
        }
        ?>
    </div>

    <!-- 3. 간단한 테스트 계정 생성 -->
    <div class="test-section">
        <h3>👤 테스트 계정 생성</h3>
        <form method="POST" action="">
            <button type="submit" name="create_test" class="btn btn-success">테스트 계정 생성 (test@test.com / test123)</button>
        </form>

        <?php
        if (isset($_POST['create_test'])) {
            try {
                // 기존 테스트 계정 삭제
                $stmt = $pdo->prepare("DELETE FROM users WHERE email = 'test@test.com'");
                $stmt->execute();
                
                // 새 테스트 계정 생성
                $stmt = $pdo->prepare("
                    INSERT INTO users (username, email, password_hash, status, created_at, updated_at) 
                    VALUES (?, ?, ?, 'active', NOW(), NOW())
                ");
                $result = $stmt->execute([
                    'testuser',
                    'test@test.com',
                    password_hash('test123', PASSWORD_DEFAULT)
                ]);
                
                if ($result) {
                    echo '<div class="success">✅ 테스트 계정이 생성되었습니다!</div>';
                    echo '<pre>이메일: test@test.com</pre>';
                    echo '<pre>비밀번호: test123</pre>';
                } else {
                    echo '<div class="error">❌ 테스트 계정 생성에 실패했습니다.</div>';
                }
            } catch (Exception $e) {
                echo '<div class="error">❌ 오류: ' . $e->getMessage() . '</div>';
            }
        }
        ?>
    </div>

    <!-- 4. 현재 세션 정보 -->
    <div class="test-section info">
        <h3>📊 현재 세션 정보</h3>
        <?php if (!empty($_SESSION)): ?>
            <div class="success">✅ 로그인된 상태</div>
            <pre><?= print_r($_SESSION, true) ?></pre>
            <form method="POST" action="">
                <button type="submit" name="clear_session" class="btn" style="background: #dc3545; color: white;">세션 초기화</button>
            </form>
        <?php else: ?>
            <div class="error">❌ 로그인되지 않은 상태</div>
        <?php endif; ?>

        <?php
        if (isset($_POST['clear_session'])) {
            session_destroy();
            echo '<div class="success">✅ 세션이 초기화되었습니다.</div>';
            echo '<script>setTimeout(() => location.reload(), 1000);</script>';
        }
        ?>
    </div>

</body>
</html>