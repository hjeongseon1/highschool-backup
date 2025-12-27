<?php
// pages/profile.php - 내 정보 수정 페이지
$rel_path = '../';
require_once '../includes/header.php';
// 비로그인 사용자 접근 차단
if (!$isLoggedIn) {
    echo "<script>alert('로그인이 필요한 페이지입니다.'); location.href='../index.php';</script>";
    exit;
}
$message = '';
$messageType = '';
// 현재 사용자 정보 가져오기 (세션에 정보가 있지만 DB 최신 정보 조회를 위해)
try {
    $stmt = $pdo->prepare("SELECT user_id, username, email, role, created_at, points, personal_api_key FROM users WHERE user_id = ?");
    $stmt->execute([$_SESSION['user_id']]);
    $currentUser = $stmt->fetch(PDO::FETCH_ASSOC);
    if (!$currentUser) {
        // 세션은 있는데 DB에 없는 경우 (삭제된 계정 등)
        session_destroy();
        echo "<script>alert('존재하지 않는 회원입니다.'); location.href='../index.php';</script>";
        exit;
    }
} catch (PDOException $e) {
    $message = "데이터베이스 오류: " . $e->getMessage();
    $messageType = "error";
}
// 비밀번호 변경 처리
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    if ($_POST['action'] === 'change_password') {
        $current_password = $_POST['current_password'];
        $new_password = $_POST['new_password'];
        $confirm_password = $_POST['confirm_password'];
        if (empty($current_password) || empty($new_password) || empty($confirm_password)) {
            $message = "모든 필드를 입력해주세요.";
            $messageType = "error";
        } elseif ($new_password !== $confirm_password) {
            $message = "새 비밀번호가 일치하지 않습니다.";
            $messageType = "error";
        } elseif (strlen($new_password) < 6) {
            $message = "새 비밀번호는 6자 이상이어야 합니다.";
            $messageType = "error";
        } else {
            try {
                // 현재 비밀번호 확인을 위해 해시 가져오기
                $stmt = $pdo->prepare("SELECT password_hash FROM users WHERE user_id = ?");
                $stmt->execute([$_SESSION['user_id']]);
                $hash = $stmt->fetchColumn();
                if (password_verify($current_password, $hash)) {
                    // 비밀번호 업데이트
                    $new_hash = password_hash($new_password, PASSWORD_DEFAULT);
                    $stmt = $pdo->prepare("UPDATE users SET password_hash = ? WHERE user_id = ?");
                    $stmt->execute([$new_hash, $_SESSION['user_id']]);
                    $message = "비밀번호가 성공적으로 변경되었습니다.";
                    $messageType = "success";
                } else {
                    $message = "현재 비밀번호가 일치하지 않습니다.";
                    $messageType = "error";
                }
            } catch (PDOException $e) {
                $message = "오류가 발생했습니다: " . $e->getMessage();
                $messageType = "error";
            }
        }
    }
    // API 키 업데이트
    elseif ($_POST['action'] === 'update_api_key') {
        $new_key = trim($_POST['personal_api_key']);
        try {
            $stmt = $pdo->prepare("UPDATE users SET personal_api_key = ? WHERE user_id = ?");
            $stmt->execute([$new_key, $_SESSION['user_id']]);
            $message = "개인 API 키가 저장되었습니다.";
            $messageType = "success";
            // 리로드해서 값 반영
            echo "<script>alert('저장되었습니다.'); location.href='profile.php';</script>";
            exit;
        } catch (PDOException $e) {
            $message = "오류가 발생했습니다: " . $e->getMessage();
            $messageType = "error";
        }
    }
}
?>
<div class="container" style="max-width: 800px; margin-top: 40px;">
    <div class="auth-header"
        style="text-align: left; margin-bottom: 30px; border-bottom: 1px solid #eee; padding-bottom: 20px;">
        <h1>👤 내 정보 (My Profile)</h1>
        <p>개인 정보를 확인하고 비밀번호를 변경할 수 있습니다.</p>
    </div>
    <?php if ($message): ?>
        <div class="alert <?php echo ($messageType == 'success') ? 'alert-success' : 'alert-error'; ?>" style="margin-bottom: 25px; padding: 15px; border-radius: 8px; 
                    background-color: <?php echo ($messageType == 'success') ? '#d4edda' : '#f8d7da'; ?>; 
                    color: <?php echo ($messageType == 'success') ? '#155724' : '#721c24'; ?>;
                    border: 1px solid <?php echo ($messageType == 'success') ? '#c3e6cb' : '#f5c6cb'; ?>;">
            <?php echo htmlspecialchars($message); ?>
        </div>
    <?php endif; ?>
    <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 30px;">
        <!-- 왼쪽: 기본 정보 -->
        <div style="background: white; padding: 30px; border-radius: 12px; box-shadow: 0 4px 15px rgba(0,0,0,0.05);">
            <h3
                style="margin-top: 0; margin-bottom: 20px; color: #2c3e50; border-bottom: 2px solid #f0f0f0; padding-bottom: 10px;">
                기본 정보</h3>
            <div class="info-group" style="margin-bottom: 20px;">
                <label style="display: block; color: #7f8c8d; font-size: 0.9rem; margin-bottom: 5px;">사용자명</label>
                <div style="font-size: 1.1rem; font-weight: 500; color: #2c3e50;">
                    <?php echo htmlspecialchars($currentUser['username']); ?>
                </div>
            </div>
            <div class="info-group" style="margin-bottom: 20px;">
                <label style="display: block; color: #7f8c8d; font-size: 0.9rem; margin-bottom: 5px;">이메일</label>
                <div style="font-size: 1.1rem; font-weight: 500; color: #2c3e50;">
                    <?php echo htmlspecialchars($currentUser['email']); ?>
                </div>
            </div>
            <div class="info-group" style="margin-bottom: 20px;">
                <label style="display: block; color: #7f8c8d; font-size: 0.9rem; margin-bottom: 5px;">회원 등급</label>
                <div style="font-size: 1rem; font-weight: 500;">
                    <?php
                    $roleMap = [
                        'associate' => '⚪ 준회원',
                        'user' => '🔵 일반회원',
                        'premium' => '🟡 우수회원',
                        'staff' => '🟣 부관리자',
                        'admin' => '🔴 관리자'
                    ];
                    $role = trim($currentUser['role'] ?? '');
                    if (empty($role)) {
                        echo '<span style="color: #999;">등급 정보 없음</span>';
                    } else {
                        echo $roleMap[$role] ?? $role;
                    }
                    ?>
                </div>
            </div>
            <div class="info-group">
                <label style="display: block; color: #7f8c8d; font-size: 0.9rem; margin-bottom: 5px;">가입일</label>
                <div style="font-size: 1rem; color: #2c3e50;"><?php echo $currentUser['created_at']; ?></div>
            </div>
            <hr style="border: 0; border-top: 1px solid #eee; margin: 20px 0;">
            <!-- 포인트 정보 -->
            <div class="info-group" style="margin-bottom: 20px;">
                <label style="display: block; color: #7f8c8d; font-size: 0.9rem; margin-bottom: 5px;">내 포인트</label>
                <div style="display: flex; align-items: center; justify-content: space-between;">
                    <div style="font-size: 1.2rem; font-weight: 700; color: #f39c12;">
                        💰 <?php echo number_format($currentUser['points'] ?? 0); ?> P
                    </div>
                    <a href="charge-points.php" class="btn btn-outline"
                        style="font-size: 0.8rem; padding: 5px 10px;">충전하기</a>
                </div>
            </div>
            <!-- API Key 설정 -->
            <!-- API Key 설정 (Premium Only) -->
            <?php
            $allowed_roles = ['premium', 'staff', 'admin'];
            $uRole = strtolower(trim($currentUser['role'] ?? 'associate'));
            if (in_array($uRole, $allowed_roles)):
                ?>
                <form method="POST" style="margin-top: 20px;">
                    <input type="hidden" name="action" value="update_api_key">
                    <label style="display: block; color: #7f8c8d; font-size: 0.9rem; margin-bottom: 5px;">
                        Google Gemini API Key
                        <span style="font-size:0.8rem; color:#27ae60; font-weight:bold;">(Premium 회원 전용)</span>
                    </label>
                    <div style="display: flex; gap: 5px;">
                        <input type="password" name="personal_api_key"
                            value="<?php echo htmlspecialchars($currentUser['personal_api_key'] ?? ''); ?>"
                            placeholder="AIza..." style="flex:1; padding: 8px; border: 1px solid #ddd; border-radius: 4px;">
                        <button type="submit" class="btn btn-primary"
                            style="padding: 8px 12px; font-size: 0.9rem;">저장</button>
                    </div>
                    <div style="font-size: 0.75rem; color: #888; margin-top: 5px;">
                        * 개인 키를 등록하면 포인트를 소모하지 않고 무제한 이용할 수 있습니다.
                    </div>
                </form>
            <?php else: ?>
                <div
                    style="margin-top: 20px; padding: 15px; background: #f8f9fa; border: 1px solid #eee; border-radius: 8px;">
                    <label style="display: block; color: #95a5a6; font-size: 0.9rem; margin-bottom: 5px;">
                        Google Gemini API Key
                    </label>
                    <p style="font-size: 0.9rem; color: #7f8c8d; margin-bottom: 10px;">
                        개인 키 등록은 <strong>우수회원(Premium)</strong> 이상만 가능합니다.<br>
                        현재 등급에서는 <strong>포인트(건당 50P)</strong>를 사용하여 AI를 이용할 수 있습니다.
                    </p>
                    <a href="membership.php" class="btn btn-sm btn-outline-warning"
                        style="display:block; text-align:center;">
                        🚀 우수회원으로 업그레이드하기
                    </a>
                </div>
            <?php endif; ?>
        </div>
        <!-- 오른쪽: 비밀번호 변경 -->
        <div style="background: white; padding: 30px; border-radius: 12px; box-shadow: 0 4px 15px rgba(0,0,0,0.05);">
            <h3
                style="margin-top: 0; margin-bottom: 20px; color: #2c3e50; border-bottom: 2px solid #f0f0f0; padding-bottom: 10px;">
                비밀번호 변경</h3>
            <form method="POST">
                <input type="hidden" name="action" value="change_password">
                <div class="form-group" style="margin-bottom: 20px;">
                    <label for="current_password"
                        style="display: block; margin-bottom: 8px; color: #2c3e50; font-weight: 500;">현재 비밀번호</label>
                    <input type="password" id="current_password" name="current_password" required
                        style="width: 100%; padding: 12px; border: 1px solid #ddd; border-radius: 8px; font-size: 1rem;">
                </div>
                <div class="form-group" style="margin-bottom: 20px;">
                    <label for="new_password"
                        style="display: block; margin-bottom: 8px; color: #2c3e50; font-weight: 500;">새 비밀번호</label>
                    <input type="password" id="new_password" name="new_password" required placeholder="6자 이상 입력"
                        style="width: 100%; padding: 12px; border: 1px solid #ddd; border-radius: 8px; font-size: 1rem;">
                </div>
                <div class="form-group" style="margin-bottom: 25px;">
                    <label for="confirm_password"
                        style="display: block; margin-bottom: 8px; color: #2c3e50; font-weight: 500;">새 비밀번호 확인</label>
                    <input type="password" id="confirm_password" name="confirm_password" required
                        style="width: 100%; padding: 12px; border: 1px solid #ddd; border-radius: 8px; font-size: 1rem;">
                </div>
                <button type="submit" class="btn btn-primary" style="width: 100%; padding: 12px; font-size: 1rem;">비밀번호
                    변경</button>
            </form>
        </div>
    </div>
</div>
<style>
    @media (max-width: 768px) {
        .container>div[style*="grid"] {
            grid-template-columns: 1fr !important;
        }
    }
</style>
</body>
</html>