<?php
// login.php - 로그인 페이지
// 공통 헤더 (세션 시작 포함)
$rel_path = '../';
require_once '../includes/header.php';

// 이미 로그인된 경우 메인 페이지로 리디렉션
if (isset($_SESSION['user_id'])) {
    echo "<script>location.href='../index.php';</script>";
    exit;
}

// 로그인 처리
$loginResult = null;
$errorMessage = null;

if (function_exists('handleLogin')) {
    $loginResult = handleLogin();
    if ($loginResult === false) {
        $errorMessage = '비밀번호가 틀렸습니다.';
    }
}
?>

<div class="auth-container">
    <div class="auth-header">
        <h1>Welcome Back</h1>
        <p>크래프트박스 아카이브에 오신 것을 환영합니다.</p>
    </div>

    <?php if ($errorMessage): ?>
        <div class="alert alert-error">
            <?php echo htmlspecialchars($errorMessage); ?>
        </div>
    <?php endif; ?>

    <form method="POST" class="login-form">
        <div class="form-group">
            <label for="password">관리자 비밀번호</label>
            <input type="password" id="password" name="password" placeholder="비밀번호를 입력하세요" required autofocus>
        </div>

        <div class="form-actions">
            <button type="submit" class="btn btn-primary">로그인</button>
        </div>
    </form>

    <div class="auth-footer">
        <p>계정이 없으신가요? <a href="register.php">회원가입</a></p>
        <p style="margin-top: 10px;"><a href="../index.php">← 메인으로 돌아가기</a></p>
    </div>
</div>

</body>

</html>