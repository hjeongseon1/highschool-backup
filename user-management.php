<?php
// 관리자 회원 관리 페이지
session_start();
header('Content-Type: text/html; charset=utf-8');

// DB 연결 설정
$host = 'mysql57db.hosting.kr';
$dbname = 'hk0hwupjqi2phhjp_htmlmake';
$username = 'hk0hwupjqi2phhjp_hjeongseon';
$password = 'h4075923!!';

try {
    $pdo = new PDO("mysql:host=$host;dbname=$dbname;charset=utf8mb4", $username, $password, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => false,
    ]);
} catch (PDOException $e) {
    die("❌ DB 연결 실패: " . $e->getMessage());
}

// 관리자 권한 확인 (임시로 세션 체크)
// if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
//     header('Location: user-login.php');
//     exit;
// }

// POST 요청 처리
$message = '';
if ($_POST) {
    $action = $_POST['action'] ?? '';
    $user_id = $_POST['user_id'] ?? 0;
    
    switch ($action) {
        case 'update_status':
            $status = $_POST['status'] ?? 'active';
            $stmt = $pdo->prepare("UPDATE users SET status = ?, updated_at = NOW() WHERE id = ?");
            if ($stmt->execute([$status, $user_id])) {
                $message = "✅ 사용자 상태가 업데이트되었습니다.";
            } else {
                $message = "❌ 상태 업데이트 실패";
            }
            break;
            
        case 'reset_password':
            $new_password = $_POST['new_password'] ?? '';
            if (strlen($new_password) >= 6) {
                $hashed_password = password_hash($new_password, PASSWORD_DEFAULT);
                $stmt = $pdo->prepare("UPDATE users SET password = ?, updated_at = NOW() WHERE id = ?");
                if ($stmt->execute([$hashed_password, $user_id])) {
                    $message = "✅ 비밀번호가 변경되었습니다.";
                } else {
                    $message = "❌ 비밀번호 변경 실패";
                }
            } else {
                $message = "❌ 비밀번호는 6자 이상이어야 합니다.";
            }
            break;
            
        case 'delete_user':
            // 안전한 삭제 (관련 세션도 함께 삭제)
            $pdo->beginTransaction();
            try {
                $pdo->prepare("DELETE FROM user_sessions WHERE user_id = ?")->execute([$user_id]);
                $pdo->prepare("DELETE FROM password_resets WHERE user_id = ?")->execute([$user_id]);
                $pdo->prepare("DELETE FROM user_profiles WHERE user_id = ?")->execute([$user_id]);
                $pdo->prepare("DELETE FROM users WHERE id = ?")->execute([$user_id]);
                $pdo->commit();
                $message = "✅ 사용자가 완전히 삭제되었습니다.";
            } catch (Exception $e) {
                $pdo->rollBack();
                $message = "❌ 삭제 실패: " . $e->getMessage();
            }
            break;
    }
}

// 검색 및 필터링
$search = $_GET['search'] ?? '';
$status_filter = $_GET['status'] ?? '';
$page = max(1, intval($_GET['page'] ?? 1));
$limit = 20;
$offset = ($page - 1) * $limit;

// 검색 조건 구성
$where = "WHERE 1=1";
$params = [];

if ($search) {
    $where .= " AND (username LIKE ? OR email LIKE ? OR first_name LIKE ? OR last_name LIKE ?)";
    $search_term = "%$search%";
    $params = array_fill(0, 4, $search_term);
}

if ($status_filter) {
    $where .= " AND status = ?";
    $params[] = $status_filter;
}

// 전체 사용자 수
$total_stmt = $pdo->prepare("SELECT COUNT(*) FROM users $where");
$total_stmt->execute($params);
$total_users = $total_stmt->fetchColumn();
$total_pages = ceil($total_users / $limit);

// 사용자 목록 조회
$users_stmt = $pdo->prepare("
    SELECT u.*, 
           up.phone, up.address, up.bio,
           (SELECT COUNT(*) FROM user_sessions WHERE user_id = u.id) as session_count,
           (SELECT MAX(created_at) FROM user_sessions WHERE user_id = u.id) as last_login
    FROM users u 
    LEFT JOIN user_profiles up ON u.id = up.user_id 
    $where 
    ORDER BY u.created_at DESC 
    LIMIT $limit OFFSET $offset
");
$users_stmt->execute($params);
$users = $users_stmt->fetchAll();

// 통계 데이터
$stats = [
    'total' => $pdo->query("SELECT COUNT(*) FROM users")->fetchColumn(),
    'active' => $pdo->query("SELECT COUNT(*) FROM users WHERE status = 'active'")->fetchColumn(),
    'inactive' => $pdo->query("SELECT COUNT(*) FROM users WHERE status = 'inactive'")->fetchColumn(),
    'banned' => $pdo->query("SELECT COUNT(*) FROM users WHERE status = 'banned'")->fetchColumn(),
    'today' => $pdo->query("SELECT COUNT(*) FROM users WHERE DATE(created_at) = CURDATE()")->fetchColumn(),
];

?>
<!DOCTYPE html>
<html lang="ko">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>회원 관리 - 관리자</title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
            padding: 20px;
        }
        .container {
            max-width: 1400px;
            margin: 0 auto;
            background: white;
            border-radius: 15px;
            box-shadow: 0 20px 40px rgba(0,0,0,0.1);
            overflow: hidden;
        }
        .header {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 30px;
            text-align: center;
        }
        .header h1 {
            font-size: 2.5em;
            margin-bottom: 10px;
        }
        .stats {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 20px;
            padding: 30px;
            background: #f8f9fa;
        }
        .stat-card {
            background: white;
            padding: 20px;
            border-radius: 10px;
            text-align: center;
            box-shadow: 0 5px 15px rgba(0,0,0,0.1);
            border-left: 4px solid #667eea;
        }
        .stat-card h3 {
            color: #667eea;
            font-size: 2em;
            margin-bottom: 5px;
        }
        .controls {
            padding: 30px;
            background: white;
            border-bottom: 1px solid #eee;
        }
        .search-bar {
            display: flex;
            gap: 15px;
            flex-wrap: wrap;
            align-items: center;
        }
        .search-bar input, .search-bar select {
            padding: 12px 15px;
            border: 2px solid #ddd;
            border-radius: 8px;
            font-size: 16px;
            flex: 1;
            min-width: 200px;
        }
        .search-bar button {
            padding: 12px 25px;
            background: #667eea;
            color: white;
            border: none;
            border-radius: 8px;
            cursor: pointer;
            font-size: 16px;
            transition: all 0.3s;
        }
        .search-bar button:hover {
            background: #5a67d8;
            transform: translateY(-2px);
        }
        .users-table {
            padding: 30px;
            overflow-x: auto;
        }
        table {
            width: 100%;
            border-collapse: collapse;
            background: white;
            border-radius: 10px;
            overflow: hidden;
            box-shadow: 0 5px 15px rgba(0,0,0,0.1);
        }
        th, td {
            padding: 15px;
            text-align: left;
            border-bottom: 1px solid #eee;
        }
        th {
            background: #667eea;
            color: white;
            font-weight: 600;
        }
        tr:hover {
            background: #f8f9fa;
        }
        .status {
            padding: 5px 12px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: bold;
            text-transform: uppercase;
        }
        .status.active { background: #d4edda; color: #155724; }
        .status.inactive { background: #fff3cd; color: #856404; }
        .status.banned { background: #f8d7da; color: #721c24; }
        .actions {
            display: flex;
            gap: 5px;
        }
        .btn {
            padding: 6px 12px;
            border: none;
            border-radius: 5px;
            cursor: pointer;
            font-size: 12px;
            text-decoration: none;
            display: inline-block;
            transition: all 0.3s;
        }
        .btn-primary { background: #667eea; color: white; }
        .btn-warning { background: #ffc107; color: black; }
        .btn-danger { background: #dc3545; color: white; }
        .btn:hover { transform: translateY(-1px); opacity: 0.9; }
        .pagination {
            padding: 20px 30px;
            text-align: center;
            background: #f8f9fa;
        }
        .pagination a, .pagination span {
            display: inline-block;
            padding: 10px 15px;
            margin: 0 5px;
            border-radius: 5px;
            text-decoration: none;
            color: #667eea;
            border: 1px solid #ddd;
        }
        .pagination .current {
            background: #667eea;
            color: white;
        }
        .message {
            padding: 15px 30px;
            margin: 0;
            text-align: center;
            font-weight: bold;
        }
        .message.success { background: #d4edda; color: #155724; }
        .message.error { background: #f8d7da; color: #721c24; }
        .modal {
            display: none;
            position: fixed;
            z-index: 1000;
            left: 0;
            top: 0;
            width: 100%;
            height: 100%;
            background: rgba(0,0,0,0.5);
        }
        .modal-content {
            background: white;
            margin: 10% auto;
            padding: 30px;
            width: 90%;
            max-width: 500px;
            border-radius: 15px;
            position: relative;
        }
        .modal-header {
            margin-bottom: 20px;
            padding-bottom: 15px;
            border-bottom: 1px solid #eee;
        }
        .close {
            position: absolute;
            top: 15px;
            right: 20px;
            font-size: 30px;
            cursor: pointer;
            color: #aaa;
        }
        .close:hover { color: #000; }
        @media (max-width: 768px) {
            .container { margin: 10px; }
            .stats { grid-template-columns: 1fr; }
            .search-bar { flex-direction: column; }
            .search-bar input, .search-bar select { min-width: 100%; }
            table { font-size: 14px; }
            th, td { padding: 10px 5px; }
        }
    </style>
</head>
<body>
    <div class="container">
        <!-- 헤더 -->
        <div class="header">
            <h1>👥 회원 관리 시스템</h1>
            <p>전체 회원을 관리하고 통계를 확인하세요</p>
        </div>

        <!-- 메시지 -->
        <?php if ($message): ?>
            <div class="message <?= strpos($message, '✅') !== false ? 'success' : 'error' ?>">
                <?= htmlspecialchars($message) ?>
            </div>
        <?php endif; ?>

        <!-- 통계 -->
        <div class="stats">
            <div class="stat-card">
                <h3><?= number_format($stats['total']) ?></h3>
                <p>전체 회원</p>
            </div>
            <div class="stat-card">
                <h3><?= number_format($stats['active']) ?></h3>
                <p>활성 회원</p>
            </div>
            <div class="stat-card">
                <h3><?= number_format($stats['inactive']) ?></h3>
                <p>비활성 회원</p>
            </div>
            <div class="stat-card">
                <h3><?= number_format($stats['banned']) ?></h3>
                <p>정지 회원</p>
            </div>
            <div class="stat-card">
                <h3><?= number_format($stats['today']) ?></h3>
                <p>오늘 가입</p>
            </div>
        </div>

        <!-- 검색 및 필터 -->
        <div class="controls">
            <form class="search-bar" method="GET">
                <input type="text" name="search" placeholder="사용자명, 이메일, 이름으로 검색..." value="<?= htmlspecialchars($search) ?>">
                <select name="status">
                    <option value="">모든 상태</option>
                    <option value="active" <?= $status_filter === 'active' ? 'selected' : '' ?>>활성</option>
                    <option value="inactive" <?= $status_filter === 'inactive' ? 'selected' : '' ?>>비활성</option>
                    <option value="banned" <?= $status_filter === 'banned' ? 'selected' : '' ?>>정지</option>
                </select>
                <button type="submit">🔍 검색</button>
                <a href="user-management.php" class="btn btn-primary">🔄 초기화</a>
            </form>
        </div>

        <!-- 사용자 목록 -->
        <div class="users-table">
            <table>
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>사용자명</th>
                        <th>이메일</th>
                        <th>이름</th>
                        <th>상태</th>
                        <th>가입일</th>
                        <th>최종 로그인</th>
                        <th>액션</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($users as $user): ?>
                    <tr>
                        <td><?= $user['id'] ?></td>
                        <td><strong><?= htmlspecialchars($user['username']) ?></strong></td>
                        <td><?= htmlspecialchars($user['email']) ?></td>
                        <td><?= htmlspecialchars(($user['first_name'] ?? '') . ' ' . ($user['last_name'] ?? '')) ?></td>
                        <td>
                            <span class="status <?= $user['status'] ?>">
                                <?= $user['status'] === 'active' ? '활성' : ($user['status'] === 'inactive' ? '비활성' : '정지') ?>
                            </span>
                        </td>
                        <td><?= date('Y-m-d', strtotime($user['created_at'])) ?></td>
                        <td><?= $user['last_login'] ? date('Y-m-d H:i', strtotime($user['last_login'])) : '없음' ?></td>
                        <td class="actions">
                            <button class="btn btn-primary" onclick="showStatusModal(<?= $user['id'] ?>, '<?= $user['username'] ?>', '<?= $user['status'] ?>')">
                                상태 변경
                            </button>
                            <button class="btn btn-warning" onclick="showPasswordModal(<?= $user['id'] ?>, '<?= $user['username'] ?>')">
                                비밀번호
                            </button>
                            <button class="btn btn-danger" onclick="confirmDelete(<?= $user['id'] ?>, '<?= htmlspecialchars($user['username']) ?>')">
                                삭제
                            </button>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>

        <!-- 페이지네이션 -->
        <?php if ($total_pages > 1): ?>
        <div class="pagination">
            <?php if ($page > 1): ?>
                <a href="?page=<?= $page - 1 ?>&search=<?= urlencode($search) ?>&status=<?= urlencode($status_filter) ?>">이전</a>
            <?php endif; ?>
            
            <?php for ($i = max(1, $page - 2); $i <= min($total_pages, $page + 2); $i++): ?>
                <?php if ($i === $page): ?>
                    <span class="current"><?= $i ?></span>
                <?php else: ?>
                    <a href="?page=<?= $i ?>&search=<?= urlencode($search) ?>&status=<?= urlencode($status_filter) ?>"><?= $i ?></a>
                <?php endif; ?>
            <?php endfor; ?>
            
            <?php if ($page < $total_pages): ?>
                <a href="?page=<?= $page + 1 ?>&search=<?= urlencode($search) ?>&status=<?= urlencode($status_filter) ?>">다음</a>
            <?php endif; ?>
        </div>
        <?php endif; ?>
    </div>

    <!-- 상태 변경 모달 -->
    <div id="statusModal" class="modal">
        <div class="modal-content">
            <span class="close" onclick="closeModal('statusModal')">&times;</span>
            <div class="modal-header">
                <h2>사용자 상태 변경</h2>
            </div>
            <form method="POST">
                <input type="hidden" name="action" value="update_status">
                <input type="hidden" name="user_id" id="statusUserId">
                <p><strong id="statusUsername"></strong>의 상태를 변경합니다.</p>
                <br>
                <label>새로운 상태:</label>
                <select name="status" style="width: 100%; padding: 10px; margin: 10px 0;">
                    <option value="active">활성</option>
                    <option value="inactive">비활성</option>
                    <option value="banned">정지</option>
                </select>
                <br><br>
                <button type="submit" class="btn btn-primary" style="width: 100%;">상태 변경</button>
            </form>
        </div>
    </div>

    <!-- 비밀번호 변경 모달 -->
    <div id="passwordModal" class="modal">
        <div class="modal-content">
            <span class="close" onclick="closeModal('passwordModal')">&times;</span>
            <div class="modal-header">
                <h2>비밀번호 변경</h2>
            </div>
            <form method="POST">
                <input type="hidden" name="action" value="reset_password">
                <input type="hidden" name="user_id" id="passwordUserId">
                <p><strong id="passwordUsername"></strong>의 비밀번호를 변경합니다.</p>
                <br>
                <label>새 비밀번호:</label>
                <input type="password" name="new_password" required style="width: 100%; padding: 10px; margin: 10px 0;">
                <small style="color: #666;">최소 6자 이상 입력하세요.</small>
                <br><br>
                <button type="submit" class="btn btn-warning" style="width: 100%;">비밀번호 변경</button>
            </form>
        </div>
    </div>

    <script>
        function showStatusModal(userId, username, currentStatus) {
            document.getElementById('statusUserId').value = userId;
            document.getElementById('statusUsername').textContent = username;
            document.querySelector('[name="status"]').value = currentStatus;
            document.getElementById('statusModal').style.display = 'block';
        }

        function showPasswordModal(userId, username) {
            document.getElementById('passwordUserId').value = userId;
            document.getElementById('passwordUsername').textContent = username;
            document.getElementById('passwordModal').style.display = 'block';
        }

        function closeModal(modalId) {
            document.getElementById(modalId).style.display = 'none';
        }

        function confirmDelete(userId, username) {
            if (confirm(`정말로 사용자 '${username}'을(를) 삭제하시겠습니까?\n\n이 작업은 되돌릴 수 없습니다.`)) {
                const form = document.createElement('form');
                form.method = 'POST';
                form.innerHTML = `
                    <input type="hidden" name="action" value="delete_user">
                    <input type="hidden" name="user_id" value="${userId}">
                `;
                document.body.appendChild(form);
                form.submit();
            }
        }

        // 모달 외부 클릭 시 닫기
        window.onclick = function(event) {
            if (event.target.classList.contains('modal')) {
                event.target.style.display = 'none';
            }
        }
    </script>
</body>
</html>