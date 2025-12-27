<?php
// user-management.php - 회원 관리 (최고 관리자 전용)
$rel_path = '../';
require_once '../includes/header.php';
// 권한 확인: 관리자('admin') 접근 가능
if (!$isAdmin) {
    echo "<script>alert('관리자 권한이 필요합니다.'); location.href='../index.php';</script>";
    exit;
}
// --------------------------------------------------------
// 1. 일괄 작업 처리 (Role Update, Delete)
// --------------------------------------------------------
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'update_role') {
    $selected_ids = $_POST['selected_users'] ?? [];
    if (empty($selected_ids)) {
        echo "<script>alert('선택된 회원이 없습니다.'); history.back();</script>";
        exit;
    }
    $new_role = $_POST['new_role'] ?? 'user';
    $valid_roles = ['admin', 'staff', 'premium', 'user', 'associate'];
    if (in_array($new_role, $valid_roles)) {
        $placeholders = implode(',', array_fill(0, count($selected_ids), '?'));
        $sql = "UPDATE users SET role = ? WHERE user_id IN ($placeholders)";
        $params = array_merge([$new_role], $selected_ids);
        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        echo "<script>alert('일괄 변경이 완료되었습니다.'); location.href='user-management.php';</script>";
        exit;
    }
}
// 일괄 삭제
else if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'delete_selected') {
    $selected_ids = $_POST['selected_users'] ?? [];
    if (!empty($selected_ids)) {
        $placeholders = implode(',', array_fill(0, count($selected_ids), '?'));
        $sql = "DELETE FROM users WHERE user_id IN ($placeholders)";
        $stmt = $pdo->prepare($sql);
        $stmt->execute($selected_ids);
        echo "<script>alert('선택한 회원이 삭제되었습니다.'); location.href='user-management.php';</script>";
        exit;
    }
}
// --------------------------------------------------------
// 2. 단일 등급 변경 처리 (신규 기능 - 즉시 반영)
// --------------------------------------------------------
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'update_single_role') {
    $uid = $_POST['user_id'];
    $urole = $_POST['new_role'];
    $valid_roles = ['admin', 'staff', 'premium', 'user', 'associate'];
    if (in_array($urole, $valid_roles)) {
        $stmt = $pdo->prepare("UPDATE users SET role = ? WHERE user_id = ?");
        if ($stmt->execute([$urole, $uid])) {
            // 알림 없이 바로 새로고침
            echo "<script>location.href='user-management.php';</script>";
        } else {
            $error = $stmt->errorInfo();
            echo "<script>alert('오류 발생: {$error[2]}'); history.back();</script>";
        }
        exit;
    }
}
// 포인트 변경 처리 (관리자 수동 지급/차감)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'update_points') {
    $uid = $_POST['user_id'];
    $amount = (int) $_POST['point_amount'];
    // 0이면 무시
    if ($amount === 0) {
        echo "<script>history.back();</script>";
        exit;
    }
    // 함수 로드
    require_once '../includes/functions.php';
    // 관리자 수동 조작
    if (changePoints($uid, $amount, 'admin_adjust', '관리자 수동 조정')) {
        echo "<script>alert('포인트가 변경되었습니다.'); location.href='user-management.php';</script>";
    } else {
        echo "<script>alert('포인트 변경 실패 (잔액 부족 등)'); history.back();</script>";
    }
    exit;
}
// --------------------------------------------------------
// 3. 단일 삭제 / 비번 초기화
// --------------------------------------------------------
if (isset($_POST['delete_user'])) {
    $delete_id = $_POST['user_id'];
    $stmt = $pdo->prepare("DELETE FROM users WHERE user_id = ?");
    $stmt->execute([$delete_id]);
    echo "<script>alert('회원이 삭제되었습니다.'); location.href='user-management.php';</script>";
    exit;
}
if (isset($_POST['reset_password'])) {
    $reset_id = $_POST['user_id'];
    $new_password = password_hash('12341234', PASSWORD_DEFAULT);
    $stmt = $pdo->prepare("UPDATE users SET password_hash = ? WHERE user_id = ?");
    $stmt->execute([$new_password, $reset_id]);
    echo "<script>alert('비밀번호가 12341234로 초기화되었습니다.'); location.href='user-management.php';</script>";
    exit;
}
// 회원 목록 조회
$stmt = $pdo->query("SELECT * FROM users ORDER BY created_at DESC");
$users = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>
<div class="container" style="margin-top: 40px; max-width: 1200px;">
    <div class="auth-header" style="text-align: left; margin-bottom: 20px;">
        <h1>👥 회원 관리 (User Management)</h1>
        <p>회원들의 등급을 변경하거나 계정을 관리할 수 있습니다.</p>
    </div>
    <!-- 1. 일괄 작업 툴바 (상단 배치) -->
    <div
        style="background: white; padding: 20px; border-radius: 8px; box-shadow: 0 2px 10px rgba(0,0,0,0.05); margin-bottom: 20px;">
        <form method="POST" id="bulkForm"
            style="display: flex; align-items: center; justify-content: space-between; flex-wrap: wrap; gap: 10px;">
            <div style="display: flex; align-items: center; gap: 10px;">
                <h3 style="margin: 0; font-size: 1.1rem; color: #2c3e50;">일괄 작업</h3>
                <span style="color: #ccc;">|</span>
                <select name="new_role" class="form-control" style="width: auto; padding: 8px;">
                    <option value="associate">⚪ 준회원 (보기만 가능)</option>
                    <option value="user">🔵 일반회원 (다운로드 가능)</option>
                    <option value="premium">🟡 우수회원 (업로드 가능)</option>
                    <option value="staff">🟣 부관리자 (관리 보조)</option>
                    <option value="admin">🔴 관리자 (전체 권한)</option>
                </select>
                <button type="submit" name="action" value="update_role" class="btn btn-primary btn-sm">선택 회원 등급
                    변경</button>
            </div>
            <!-- 선택 삭제 버튼 -->
            <button type="button" onclick="confirmDeleteSelected()" class="btn btn-danger btn-sm">선택 회원 삭제</button>
            <input type="hidden" name="action" id="bulkAction" value="update_role">
            <!-- 테이블과의 연결을 위해 폼 태그는 여기서 끝내지 않고 아래 테이블을 감싸거나, 
                 form="bulkForm" 속성을 사용하여 테이블 내의 체크박스와 연결합니다. -->
        </form>
    </div>
    <!-- 2. 회원 목록 테이블 -->
    <div style="background: white; border-radius: 8px; box-shadow: 0 2px 10px rgba(0,0,0,0.05); overflow-x: auto;">
        <table class="table" style="width: 100%; border-collapse: collapse;">
            <thead>
                <tr style="background: #f8f9fa; border-bottom: 2px solid #ecf0f1;">
                    <th style="padding: 15px; width: 50px; text-align: center;">
                        <input type="checkbox" onclick="toggleAll(this)" style="transform: scale(1.2);">
                    </th>
                    <th style="padding: 15px; text-align: left;">ID / Email</th>
                    <th style="padding: 15px; text-align: left;">이름</th>
                    <th style="padding: 15px; text-align: center;">등급 관리 (개별)</th>
                    <th style="padding: 15px; text-align: center;">포인트</th>
                    <th style="padding: 15px; text-align: center;">가입일</th>
                    <th style="padding: 15px; text-align: center;">계정 관리</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($users as $user): ?>
                    <tr style="border-bottom: 1px solid #eee; transition: background 0.2s;">
                        <td style="padding: 15px; text-align: center;">
                            <!-- 체크박스를 상단 bulkForm에 연결 -->
                            <input type="checkbox" name="selected_users[]" value="<?php echo $user['user_id']; ?>"
                                form="bulkForm" style="transform: scale(1.2);">
                        </td>
                        <td style="padding: 15px; color: #555;">
                            <?php echo htmlspecialchars($user['email']); ?>
                        </td>
                        <td style="padding: 15px;">
                            <strong><?php echo htmlspecialchars($user['username']); ?></strong>
                        </td>
                        <td style="padding: 15px; text-align: center;">
                            <form method="POST" style="display: flex; justify-content: center; align-items: center;">
                                <input type="hidden" name="action" value="update_single_role">
                                <input type="hidden" name="user_id" value="<?php echo $user['user_id']; ?>">
                                <?php
                                $uRole = strtolower(trim($user['role'] ?? ''));
                                if (empty($uRole))
                                    $uRole = 'associate'; // Default to associate if empty
                                ?>
                                <select name="new_role" onchange="this.form.submit()" style="padding: 6px; border: 1px solid #ddd; border-radius: 4px; font-size: 0.9rem;
                                           background-color: <?php
                                           $bg = '#fff';
                                           if ($uRole == 'admin')
                                               $bg = '#ffebee';
                                           elseif ($uRole == 'staff')
                                               $bg = '#f3e5f5';
                                           elseif ($uRole == 'premium')
                                               $bg = '#fff8e1';
                                           elseif ($uRole == 'user')
                                               $bg = '#e3f2fd';
                                           else
                                               $bg = '#fff'; // associate or others
                                           echo $bg;
                                           ?>;">
                                    <option value="admin" <?php echo ($uRole == 'admin') ? 'selected' : ''; ?>>🔴 관리자</option>
                                    <option value="staff" <?php echo ($uRole == 'staff') ? 'selected' : ''; ?>>🟣 부관리자
                                    </option>
                                    <option value="premium" <?php echo ($uRole == 'premium') ? 'selected' : ''; ?>>🟡 우수회원
                                    </option>
                                    <option value="user" <?php echo ($uRole == 'user') ? 'selected' : ''; ?>>🔵 일반회원</option>
                                    <option value="associate" <?php echo ($uRole == 'associate') ? 'selected' : ''; ?>>⚪ 준회원
                                    </option>
                                </select>
                            </form>
                        </td>
                        <td style="padding: 15px; text-align: center;">
                            <div style="font-weight:bold; color:#f39c12; margin-bottom:5px;">
                                <?php echo number_format($user['points'] ?? 0); ?> P
                            </div>
                            <button onclick="adjustPoints(<?php echo $user['user_id']; ?>)" class="btn btn-outline btn-sm"
                                style="font-size:0.7rem; padding:2px 6px;">± 관리</button>
                        </td>
                        <td style="padding: 15px; text-align: center; color: #95a5a6; font-size: 0.9rem;">
                            <?php echo substr($user['created_at'] ?? '', 0, 10); ?>
                        </td>
                        <td style="padding: 15px; text-align: center;">
                            <div style="display: flex; gap: 5px; justify-content: center;">
                                <form method="POST" onsubmit="return confirm('정말 삭제하시겠습니까?');">
                                    <input type="hidden" name="user_id" value="<?php echo $user['user_id']; ?>">
                                    <input type="hidden" name="delete_user" value="1">
                                    <button type="submit" class="btn btn-danger btn-sm"
                                        style="font-size: 0.8rem; padding: 5px 10px;">삭제</button>
                                </form>
                                <form method="POST" onsubmit="return confirm('비밀번호를 초기화하시겠습니까?');">
                                    <input type="hidden" name="user_id" value="<?php echo $user['user_id']; ?>">
                                    <input type="hidden" name="reset_password" value="1">
                                    <button type="submit" class="btn btn-outline btn-sm"
                                        style="font-size: 0.8rem; padding: 5px 10px;">PW초기화</button>
                                </form>
                            </div>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    <!-- 안내 메시지 -->
    <div
        style="margin-top: 20px; padding: 15px; background: #fff3cd; border: 1px solid #ffeeba; color: #856404; border-radius: 4px;">
        <strong>💡 참고:</strong> 등급을 변경하면 해당 회원이 다음 로그인할 때부터 적용됩니다. (현재 로그인 중이라면 로그아웃 후 다시 로그인해야 합니다.)
    </div>
</div>
<script>
    function toggleAll(source) {
        checkboxes = document.getElementsByName('selected_users[]');
        for (var i = 0, n = checkboxes.length; i < n; i++) {
            checkboxes[i].checked = source.checked;
        }
    }
    function confirmDeleteSelected() {
        var checked = document.querySelectorAll('input[name="selected_users[]"]:checked').length;
        if (checked === 0) {
            alert('삭제할 회원을 선택해주세요.');
            return;
        }
        if (confirm(checked + '명의 회원을 정말 삭제하시겠습니까?\n이 작업은 되돌릴 수 없습니다.')) {
            var form = document.getElementById('bulkForm');
            var actionInput = document.getElementById('bulkAction');
            actionInput.value = 'delete_selected';
            form.submit();
        }
    }
    function adjustPoints(userId) {
        const amount = prompt("추가하거나 차감할 포인트를 입력하세요.\n(예: 500 또는 -500)");
        if (amount && !isNaN(amount)) {
            const form = document.createElement('form');
            form.method = 'POST';
            form.innerHTML = `
                <input type="hidden" name="action" value="update_points">
                <input type="hidden" name="user_id" value="${userId}">
                <input type="hidden" name="point_amount" value="${amount}">
            `;
            document.body.appendChild(form);
            form.submit();
        }
    }
</script>
</body>
</html>