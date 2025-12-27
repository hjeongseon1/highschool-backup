<?php
// upload.php - 자료 업로드 페이지
$rel_path = '../';
require_once '../includes/header.php';
// 비회원// 로그인 확인
if (!$isLoggedIn) {
    echo "<script>alert('로그인이 필요합니다.'); location.href='../index.php';</script>";
    exit;
}
// 권한 확인 (우수회원, 부관리자, 관리자만 업로드 가능)
// 세션에 role이 없으면 'user'로 가정 (기존 회원 호환성)
$userRole = $_SESSION['role'] ?? 'user';
$allowedUploaders = ['premium', 'staff', 'admin'];
if (!in_array($userRole, $allowedUploaders)) {
    echo "<script>alert('자료 업로드는 우수회원 이상만 가능합니다.\\n관리자에게 문의해주세요.'); location.href='../index.php';</script>";
    exit;
}
// DB 설정 (기존 설정 활용)
$host = 'mysql57db.hosting.kr';
$dbname = 'hk0hwupjqi2phhjp_htmlmake';
$username_db = 'hk0hwupjqi2phhjp_hjeongseon';
$password_db = 'h4075923!!';
$message = '';
$messageType = '';
// 폼 제출 처리
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $title = trim($_POST['title']);
    $category = $_POST['category'];
    $description = trim($_POST['description']);
    $link = trim($_POST['link']);
    // 간단한 유효성 검사
    if (empty($title) || empty($category)) {
        $message = "제목과 카테고리는 필수 입력항목입니다.";
        $messageType = "error";
    } else {
        try {
            $pdo = new PDO("mysql:host=$host;dbname=$dbname;charset=utf8", $username_db, $password_db);
            $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
            // 리소스 테이블 생성 (Existing)
            $pdo->exec("CREATE TABLE IF NOT EXISTS resources (
                id INT AUTO_INCREMENT PRIMARY KEY,
                user_id INT NOT NULL,
                title VARCHAR(255) NOT NULL,
                category VARCHAR(50) NOT NULL,
                description TEXT,
                link VARCHAR(255),
                file_path VARCHAR(255) DEFAULT NULL,
                created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
            )");
            // [NEW] 파일 테이블 생성 (1:N 관계)
            $pdo->exec("CREATE TABLE IF NOT EXISTS resource_files (
                id INT AUTO_INCREMENT PRIMARY KEY,
                resource_id INT NOT NULL,
                file_path VARCHAR(255) NOT NULL,
                file_name VARCHAR(255) NOT NULL,
                created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
            )");
            // [Auto-Fix] file_name 컬럼 누락 시 추가 및 UTF-8 변환 확인
            try {
                // 1. file_name 컬럼 확인 (resource_files)
                $checkCol = $pdo->query("SHOW COLUMNS FROM resource_files LIKE 'file_name'");
                if ($checkCol->rowCount() == 0) {
                    $pdo->exec("ALTER TABLE resource_files ADD COLUMN file_name VARCHAR(255) NOT NULL AFTER file_path");
                }
                // [NEW] role 컬럼 확인 (resources)
                $checkRole = $pdo->query("SHOW COLUMNS FROM resources LIKE 'role'");
                if ($checkRole->rowCount() == 0) {
                    $pdo->exec("ALTER TABLE resources ADD COLUMN role VARCHAR(20) DEFAULT 'associate' AFTER description");
                }
                // 2. 테이블 인코딩 변환 (한글 깨짐 방지)
                // 매번 실행해도 괜찮지만, 성능을 위해 간단히 처리 (이미 utf8mb4라면 부하 없음)
                $pdo->exec("ALTER TABLE resources CONVERT TO CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
                $pdo->exec("ALTER TABLE resource_files CONVERT TO CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
            } catch (Exception $e) {
                // Ignore errors
            }
            // 리소스 정보 먼저 저장
            $userId = $_SESSION['user_id'] ?? 0;
            $role = $_POST['role'] ?? 'associate';
            $stmt = $pdo->prepare("INSERT INTO resources (title, category, link, description, user_id, role, created_at) VALUES (?, ?, ?, ?, ?, ?, NOW())");
            $stmt->execute([$title, $category, $link, $description, $userId, $role]);
            $resourceId = $pdo->lastInsertId();
            // 다중 파일 업로드 처리
            $uploadCount = 0;
            if (isset($_FILES['resource_files']) && !empty($_FILES['resource_files']['name'][0])) {
                $uploadDir = 'public_files/';
                if (!is_dir($uploadDir)) {
                    mkdir($uploadDir, 0777, true);
                }
                $files = $_FILES['resource_files'];
                $fileCount = count($files['name']);
                $stmtFile = $pdo->prepare("INSERT INTO resource_files (resource_id, file_path, file_name) VALUES (?, ?, ?)");
                for ($i = 0; $i < $fileCount; $i++) {
                    if ($files['error'][$i] === UPLOAD_ERR_OK) {
                        $originName = $files['name'][$i];
                        $fileExt = pathinfo($originName, PATHINFO_EXTENSION);
                        $uniqueName = uniqid() . '_' . time() . '_' . $i . '.' . $fileExt;
                        $destPath = $uploadDir . $uniqueName;
                        if (move_uploaded_file($files['tmp_name'][$i], $destPath)) {
                            // DB Insert
                            $stmtFile->execute([$resourceId, $destPath, $originName]);
                            $uploadCount++;
                            // [Optional] resources 테이블의 file_path에도 첫 번째 파일 경로를 넣어줌 (하위 호환성)
                            if ($uploadCount === 1) {
                                $stmtUpdate = $pdo->prepare("UPDATE resources SET file_path = ? WHERE id = ?");
                                $stmtUpdate->execute([$destPath, $resourceId]);
                            }
                        }
                    }
                }
            }
            $message = "자료가 성공적으로 등록되었습니다! (파일 " . $uploadCount . "개 업로드)";
            $messageType = "success";
        } catch (PDOException $e) {
            $message = "업로드 중 오류가 발생했습니다: " . $e->getMessage();
            $messageType = "error";
        } catch (Exception $e) {
            $message = $e->getMessage();
            $messageType = "error";
        }
    }
}
?>
<div class="container main">
    <div class="page-title-section">
        <h1 class="page-title">Upload Resource</h1>
        <p class="page-description">새로운 학습 자료나 도구를 아카이브에 등록합니다.</p>
    </div>
    <?php if ($message): ?>
        <div class="alert alert-<?php echo $messageType; ?>">
            <?php echo $message; ?>
        </div>
    <?php endif; ?>
    <div class="upload-form-container">
        <form method="POST" enctype="multipart/form-data">
            <div class="form-row">
                <div class="form-group">
                    <label class="form-label">자료 제목</label>
                    <input type="text" name="title" class="form-control" placeholder="예: HTML 기초 가이드" required>
                </div>
                <div class="form-group">
                    <label class="form-label">카테고리</label>
                    <label class="form-label">카테고리</label>
                    <select name="category" class="form-control">
                        <?php
                        // config.php의 $categories를 활용하여 세부 카테고리까지 표시
                        if (isset($categories) && !empty($categories)) {
                            foreach ($categories as $catName => $catData) {
                                // 서브카테고리가 있는 경우
                                if (isset($catData['subcategories']) && !empty($catData['subcategories'])) {
                                    echo "<optgroup label=\"" . htmlspecialchars($catName) . "\">";
                                    foreach ($catData['subcategories'] as $subName => $links) {
                                        // 값과 표시명 모두 "대분류 > 소분류" 형태로 저장
                                        $fullCatName = $catName . ' > ' . $subName;
                                        echo "<option value=\"" . htmlspecialchars($fullCatName) . "\">" . htmlspecialchars($subName) . "</option>";
                                    }
                                    echo "</optgroup>";
                                } else {
                                    // 서브카테고리가 없는 경우 대분류만 표시
                                    echo "<option value=\"" . htmlspecialchars($catName) . "\">" . htmlspecialchars($catName) . "</option>";
                                }
                            }
                        } else {
                            // 설정된 카테고리가 없을 경우 기본값
                            echo '<option value="기타">기타</option>';
                        }
                        ?>
                    </select>
                </div>
            </div>
            <div class="form-group">
                <label class="form-label">자료 설명</label>
                <textarea name="description" class="form-control" placeholder="이 자료에 대한 설명을 간단히 적어주세요."></textarea>
            </div>
            <div class="form-group">
                <label class="form-label">최소 접근 등급</label>
                <select name="role" class="form-control">
                    <option value="associate">⚪ 준회원 (모두 공개)</option>
                    <option value="user">🔵 일반회원</option>
                    <option value="premium">🟡 우수회원</option>
                    <option value="staff">🟣 부관리자</option>
                    <option value="admin">🔴 관리자</option>
                </select>
                <p style="font-size:0.8rem; color:#888; margin-top:5px;">* 설정한 등급 이상의 사용자만 이 자료를 볼 수 있습니다.</p>
            </div>
            <div class="form-row">
                <div class="form-group">
                    <label class="form-label">파일 첨부 (여러 개 선택 가능)</label>
                    <input type="file" name="resource_files[]" class="form-control" style="padding: 9px;" multiple>
                    <p style="font-size:0.8rem; color:#666; margin-top:5px;">* 드래그하여 여러 파일을 한 번에 선택할 수 있습니다.</p>
                </div>
                <div class="form-group">
                    <label class="form-label">관련 링크 (URL)</label>
                    <input type="url" name="link" class="form-control" placeholder="https://...">
                </div>
            </div>
            <div class="form-actions" style="margin-top:40px;">
                <button type="submit" class="btn btn-primary"
                    style="width:100%; padding:15px; font-size:1.1rem;">등록하기</button>
            </div>
        </form>
    </div>
</div>
</body>
</html>