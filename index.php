<!DOCTYPE html>
<html lang="ko">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>CraftBox - 나만의 크래프트 공간</title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }

        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            line-height: 1.6;
            color: #333;
            background: #f8f9fa;
        }

        .top-bar {
            background: #fff;
            padding: 10px 0;
            box-shadow: 0 2px 5px rgba(0,0,0,0.1);
            position: fixed;
            width: 100%;
            top: 0;
            z-index: 1000;
        }

        .top-container {
            max-width: 1200px;
            margin: 0 auto;
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 0 20px;
        }

        .logo {
            font-size: 24px;
            font-weight: bold;
            color: #2c3e50;
            text-decoration: none;
        }

        .user-actions {
            display: flex;
            gap: 10px;
        }

        .btn {
            padding: 8px 16px;
            border: none;
            border-radius: 5px;
            text-decoration: none;
            font-size: 14px;
            cursor: pointer;
            transition: all 0.3s;
        }

        .btn-primary {
            background: #3498db;
            color: white;
        }

        .btn-primary:hover {
            background: #2980b9;
        }

        .btn-secondary {
            background: #95a5a6;
            color: white;
        }

        .btn-secondary:hover {
            background: #7f8c8d;
        }

        .btn-danger {
            background: #e74c3c;
            color: white;
        }

        .btn-danger:hover {
            background: #c0392b;
        }

        /* 모달 스타일 */
        .modal {
            display: none;
            position: fixed;
            z-index: 2000;
            left: 0;
            top: 0;
            width: 100%;
            height: 100%;
            background-color: rgba(0,0,0,0.5);
            backdrop-filter: blur(5px);
        }

        .modal-content {
            background: white;
            margin: 5% auto;
            padding: 0;
            border-radius: 15px;
            width: 90%;
            max-width: 450px;
            box-shadow: 0 20px 40px rgba(0,0,0,0.3);
            animation: modalSlideIn 0.3s ease-out;
        }

        @keyframes modalSlideIn {
            from { transform: translateY(-50px); opacity: 0; }
            to { transform: translateY(0); opacity: 1; }
        }

        .modal-header {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 20px;
            border-radius: 15px 15px 0 0;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .modal-header h2 {
            font-size: 24px;
            margin: 0;
        }

        .close {
            color: white;
            float: right;
            font-size: 28px;
            font-weight: bold;
            cursor: pointer;
            transition: opacity 0.3s;
        }

        .close:hover {
            opacity: 0.7;
        }

        .modal-body {
            padding: 30px;
        }

        .form-group {
            margin-bottom: 20px;
        }

        .form-group label {
            display: block;
            margin-bottom: 8px;
            font-weight: bold;
            color: #2c3e50;
        }

        .form-control {
            width: 100%;
            padding: 12px;
            border: 2px solid #ddd;
            border-radius: 8px;
            font-size: 16px;
            transition: border-color 0.3s;
        }

        .form-control:focus {
            outline: none;
            border-color: #3498db;
            box-shadow: 0 0 0 3px rgba(52, 152, 219, 0.1);
        }

        .modal-actions {
            display: flex;
            gap: 10px;
            justify-content: flex-end;
            margin-top: 30px;
        }

        .btn-modal {
            padding: 12px 24px;
            border: none;
            border-radius: 8px;
            font-size: 16px;
            cursor: pointer;
            transition: all 0.3s;
            font-weight: bold;
        }

        .btn-modal-primary {
            background: #3498db;
            color: white;
        }

        .btn-modal-primary:hover {
            background: #2980b9;
            transform: translateY(-1px);
        }

        .btn-modal-secondary {
            background: #95a5a6;
            color: white;
        }

        .btn-modal-secondary:hover {
            background: #7f8c8d;
        }

        .alert {
            padding: 15px;
            border-radius: 8px;
            margin-bottom: 20px;
            display: none;
        }

        .alert-success {
            background: #d4edda;
            color: #155724;
            border: 1px solid #c3e6cb;
        }

        .alert-error {
            background: #f8d7da;
            color: #721c24;
            border: 1px solid #f5c6cb;
        }

        .forgot-password-link {
            text-align: center;
            margin-top: 15px;
        }

        .forgot-password-link a {
            color: #3498db;
            text-decoration: none;
            font-size: 14px;
        }

        .logout-confirm {
            text-align: center;
            padding: 20px;
        }

        .logout-confirm p {
            font-size: 18px;
            margin-bottom: 20px;
            color: #2c3e50;
        }

        .logout-actions {
            display: flex;
            gap: 15px;
            justify-content: center;
        }

        .sidebar {
            position: fixed;
            left: 0;
            top: 60px;
            width: 250px;
            height: calc(100vh - 60px);
            background: white;
            box-shadow: 2px 0 5px rgba(0,0,0,0.1);
            padding: 20px 0;
            overflow-y: auto;
        }

        .sidebar-menu {
            list-style: none;
        }

        .sidebar-menu li {
            margin: 0;
        }

        .sidebar-menu a {
            display: block;
            padding: 15px 25px;
            text-decoration: none;
            color: #2c3e50;
            border-bottom: 1px solid #ecf0f1;
            transition: background 0.3s;
        }

        .sidebar-menu a:hover {
            background: #f8f9fa;
            color: #3498db;
        }

        .sidebar-menu .category {
            font-weight: bold;
            background: #34495e;
            color: white;
        }

        .main-content {
            margin-left: 250px;
            margin-top: 60px;
            padding: 30px;
            min-height: calc(100vh - 60px);
        }

        .welcome-section {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 40px;
            border-radius: 15px;
            margin-bottom: 30px;
            text-align: center;
        }

        .welcome-section h1 {
            font-size: 36px;
            margin-bottom: 10px;
        }

        .welcome-section p {
            font-size: 18px;
            opacity: 0.9;
            margin-bottom: 20px;
        }

        .feature-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
            gap: 20px;
            margin-top: 30px;
        }

        .feature-card {
            background: white;
            padding: 25px;
            border-radius: 10px;
            box-shadow: 0 5px 15px rgba(0,0,0,0.1);
            text-align: center;
            transition: transform 0.3s;
        }

        .feature-card:hover {
            transform: translateY(-5px);
        }

        .feature-card h3 {
            color: #2c3e50;
            margin-bottom: 15px;
            font-size: 22px;
        }

        .feature-card p {
            color: #7f8c8d;
            line-height: 1.6;
        }

        .stats-section {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 20px;
            margin: 30px 0;
        }

        .stat-card {
            background: white;
            padding: 20px;
            border-radius: 10px;
            text-align: center;
            box-shadow: 0 3px 10px rgba(0,0,0,0.1);
        }

        .stat-number {
            font-size: 36px;
            font-weight: bold;
            color: #3498db;
            display: block;
        }

        .stat-label {
            color: #7f8c8d;
            font-size: 14px;
            margin-top: 5px;
        }

        .user-welcome {
            background: #27ae60;
            color: white;
            padding: 15px 20px;
            border-radius: 8px;
            margin-bottom: 20px;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .user-info {
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .new-user-guide {
            background: #f39c12;
            color: white;
            padding: 20px;
            border-radius: 10px;
            margin-bottom: 20px;
        }

        .new-user-guide h3 {
            margin-bottom: 10px;
        }

        .quick-actions {
            display: flex;
            gap: 10px;
            flex-wrap: wrap;
        }

        @media (max-width: 768px) {
            .sidebar {
                transform: translateX(-100%);
                transition: transform 0.3s;
            }

            .sidebar.open {
                transform: translateX(0);
            }

            .main-content {
                margin-left: 0;
                padding: 20px;
            }

            .welcome-section h1 {
                font-size: 28px;
            }

            .feature-grid {
                grid-template-columns: 1fr;
            }

            .modal-content {
                width: 95%;
                margin: 10% auto;
            }
        }
    </style>
</head>
<body>
    <?php
    session_start();
    
    // DB 연결 설정
    $host = 'mysql57db.hosting.kr';
    $dbname = 'hk0hwupjqi2phhjp_htmlmake';
    $username_db = 'hk0hwupjqi2phhjp_hjeongseon';
    $password_db = 'h4075923!!';
    
    // 간단한 사용자 정보 표시용
    $isLoggedIn = isset($_SESSION['user_id']);
    $username = $isLoggedIn ? ($_SESSION['username'] ?? '사용자') : '';
    $userEmail = $isLoggedIn ? ($_SESSION['email'] ?? '') : '';
    ?>

    <!-- 상단 바 -->
    <div class="top-bar">
        <div class="top-container">
            <a href="index.php" class="logo">🛠️ CraftBox</a>
            <div class="user-actions">
                <?php if ($isLoggedIn): ?>
                    <span style="margin-right: 15px; color: #2c3e50;">
                        👋 안녕하세요, <strong><?php echo htmlspecialchars($username); ?></strong>님!
                    </span>
                    <a href="user-management.php" class="btn btn-secondary">회원관리</a>
                    <button class="btn btn-danger" onclick="openLogoutModal()">로그아웃</button>
                <?php else: ?>
                    <button class="btn btn-primary" onclick="openLoginModal()">로그인</button>
                    <a href="register.php" class="btn btn-secondary">회원가입</a>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <!-- 로그인 모달 -->
    <div id="loginModal" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                <h2>🔐 로그인</h2>
                <span class="close" onclick="closeModal('loginModal')">&times;</span>
            </div>
            <div class="modal-body">
                <div id="loginAlert" class="alert"></div>
                <form id="loginForm">
                    <div class="form-group">
                        <label for="loginUsername">이메일 또는 사용자명</label>
                        <input type="text" id="loginUsername" name="username" class="form-control" 
                               placeholder="이메일 주소 또는 사용자명을 입력하세요" required>
                    </div>
                    <div class="form-group">
                        <label for="loginPassword">비밀번호</label>
                        <input type="password" id="loginPassword" name="password" class="form-control" 
                               placeholder="비밀번호를 입력하세요" required>
                    </div>
                    <div class="modal-actions">
                        <button type="button" class="btn-modal btn-modal-secondary" onclick="closeModal('loginModal')">취소</button>
                        <button type="submit" class="btn-modal btn-modal-primary">로그인</button>
                    </div>
                </form>
                <div class="forgot-password-link">
                    <a href="forgot-password.php">비밀번호를 잊으셨나요?</a>
                </div>
            </div>
        </div>
    </div>

    <!-- 로그아웃 모달 -->
    <div id="logoutModal" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                <h2>👋 로그아웃</h2>
                <span class="close" onclick="closeModal('logoutModal')">&times;</span>
            </div>
            <div class="modal-body">
                <div class="logout-confirm">
                    <p>정말로 로그아웃하시겠습니까?</p>
                    <div class="logout-actions">
                        <button class="btn-modal btn-modal-secondary" onclick="closeModal('logoutModal')">취소</button>
                        <button class="btn-modal btn-modal-primary" onclick="performLogout()">로그아웃</button>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- 사이드바 -->
    <div class="sidebar">
        <ul class="sidebar-menu">
            <?php if ($isLoggedIn): ?>
                <li><a href="#" class="category">👤 내 계정</a></li>
                <li><a href="profile.php">프로필 설정</a></li>
                <li><a href="password-change.php">비밀번호 변경</a></li>
                <li><a href="user-management.php">회원 관리</a></li>
                <li><a href="#" onclick="openLogoutModal()">로그아웃</a></li>
                
                <li><a href="#" class="category">🛠️ 크래프트 도구</a></li>
            <?php else: ?>
                <li><a href="#" class="category">🔐 시작하기</a></li>
                <li><a href="#" onclick="openLoginModal()">로그인</a></li>
                <li><a href="register.php">회원가입</a></li>
                <li><a href="forgot-password.php">비밀번호 찾기</a></li>
                
                <li><a href="#" class="category">🛠️ 크래프트 도구</a></li>
            <?php endif; ?>
            
            <?php
            // 카테고리 구성
            $categories = [
                '웹 개발 도구' => [
                    'HTML/CSS 생성기' => 'html-generator.php',
                    'JavaScript 도구' => 'js-tools.php',
                    'Color Picker' => 'color-picker.php',
                    '반응형 테스트' => 'responsive-test.php'
                ],
                '텍스트 도구' => [
                    '텍스트 변환기' => 'text-converter.php',
                    '단어 카운터' => 'word-counter.php',
                    '텍스트 비교' => 'text-compare.php'
                ],
                '이미지 도구' => [
                    '이미지 리사이즈' => 'image-resize.php',
                    '이미지 압축' => 'image-compress.php',
                    'Base64 변환' => 'base64-converter.php'
                ],
                '개발자 도구' => [
                    'JSON 포맷터' => 'json-formatter.php',
                    'URL 인코더' => 'url-encoder.php',
                    '정규식 테스터' => 'regex-tester.php',
                    'Hash 생성기' => 'hash-generator.php'
                ]
            ];

            foreach ($categories as $category => $tools) {
                echo "<li><a href='#' class='category'>📁 $category</a></li>";
                foreach ($tools as $tool => $link) {
                    echo "<li><a href='$link'>$tool</a></li>";
                }
            }
            ?>
        </ul>
    </div>

    <!-- 메인 콘텐츠 -->
    <div class="main-content">
        <?php if ($isLoggedIn): ?>
            <!-- 로그인된 사용자용 웰컴 메시지 -->
            <div class="user-welcome">
                <div class="user-info">
                    <span style="font-size: 24px;">👤</span>
                    <div>
                        <strong style="font-size: 18px;"><?php echo htmlspecialchars($username); ?>님 환영합니다!</strong>
                        <div style="font-size: 14px; opacity: 0.9;"><?php echo htmlspecialchars($userEmail); ?></div>
                    </div>
                </div>
                <div class="quick-actions">
                    <a href="profile.php" class="btn btn-secondary" style="font-size: 12px;">프로필</a>
                    <a href="user-management.php" class="btn btn-secondary" style="font-size: 12px;">관리</a>
                </div>
            </div>
        <?php else: ?>
            <!-- 비로그인 사용자용 안내 -->
            <div class="new-user-guide">
                <h3>🚀 CraftBox에 오신 것을 환영합니다!</h3>
                <p>다양한 온라인 도구를 무료로 사용하세요. 회원가입하시면 더 많은 기능을 이용할 수 있습니다.</p>
                <div style="margin-top: 15px;">
                    <a href="register.php" class="btn btn-primary">지금 회원가입하기</a>
                    <button class="btn btn-secondary" style="margin-left: 10px;" onclick="openLoginModal()">이미 계정이 있어요</button>
                </div>
            </div>
        <?php endif; ?>

        <!-- 웰컴 섹션 -->
        <div class="welcome-section">
            <h1>🛠️ CraftBox</h1>
            <p>당신의 창작 활동을 위한 올인원 도구 모음집</p>
            <p style="font-size: 16px; opacity: 0.8;">웹 개발부터 텍스트 처리까지, 필요한 모든 도구가 한 곳에!</p>
        </div>

        <!-- 통계 섹션 -->
        <div class="stats-section">
            <div class="stat-card">
                <span class="stat-number">50+</span>
                <div class="stat-label">유용한 도구들</div>
            </div>
            <div class="stat-card">
                <span class="stat-number">100%</span>
                <div class="stat-label">무료 사용</div>
            </div>
            <div class="stat-card">
                <span class="stat-number">24/7</span>
                <div class="stat-label">언제든 접근</div>
            </div>
            <div class="stat-card">
                <span class="stat-number">1000+</span>
                <div class="stat-label">만족한 사용자</div>
            </div>
        </div>

        <!-- 주요 기능 카드 -->
        <div class="feature-grid">
            <div class="feature-card">
                <h3>🌐 웹 개발 도구</h3>
                <p>HTML/CSS 생성기, 컬러 픽커, 반응형 테스트 도구 등 웹 개발에 필요한 모든 것을 제공합니다.</p>
            </div>

            <div class="feature-card">
                <h3>📝 텍스트 도구</h3>
                <p>텍스트 변환, 단어 수 세기, 텍스트 비교 등 텍스트 처리를 위한 강력한 도구들을 만나보세요.</p>
            </div>

            <div class="feature-card">
                <h3>🖼️ 이미지 도구</h3>
                <p>이미지 리사이즈, 압축, Base64 변환 등 이미지 관련 작업을 쉽고 빠르게 처리하세요.</p>
            </div>

            <div class="feature-card">
                <h3>⚙️ 개발자 도구</h3>
                <p>JSON 포맷터, URL 인코더, 정규식 테스터 등 개발 작업을 효율적으로 도와주는 도구들입니다.</p>
            </div>

            <div class="feature-card">
                <h3>🔒 안전하고 빠름</h3>
                <p>모든 처리는 브라우저에서 직접 이루어져 개인정보가 보호되고 빠른 속도를 자랑합니다.</p>
            </div>

            <div class="feature-card">
                <h3>📱 반응형 디자인</h3>
                <p>모바일, 태블릿, 데스크톱 어떤 기기에서든 최적화된 환경에서 도구들을 사용할 수 있습니다.</p>
            </div>
        </div>
    </div>

    <script>
        // 모달 관련 함수들
        function openLoginModal() {
            document.getElementById('loginModal').style.display = 'block';
            document.body.style.overflow = 'hidden';
        }

        function openLogoutModal() {
            document.getElementById('logoutModal').style.display = 'block';
            document.body.style.overflow = 'hidden';
        }

        function closeModal(modalId) {
            document.getElementById(modalId).style.display = 'none';
            document.body.style.overflow = 'auto';
        }

        // 모달 외부 클릭시 닫기
        window.onclick = function(event) {
            if (event.target.classList.contains('modal')) {
                event.target.style.display = 'none';
                document.body.style.overflow = 'auto';
            }
        }

        // ESC 키로 모달 닫기
        document.addEventListener('keydown', function(event) {
            if (event.key === 'Escape') {
                const modals = document.querySelectorAll('.modal');
                modals.forEach(modal => {
                    if (modal.style.display === 'block') {
                        modal.style.display = 'none';
                        document.body.style.overflow = 'auto';
                    }
                });
            }
        });

        // 로그인 폼 처리
        document.getElementById('loginForm').addEventListener('submit', async function(e) {
            e.preventDefault();
            
            const formData = new FormData(this);
            const alertDiv = document.getElementById('loginAlert');
            
            try {
                const response = await fetch('ajax-login.php', {
                    method: 'POST',
                    body: formData
                });
                
                const result = await response.json();
                
                if (result.success) {
                    alertDiv.className = 'alert alert-success';
                    alertDiv.textContent = '로그인 성공! 페이지를 새로고침합니다...';
                    alertDiv.style.display = 'block';
                    
                    setTimeout(() => {
                        window.location.reload();
                    }, 1500);
                } else {
                    alertDiv.className = 'alert alert-error';
                    alertDiv.textContent = result.message || '로그인에 실패했습니다.';
                    alertDiv.style.display = 'block';
                }
            } catch (error) {
                alertDiv.className = 'alert alert-error';
                alertDiv.textContent = '서버 오류가 발생했습니다.';
                alertDiv.style.display = 'block';
            }
        });

        // 로그아웃 처리
        async function performLogout() {
            try {
                const response = await fetch('ajax-logout.php', {
                    method: 'POST'
                });
                
                const result = await response.json();
                
                if (result.success) {
                    closeModal('logoutModal');
                    window.location.reload();
                }
            } catch (error) {
                alert('로그아웃 중 오류가 발생했습니다.');
            }
        }

        // 모바일 메뉴 토글 (필요시 추가)
        function toggleSidebar() {
            document.querySelector('.sidebar').classList.toggle('open');
        }

        // 환영 메시지 (신규 사용자용)
        <?php if (!$isLoggedIn): ?>
        console.log('CraftBox에 오신 것을 환영합니다! 회원가입하시면 더 많은 기능을 이용할 수 있습니다.');
        <?php endif; ?>
    </script>
</body>
</html>