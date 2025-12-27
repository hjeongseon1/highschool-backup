<?php
// index.php - 메인 페이지
// 공통 헤더 및 세션 처리는 header.php에서 수행
$rel_path = '';
require_once 'includes/header.php';
// DB 연결이나 추가 PHP 로직이 있다면 여기서 처리
// (기존 코드의 DB 연결 변수들은 유지하거나 별도 config로 뺄 수 있음)
$host = 'mysql57db.hosting.kr';
$dbname = 'hk0hwupjqi2phhjp_htmlmake';
$username_db = 'hk0hwupjqi2phhjp_hjeongseon';
$password_db = 'h4075923!!';
?>
<main class="main-full">
    <!-- Hero Section -->
    <!-- Hero Section Removed -->
    <div style="margin-top: 40px;"></div>
    <?php
    // DB에서 모든 리소스 가져오기 (카테고리별 표시를 위해)
    $resources = [];
    if ($pdo) {
        try {
            $stmt = $pdo->query("SELECT * FROM resources ORDER BY id DESC");
            $resources = $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            $resources = [];
        }
    }
    ?>
    <!-- Recent Uploads Section Removed -->
    <div style="margin-top: 80px;"></div>
    <!-- Main Dashboard Layout -->
    <div class="main-layout">
        <!-- Sidebar Navigation -->
        <aside class="category-sidebar">
            <div class="sidebar-title">All Categories</div>
            <nav class="sidebar-nav">
                <?php if (isset($categories) && !empty($categories)): ?>
                    <?php foreach ($categories as $catName => $catData): ?>
                        <a href="#section-<?php echo md5($catName); ?>" class="sidebar-link">
                            <span class="icon">🔹</span>
                            <?php echo htmlspecialchars($catName); ?>
                        </a>
                    <?php endforeach; ?>
                <?php else: ?>
                    <a href="#" class="sidebar-link">등록된 카테고리 없음</a>
                <?php endif; ?>
            </nav>
        </aside>
        <!-- Content Area -->
        <section class="resource-content">
            <?php
            // config.php의 $categories 변수 사용
            if (isset($categories) && !empty($categories)):
                // 현재 실행 스크립트의 디렉토리 경로 (파일 존재 여부 확인용)
                $baseDir = __DIR__;
                ?>
                <?php foreach ($categories as $catName => $catData): ?>
                    <div id="section-<?php echo md5($catName); ?>" class="section-wrapper">
                        <div class="section-header"
                            style="margin-bottom: 25px; border-bottom: 2px solid rgba(255,255,255,0.1); padding-bottom: 15px;">
                            <h2 class="section-title"
                                style="font-size: 1.8rem; margin: 0; display: flex; align-items: center; gap: 12px; color: var(--text-primary);">
                                <span style="font-size:1.5rem;">📂</span>
                                <?php echo htmlspecialchars($catName); ?>
                            </h2>
                        </div>
                        <?php if (isset($catData['subcategories'])): ?>
                            <div class="subcategory-grid"
                                style="display: grid; grid-template-columns: repeat(auto-fit, minmax(280px, 1fr)); gap: 25px;">
                                <?php foreach ($catData['subcategories'] as $subName => $links): ?>
                                    <div class="subcategory-group"
                                        style="background: rgba(255,255,255,0.4); border-radius: 12px; padding: 20px; border: 1px solid rgba(255,255,255,0.3);">
                                        <h3
                                            style="font-size: 1.1rem; color: var(--primary-color); margin-bottom: 15px; padding-left: 5px; font-weight: 700; display: flex; align-items: center; gap:8px;">
                                            <span
                                                style="width:6px; height:6px; background:var(--primary-color); border-radius:50%; display:inline-block;"></span>
                                            <?php echo htmlspecialchars($subName); ?>
                                        </h3>
                                        <div class="compact-list" style="display: flex; flex-direction: column; gap: 8px;">
                                            <!-- 1. Static Config Links -->
                                            <?php foreach ($links as $link): ?>
                                                <?php
                                                // 스마트 링크 로직
                                                $targetUrl = trim($link['url']);
                                                $finalUrl = $targetUrl;
                                                $isExternal = (strpos($targetUrl, 'http') === 0);
                                                if (!$isExternal) {
                                                    $pathOnly = strtok($targetUrl, '?');
                                                    $checkPath = ltrim($pathOnly, '/');
                                                    if (!file_exists($baseDir . '/' . $checkPath)) {
                                                        $finalUrl = 'coming-soon.php?feature=' . urlencode($link['name']);
                                                    }
                                                }
                                                // 권한 체크 로직
                                                $requiredRole = $link['role'] ?? 'associate';
                                                // 등급 레벨 정의
                                                $roleHierarchy = [
                                                    'associate' => 0,
                                                    'user' => 1,
                                                    'premium' => 2,
                                                    'staff' => 3,
                                                    'admin' => 4
                                                ];
                                                // 현재 사용자 레벨 확인
                                                $currentUserRole = $_SESSION['role'] ?? 'associate';
                                                // 로그인하지 않은 경우 (Guest)
                                                if (!isset($_SESSION['user_id'])) {
                                                    // 비로그인 사용자는 associate 등급조차 볼 수 없게 할 것인지?
                                                    // 일단 associate 등급이 '방문자'도 포함한다고 가정할 수도 있으나,
                                                    // 명시적으로 role이 associate 이상이면 로그인 필요 메시지를 띄우거나 숨길 수 있음.
                                                    // 여기서는 associate 등급은 '방문자/간보기'이므로 보여주되, 기능 접근 시 login 필요.
                                                    // 하지만 만약 일반회원('user') 이상만 보여야 하는 링크라면 숨겨야 함.
                                                    $currentUserLevel = -1; // Guest
                                                } else {
                                                    $currentUserLevel = $roleHierarchy[$currentUserRole] ?? 0;
                                                }
                                                $requiredLevel = $roleHierarchy[$requiredRole] ?? 0;
                                                // 등급 미달 시:
                                                // 1. 링크를 아예 숨긴다 (User request implies "볼 수 있게" which might mean visibility)
                                                // 2. 보이되 흐리게 처리하거나 클릭 시 업그레이드 유도
                                                // 여기서는 깔끔하게 숨기거나, 혹은 'LOCK' 아이콘을 표시하는 방법이 있음.
                                                // 사용자가 "각 링크나 파일에 회원권한도 드롭다운 형식으로 설정할 수 있으면 좋겠다"라고 했고,
                                                // 보통 이런 기능은 접근 제어를 의미함.
                                                // 편의상 아예 숨기도록 처리. (But showing locked items incentivizes upgrade).
                            
                                                // 잠금 모드로 표시하도록 결정 (사용자 유입 유도)
                                                $isLocked = ($currentUserLevel < $requiredLevel);
                                                if ($isLocked) {
                                                    // 등급 한글 명칭 매핑
                                                    $roleNames = [
                                                        'associate' => '준회원',
                                                        'user' => '일반회원',
                                                        'premium' => '우수회원',
                                                        'staff' => '부관리자',
                                                        'admin' => '관리자'
                                                    ];
                                                    $reqRoleName = $roleNames[$requiredRole] ?? $requiredRole;
                                                    // 잠금 상태일 때: 클릭 시 confirm 창을 띄워 멤버십 안내 페이지로 유도
                                                    $alertMsg = "이 기능은 \\'{$reqRoleName}\\' 등급 이상만 사용할 수 있습니다.\\n등급 혜택을 확인하시겠습니까?";
                                                    $finalUrl = "javascript:if(confirm('{$alertMsg}')) { location.href='pages/membership.php'; }";
                                                }
                                                ?>
                                                <a href="<?php echo htmlspecialchars($finalUrl); ?>" <?php echo ($isExternal && !$isLocked) ? 'target="_blank"' : ''; ?>
                                                    class="compact-card <?php echo $isLocked ? 'locked-item' : ''; ?>"
                                                    style="display: flex; align-items: center; padding: 10px 12px; background: rgba(255, 255, 255, 0.7); border-radius: 8px; text-decoration: none; transition: all 0.2s; border: 1px solid transparent;">
                                                    <div style="flex: 1; min-width: 0;">
                                                        <div style="display: flex; align-items: center; gap: 8px;">
                                                            <span style="font-size: 0.9rem; color: var(--text-primary); font-weight: 500;">
                                                                <?php echo htmlspecialchars($link['name']); ?>
                                                            </span>
                                                        </div>
                                                        <?php if (!empty($link['desc'])): ?>
                                                            <div
                                                                style="color: var(--text-tertiary); font-size: 0.8rem; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; margin-top: 2px; padding-left: 2px;">
                                                                <?php echo htmlspecialchars($link['desc']); ?>
                                                            </div>
                                                        <?php endif; ?>
                                                    </div>
                                                    <?php if ($isExternal): ?>
                                                        <span style="font-size: 0.8rem; opacity: 0.5;">↗</span>
                                                    <?php else: ?>
                                                        <span style="font-size: 0.8rem; opacity: 0.5;">›</span>
                                                    <?php endif; ?>
                                                </a>
                                            <?php endforeach; ?>
                                            <!-- 2. Dynamic DB Resources -->
                                            <?php
                                            // 현재 카테고리 키 생성 (Main > Sub)
                                            $currentCatKey = $catName . ' > ' . $subName;
                                            // DB 리소스 중 이 카테고리에 해당하는 것 필터링
                                            $matchedResources = array_filter($resources, function ($r) use ($currentCatKey) {
                                                return $r['category'] === $currentCatKey;
                                            });
                                            foreach ($matchedResources as $dbRes):
                                                // 파일 다운로드 링크 로직
                                                // 1. resource_files 테이블 조회
                                                $dbResFiles = [];
                                                if ($pdo) {
                                                    try {
                                                        $stmtF = $pdo->prepare("SELECT * FROM resource_files WHERE resource_id = ?");
                                                        $stmtF->execute([$dbRes['id']]);
                                                        $dbResFiles = $stmtF->fetchAll(PDO::FETCH_ASSOC);
                                                    } catch (Exception $e) {
                                                    }
                                                }
                                                // 2. Legacy fallback
                                                if (empty($dbResFiles) && !empty($dbRes['file_path'])) {
                                                    $dbResFiles[] = [
                                                        'file_path' => $dbRes['file_path'],
                                                        'file_name' => basename($dbRes['file_path'])
                                                    ];
                                                }
                                                // 다운로드 링크 결정 (첫번째 파일 기준 혹은 상세 페이지?)
                                                // 여기서는 '바로 다운로드' 혹은 '외부 링크' 제공
                                                // 파일이 있으면 첫번째 파일 다운로드, 없으면 링크로 이동
                                                $primaryUrl = '#';
                                                $isDownload = false;
                                                if (!empty($dbResFiles)) {
                                                    $primaryUrl = $dbResFiles[0]['file_path'];
                                                    $isDownload = true;
                                                } elseif (!empty($dbRes['link'])) {
                                                    $primaryUrl = $dbRes['link'];
                                                }
                                                // 권한 체크 로직 (DB 리소스)
                            
                                                // 1. 필요한 설정 값 정의 (상단 반복문에서 copy)
                                                $requiredRole = $dbRes['role'] ?? 'associate';
                                                $roleHierarchy = [
                                                    'associate' => 0,
                                                    'user' => 1,
                                                    'premium' => 2,
                                                    'staff' => 3,
                                                    'admin' => 4
                                                ];
                                                $currentUserRole = $_SESSION['role'] ?? 'associate';
                                                if (!isset($_SESSION['user_id'])) {
                                                    $currentUserLevel = -1;
                                                } else {
                                                    $currentUserLevel = $roleHierarchy[$currentUserRole] ?? 0;
                                                }
                                                $requiredLevel = $roleHierarchy[$requiredRole] ?? 0;
                                                $isLocked = ($currentUserLevel < $requiredLevel);
                                                if ($isLocked) {
                                                    $roleNames = [
                                                        'associate' => '준회원',
                                                        'user' => '일반회원',
                                                        'premium' => '우수회원',
                                                        'staff' => '부관리자',
                                                        'admin' => '관리자'
                                                    ];
                                                    $reqRoleName = $roleNames[$requiredRole] ?? $requiredRole;
                                                    $alertMsg = "이 기능은 \\'{$reqRoleName}\\' 등급 이상만 사용할 수 있습니다.\\n등급 혜택을 확인하시겠습니까?";
                                                    $primaryUrl = "javascript:if(confirm('{$alertMsg}')) { location.href='pages/membership.php'; }";
                                                }
                                                ?>
                                                <a href="<?php echo htmlspecialchars($primaryUrl); ?>" <?php echo ($isDownload && !$isLocked) ? 'download' : ($isLocked ? '' : 'target="_blank"'); ?> class="compact-card <?php echo $isLocked ? 'locked-item' : ''; ?>"
                                                    style="display: flex; align-items: center; padding: 10px 12px; background: rgba(236, 240, 241, 0.8); border-radius: 8px; text-decoration: none; transition: all 0.2s; border: 1px solid rgba(0,0,0,0.05);">
                                                    <div style="flex: 1; min-width: 0;">
                                                        <div style="display: flex; align-items: center; gap: 8px;">
                                                            <span style="font-size: 0.95rem; color: #2c3e50; font-weight: 600;">
                                                                <?php echo htmlspecialchars($dbRes['title']); ?>
                                                            </span>
                                                            <span
                                                                style="font-size: 0.7rem; background: #3498db; color: white; padding: 2px 5px; border-radius: 4px;">New</span>
                                                        </div>
                                                        <div
                                                            style="color: #7f8c8d; font-size: 0.8rem; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; margin-top: 2px; padding-left: 2px;">
                                                            <?php echo htmlspecialchars($dbRes['description']); ?>
                                                        </div>
                                                    </div>
                                                    <?php if ($isDownload): ?>
                                                        <span style="font-size: 0.9rem; color: #3498db;">⬇</span>
                                                    <?php else: ?>
                                                        <span style="font-size: 0.9rem; opacity: 0.5;">↗</span>
                                                    <?php endif; ?>
                                                </a>
                                                <!-- 관리자/작성자 수정 버튼 (옵션) -->
                                                <?php
                                                $isMyRes = ($isLoggedIn && $_SESSION['user_id'] == $dbRes['user_id']);
                                                $canEditRes = ($isLoggedIn && (in_array($_SESSION['role'] ?? 'user', ['admin', 'staff']) || $isMyRes));
                                                if ($canEditRes):
                                                    ?>
                                                    <div style="text-align:right; margin-top:-5px; margin-bottom:5px; padding-right:5px;">
                                                        <a href="admin/edit-resource.php?id=<?php echo $dbRes['id']; ?>"
                                                            style="font-size:0.75rem; color:#95a5a6; text-decoration:none;">[수정]</a>
                                                    </div>
                                                <?php endif; ?>
                                            <?php endforeach; ?>
                                        </div>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        <?php endif; ?>
                    </div>
                <?php endforeach; ?>
                <style>
                    .compact-card:hover {
                        background: white !important;
                        box-shadow: 0 2px 8px rgba(0, 0, 0, 0.05);
                        border-color: rgba(99, 102, 241, 0.2) !important;
                        transform: translateX(3px);
                    }
                    .locked-item {
                        opacity: 0.6;
                        background: #f5f5f5 !important;
                        cursor: not-allowed;
                    }
                    .locked-item:hover {
                        transform: none !important;
                        box-shadow: none !important;
                        border-color: transparent !important;
                    }
                    /* Smooth scrolling for anchor links */
                    html {
                        scroll-behavior: smooth;
                    }
                </style>
            <?php else: ?>
                <!-- Fallback -->
                <div class="section-header">
                    <h2 class="section-title">Quick Tools</h2>
                </div>
                <div class="tools-grid">
                    <p style="text-align: center; color: var(--text-secondary); padding: 40px;">
                        등록된 링크가 없습니다. <br>관리자 페이지에서 링크를 추가해주세요.
                    </p>
                </div>
            <?php endif; ?>
        </section>
    </div>
</main>
<script>
    // 기존 스크립트 기능 유지 또는 필요시 추가
    <?php if (!$isLoggedIn): ?>     console.log('Guest Access Mode');
    <?php endif; ?>
</script>
</body>
</html>