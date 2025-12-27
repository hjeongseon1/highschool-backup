<?php
// register.php - 회원가입 페이지
$rel_path = '../';
require_once '../includes/header.php';

// DB 연결 설정
$host = 'mysql57db.hosting.kr';
$dbname = 'hk0hwupjqi2phhjp_htmlmake';
$username_db = 'hk0hwupjqi2phhjp_hjeongseon';
$password_db = 'h4075923!!';

$message = '';
$messageType = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $username_input = trim($_POST['username']);
    $email = trim($_POST['email']);
    $password_input = $_POST['password'];
    $confirm_password = $_POST['confirm_password'];

    $errors = [];

    // 유효성 검사
    if (empty($username_input) || empty($email) || empty($password_input)) {
        $errors[] = '모든 필드를 입력해주세요.';
    }
    if ($password_input !== $confirm_password) {
        $errors[] = '비밀번호가 일치하지 않습니다.';
    }

    if (empty($errors)) {
        try {
            // 중복 확인
            $stmt = $pdo->prepare("SELECT COUNT(*) FROM users WHERE email = ? OR username = ?");
            $stmt->execute([$email, $username_input]);
            if ($stmt->fetchColumn() > 0) {
                $message = "이미 존재하는 이메일 또는 사용자명입니다.";
                $messageType = "error";
            } else {
                // 회원가입 처리 (기본 등급: 준회원 'associate')
                $password_hash = password_hash($password_input, PASSWORD_DEFAULT);
                $stmt = $pdo->prepare("INSERT INTO users (username, email, password_hash, role, created_at, points) VALUES (?, ?, ?, 'associate', NOW(), 1000)");
                // 참고: INSERT에서 points 1000을 바로 주거나, 아래 changePoints 함수로 로그를 남기며 줄 수 있습니다.
                // 로그를 남기기 위해 insert 로직은 0으로 하고 changePoints를 쓰는 게 정석입니다.
                // 하지만 심플하게 가려면 INSERT default 0 -> 이후 changePoints.

                // 1. 유저 생성 (포인트 0 시작)
                $stmt = $pdo->prepare("INSERT INTO users (username, email, password_hash, role, created_at) VALUES (?, ?, ?, 'associate', NOW())");
                $stmt->execute([$username_input, $email, $password_hash]);
                $new_user_id = $pdo->lastInsertId();

                // 2. 가입 축하 포인트 지급 (로그 남기기)
                if (file_exists('../includes/functions.php')) {
                    require_once '../includes/functions.php';
                    changePoints($new_user_id, 1000, 'signup_bonus', '신규 가입 축하 지원금');
                    $msg_point = "\\n🎁 가입 축하금 1,000P가 지급되었습니다!";
                } else {
                    // 함수 파일이 없을 경우 대비 (DB에서 직접 Update라도?)
                    $msg_point = "";
                }

                echo "<script>alert('회원가입이 완료되었습니다!{$msg_point}\\n관리자 승인 후 다운로드가 가능합니다.'); location.href='../index.php';</script>";
                exit;
            }
        } catch (PDOException $e) {
            $message = "데이터베이스 오류: " . $e->getMessage();
            $messageType = "error";
        }
    } else {
        $message = implode("<br>", $errors);
        $messageType = "error";
    }
}
?>

<div class="auth-container" style="max-width: 450px;">
    <div class="auth-header">
        <h1>Create Account</h1>
        <p>새로운 계정을 만들어보세요.</p>
    </div>

    <?php if ($message): ?>
        <div class="alert <?php echo ($messageType == 'success') ? 'alert-success' : 'alert-error'; ?>">
            <?php echo $message; ?>
        </div>
    <?php endif; ?>

    <form method="POST" id="registerForm">
        <div class="form-group">
            <label for="username">사용자명</label>
            <input type="text" id="username" name="username" required placeholder="사용자명 입력">
        </div>

        <div class="form-group">
            <label for="email">이메일</label>
            <input type="email" id="email" name="email" required placeholder="example@email.com">
        </div>

        <div class="form-group">
            <label for="password">비밀번호</label>
            <input type="password" id="password" name="password" required placeholder="6자 이상 입력"
                onkeyup="checkPassword()">

            <div class="password-requirements" id="passwordRequirements" style="display:none;">
                <div class="requirement" id="length"><span class="icon">●</span> 6자 이상</div>
                <div class="requirement" id="number"><span class="icon">●</span> 숫자 포함</div>
                <div class="requirement" id="special"><span class="icon">●</span> 특수문자 포함</div>
            </div>
        </div>

        <div class="form-group">
            <label for="confirm_password">비밀번호 확인</label>
            <input type="password" id="confirm_password" name="confirm_password" required placeholder="비밀번호 재입력"
                onkeyup="checkPasswordMatch()">
            <div id="passwordMatch" style="font-size: 0.8rem; margin-top: 4px;"></div>
        </div>

        <div class="form-actions">
            <button type="submit" class="btn btn-primary" id="submitBtn" disabled>회원가입</button>
        </div>
    </form>

    <div class="auth-footer">
        <p>이미 계정이 있으신가요? <a href="login.php">로그인</a></p>
        <p style="margin-top: 10px;"><a href="../index.php">← 메인으로 돌아가기</a></p>
    </div>
</div>

<script>
    // 기존 스크립트 로직 (유효성 검사 등)
    function checkPassword() {
        const password = document.getElementById('password').value;
        const requirements = document.getElementById('passwordRequirements');
        requirements.style.display = password.length > 0 ? 'block' : 'none';

        // 간단한 클래스 토글 (스타일 변경을 위해)
        const updateReq = (id, valid) => {
            const el = document.getElementById(id);
            if (valid) { el.classList.add('valid'); el.querySelector('.icon').innerText = '✓'; }
            else { el.classList.remove('valid'); el.querySelector('.icon').innerText = '●'; }
        };

        updateReq('length', password.length >= 6);
        updateReq('number', /\d/.test(password));
        updateReq('special', /[!@#$%^&*(),.?":{}|<>]/.test(password));

        checkPasswordMatch();
    }

    function checkPasswordMatch() {
        const p1 = document.getElementById('password').value;
        const p2 = document.getElementById('confirm_password').value;
        const matchDiv = document.getElementById('passwordMatch');

        if (p2.length > 0) {
            matchDiv.innerHTML = (p1 === p2) ?
                '<span style="color:var(--accent-color)">✓ 일치합니다</span>' :
                '<span style="color:#d32f2f">X 일치하지 않습니다</span>';
        } else {
            matchDiv.innerHTML = '';
        }
        updateSubmitButton();
    }

    function updateSubmitButton() {
        // 실제 구현에서는 모든 조건을 체크해야 합니다.
        const btn = document.getElementById('submitBtn');
        const p1 = document.getElementById('password').value;
        const p2 = document.getElementById('confirm_password').value;
        btn.disabled = !(p1 && p2 && p1 === p2 && p1.length >= 6);
    }
</script>
</body>

</html>