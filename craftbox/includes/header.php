<?php
// header.php - 공통 헤더 및 네비게이션

// Use __DIR__ to ensure correct inclusion regardless of calling script location
if (file_exists(__DIR__ . '/auth.php')) {
    require_once __DIR__ . '/auth.php';
} else {
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }
}

// Include config.php using __DIR__
require_once __DIR__ . '/config.php';

$host = $db_config['host'];
$dbname = $db_config['dbname'];
$username_db = $db_config['username'];
$password_db = $db_config['password'];
$pdo = null;

try {
    $pdo = new PDO("mysql:host=$host;dbname=$dbname;charset=utf8", $username_db, $password_db);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch (PDOException $e) {
    // error_log("DB Connection Failed: " . $e->getMessage());
}

// 로그인 상태 확인
$isAdmin = function_exists('isLoggedIn') && isLoggedIn();
$isUser = isset($_SESSION['user_id']);
$isLoggedIn = $isAdmin || $isUser;

$username = '';
$userPoints = 0; // Default
if ($isAdmin) {
    $username = '관리자';
    // 관리자도 포인트가 있을 수 있으므로 조회
    if (isset($_SESSION['user_id']) && $pdo) {
        $stmt = $pdo->prepare("SELECT points FROM users WHERE user_id = ?");
        $stmt->execute([$_SESSION['user_id']]);
        $userPoints = $stmt->fetchColumn() ?: 0;
    }
} elseif ($isUser) {
    $username = $_SESSION['username'] ?? '사용자';
    if ($pdo) {
        $stmt = $pdo->prepare("SELECT points FROM users WHERE user_id = ?");
        $stmt->execute([$_SESSION['user_id']]);
        $userPoints = $stmt->fetchColumn() ?: 0;
    }
}

// 상대 경로 설정 (값이 설정되지 않았으면 기본값 '')
if (!isset($rel_path)) {
    $rel_path = '';
}
?>
<!DOCTYPE html>
<html lang="ko">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Craftbox Archive</title>
    <!-- CSS Path updated -->
    <link rel="stylesheet" href="<?php echo $rel_path; ?>assets/css/style.css?v=<?php echo time(); ?>">
    <!-- Google Fonts -->
    <link
        href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600&family=Noto+Sans+KR:wght@300;400;500;700&display=swap"
        rel="stylesheet">
</head>

<body>
    <!-- 배경 애니메이션 -->
    <div class="bg-animation">
        <div class="shape shape-1"></div>
        <div class="shape shape-2"></div>
        <div class="shape shape-3"></div>
    </div>

    <!-- Top Navigation -->
    <header class="header">
        <div class="container header-inner">
            <a href="<?php echo $rel_path; ?>index.php" class="brand">CraftBox Archive</a>

            <nav class="nav-links">
                <!-- Links moved to sidebar -->
            </nav>

            <div class="header-actions">
                <?php if ($isLoggedIn): ?>
                    <a href="<?php echo $rel_path; ?>pages/membership.php" class="btn btn-outline"
                        style="text-decoration:none; margin-right:10px; border:none; color:var(--text-secondary);">등급 안내</a>

                    <!-- Points Badge -->
                    <span
                        style="background:#fff3cd; color:#856404; padding:5px 10px; border-radius:15px; font-size:0.85rem; font-weight:bold; margin-right:10px; border:1px solid #ffeeba;">
                        💰 <?php echo number_format($userPoints); ?> P
                    </span>

                    <span style="font-size: 0.9rem; margin-right: 10px; color: var(--text-secondary);">
                        <strong><?php echo htmlspecialchars($username); ?></strong>님
                    </span>

                    <?php if ($isAdmin): ?>
                        <a href="<?php echo $rel_path; ?>admin/admin.php" class="btn btn-outline"
                            style="text-decoration:none; border-color:var(--primary-color); color:var(--primary-color); font-weight:600;">관리
                            대시보드</a>
                        <a href="<?php echo $rel_path; ?>admin/user-management.php" class="btn btn-outline"
                            style="text-decoration:none; border-color:var(--text-primary); color:var(--text-primary);">회원 관리</a>
                    <?php endif; ?>

                    <?php
                    $userRole = $_SESSION['role'] ?? 'user';
                    if (in_array($userRole, ['premium', 'staff', 'admin'])):
                        ?>
                        <a href="<?php echo $rel_path; ?>pages/upload.php" class="btn btn-primary"
                            style="text-decoration:none;">자료 업로드</a>
                    <?php endif; ?>


                    <a href="<?php echo $rel_path; ?>pages/profile.php" class="btn btn-outline"
                        style="text-decoration:none; margin-right:5px;">내 정보</a>
                    <a href="#" onclick="handleLogout(event)" class="btn btn-outline" style="text-decoration:none;">로그아웃</a>
                <?php else: ?>
                    <a href="<?php echo $rel_path; ?>pages/membership.php" class="btn btn-outline"
                        style="text-decoration:none; margin-right:5px; border:none; color:var(--text-secondary);">등급 안내</a>
                    <button onclick="openLoginModal()" class="btn btn-outline">로그인</button>
                    <a href="<?php echo $rel_path; ?>pages/register.php" class="btn btn-primary"
                        style="text-decoration:none;">회원가입</a>
                <?php endif; ?>
            </div>
        </div>
    </header>

    <!-- Login Modal -->
    <div id="loginModal" class="modal-overlay">
        <div class="modal-box">
            <button class="modal-close" onclick="closeLoginModal()">&times;</button>

            <div class="modal-header">
                <h2 class="modal-title">로그인</h2>
                <p class="modal-desc">계정에 로그인하여 서비스를 이용하세요</p>
            </div>

            <!-- 에러 메시지 표시 영역 -->
            <div id="loginError" class="alert alert-error" style="display:none;"></div>

            <form id="loginForm" onsubmit="handleLogin(event)">
                <input type="hidden" name="action" value="login">
                <input type="hidden" name="redirect" value="<?php echo htmlspecialchars($_SERVER['REQUEST_URI']); ?>">

                <div class="form-group">
                    <label for="modal-email"
                        style="font-size:0.9rem; font-weight:600; margin-bottom:5px; display:block;">이메일</label>
                    <input type="text" id="modal-email" name="email" class="form-control"
                        placeholder="example@email.com" required
                        style="width:100%; padding:10px; border:1px solid #ddd; border-radius:4px;">
                </div>

                <div class="form-group">
                    <label for="modal-password"
                        style="font-size:0.9rem; font-weight:600; margin-bottom:5px; display:block;">비밀번호</label>
                    <input type="password" id="modal-password" name="password" class="form-control" placeholder="비밀번호"
                        required style="width:100%; padding:10px; border:1px solid #ddd; border-radius:4px;">
                </div>

                <button type="submit" class="btn btn-primary" id="loginSubmitBtn"
                    style="width:100%; margin-top:10px; padding:12px;">로그인하기</button>
            </form>

            <div class="modal-footer">
                아직 계정이 없으신가요? <a href="<?php echo $rel_path; ?>pages/register.php">회원가입</a>
            </div>
        </div>
    </div>

    <script>
        function openLoginModal() {
            const modal = document.getElementById('loginModal');
            modal.style.display = 'flex';
            setTimeout(() => modal.classList.add('active'), 10);
        }

        function closeLoginModal() {
            const modal = document.getElementById('loginModal');
            modal.classList.remove('active');
            setTimeout(() => {
                modal.style.display = 'none';
                document.getElementById('loginError').style.display = 'none';
                document.getElementById('loginForm').reset();
            }, 300);
        }

        document.getElementById('loginModal').addEventListener('mousedown', function (e) {
            if (e.target === this) {
                closeLoginModal();
            }
        });

        function handleLogout(event) {
            event.preventDefault();

            fetch('<?php echo $rel_path; ?>pages/logout.php?ajax=1', {
                method: 'GET',
                headers: {
                    'X-Requested-With': 'XMLHttpRequest'
                }
            })
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        window.location.reload();
                    }
                })
                .catch(error => {
                    console.error('Logout error:', error);
                    window.location.href = '<?php echo $rel_path; ?>pages/logout.php';
                });
        }

        function handleLogin(event) {
            event.preventDefault();

            const form = event.target;
            const submitBtn = document.getElementById('loginSubmitBtn');
            const errorDiv = document.getElementById('loginError');

            submitBtn.disabled = true;
            submitBtn.textContent = '로그인 중...';

            errorDiv.style.display = 'none';

            const formData = new FormData(form);

            fetch('<?php echo $rel_path; ?>pages/user-login.php', {
                method: 'POST',
                headers: {
                    'X-Requested-With': 'XMLHttpRequest'
                },
                body: formData
            })
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        window.location.href = data.redirect || '<?php echo $rel_path; ?>index.php';
                    } else {
                        errorDiv.textContent = data.message || '로그인에 실패했습니다.';
                        errorDiv.style.display = 'block';
                        submitBtn.disabled = false;
                        submitBtn.textContent = '로그인하기';
                    }
                })
                .catch(error => {
                    console.error('Error:', error);
                    errorDiv.textContent = '로그인 중 오류가 발생했습니다.';
                    errorDiv.style.display = 'block';
                    submitBtn.disabled = false;
                    submitBtn.textContent = '로그인하기';
                });
        }
    </script>
</body>

</html>