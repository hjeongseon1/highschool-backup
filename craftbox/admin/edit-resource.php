<?php
// edit-resource.php - 자료 수정 페이지
// Last Updated: 2025-12-19
$rel_path = '../';
require_once '../includes/header.php';
// 로그인 필요
if (!$isLoggedIn) {
    echo "<script>alert('로그인이 필요합니다.'); location.href='../index.php';</script>";
    exit;
}
if (!isset($_GET['id'])) {
    echo "<script>alert('잘못된 접근입니다.'); location.href='../index.php';</script>";
    exit;
}
$resource_id = $_GET['id'];
$currentUserRole = $_SESSION['role'] ?? 'user';
$currentUserId = $_SESSION['user_id'];
// 리소스 정보 가져오기
$stmt = $pdo->prepare("SELECT * FROM resources WHERE id = ?");
$stmt->execute([$resource_id]);
$resource = $stmt->fetch(PDO::FETCH_ASSOC);
if (!$resource) {
    echo "<script>alert('존재하지 않는 자료입니다.'); location.href='../index.php';</script>";
    exit;
}
// 권한 확인
$isOwner = ($resource['user_id'] == $currentUserId);
$isAdminOrStaff = in_array($currentUserRole, ['admin', 'staff']);
$isPremiumOwner = ($currentUserRole === 'premium' && $isOwner);
if (!$isAdminOrStaff && !$isPremiumOwner) {
    echo "<script>alert('수정 권한이 없습니다.'); location.href='../index.php';</script>";
    exit;
}
// 수정 처리
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $title = $_POST['title'];
    $category = $_POST['category'];
    $link = $_POST['link'];
    $description = $_POST['description'];
    // [New] 다중 파일 추가 업로드 처리
    if (isset($_FILES['resource_files']) && !empty($_FILES['resource_files']['name'][0])) {
        $uploadDir = '../public_files/';
        if (!is_dir($uploadDir)) {
            mkdir($uploadDir, 0777, true);
        }
        $files = $_FILES['resource_files'];
        $count = count($files['name']);
        $stmtFile = $pdo->prepare("INSERT INTO resource_files (resource_id, file_path, file_name) VALUES (?, ?, ?)");
        for ($i = 0; $i < $count; $i++) {
            if ($files['error'][$i] === UPLOAD_ERR_OK) {
                // 한글 등 특수문자 파일명 보존을 위해 파일명 생성에 주의
                $originName = $files['name'][$i];
                $fileExt = pathinfo($originName, PATHINFO_EXTENSION);
                $uniqueName = uniqid() . '_' . time() . '_' . $i . '.' . $fileExt;
                $destPath = $uploadDir . $uniqueName;
                if (move_uploaded_file($files['tmp_name'][$i], $destPath)) {
                    // DB Insert: Store path relative to Root (remove ../ from start if present? No, file_path usually stores relative to root)
                    // The destPath is '../public_files/...'. We want 'public_files/...'.
                    $dbPath = 'public_files/' . $uniqueName;
                    $stmtFile->execute([$resource_id, $dbPath, $originName]);
                }
            }
        }
    }
    $role = $_POST['role'] ?? 'associate';
    $stmt = $pdo->prepare("UPDATE resources SET title = ?, category = ?, link = ?, description = ?, role = ? WHERE id = ?");
    $stmt->execute([$title, $category, $link, $description, $role, $resource_id]);
    echo "<script>alert('수정되었습니다.'); location.href='../index.php';</script>";
    exit;
}
// 기존 파일 목록 가져오기 (resource_files 테이블)
$attachedFiles = [];
try {
    $stmtFiles = $pdo->prepare("SELECT * FROM resource_files WHERE resource_id = ?");
    $stmtFiles->execute([$resource_id]);
    $attachedFiles = $stmtFiles->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    // 테이블이 없을 경우 무시
}
// 하위 호환성 (Legacy file_path)
if (empty($attachedFiles) && !empty($resource['file_path'])) {
    $attachedFiles[] = [
        'id' => 'legacy',
        'file_path' => $resource['file_path'],
        'file_name' => basename($resource['file_path'])
    ];
}
?>
<div class="container auth-container" style="max-width: 600px; margin-top: 50px;">
    <h2>✏️ 자료 수정</h2>
    <form method="POST" enctype="multipart/form-data">
        <div class="form-group">
            <label>제목</label>
            <input type="text" name="title" value="<?php echo htmlspecialchars($resource['title']); ?>" required>
        </div>
        <div class="form-group">
            <label>카테고리</label>
            <select name="category" required>
                <?php
                if (isset($categories) && !empty($categories)) {
                    foreach ($categories as $catName => $catData) {
                        if (isset($catData['subcategories']) && !empty($catData['subcategories'])) {
                            echo "<optgroup label=\"" . htmlspecialchars($catName) . "\">";
                            foreach ($catData['subcategories'] as $subName => $links) {
                                $fullCatName = $catName . ' > ' . $subName;
                                $selected = ($resource['category'] == $fullCatName) ? 'selected' : '';
                                echo "<option value=\"" . htmlspecialchars($fullCatName) . "\" $selected>" . htmlspecialchars($subName) . "</option>";
                            }
                            echo "</optgroup>";
                        } else {
                            $selected = ($resource['category'] == $catName) ? 'selected' : '';
                            echo "<option value=\"" . htmlspecialchars($catName) . "\" $selected>" . htmlspecialchars($catName) . "</option>";
                        }
                    }
                } else {
                    echo "<option value='기타'>기타</option>";
                }
                ?>
            </select>
        </div>
        <div class="form-group">
            <label>최소 접근 등급</label>
            <select name="role" required style="width:100%; padding: 10px; border: 1px solid #ddd; border-radius: 4px;">
                <?php
                $currentRole = $resource['role'] ?? 'associate';
                $roles = [
                    'associate' => '⚪ 준회원 (모두)',
                    'user' => '🔵 일반회원',
                    'premium' => '🟡 우수회원',
                    'staff' => '🟣 부관리자',
                    'admin' => '🔴 관리자'
                ];
                foreach ($roles as $key => $label) {
                    $selected = ($currentRole === $key) ? 'selected' : '';
                    echo "<option value=\"$key\" $selected>$label</option>";
                }
                ?>
            </select>
            <p style="font-size:0.8rem; color:#888; margin-top:5px;">* 설정한 등급 이상의 사용자만 이 자료를 볼 수 있습니다.</p>
        </div>
        <div class="form-group">
            <label>첨부 파일 관리</label>
            <?php if (!empty($attachedFiles)): ?>
                <div class="file-list" style="margin-bottom: 15px;">
                    <?php foreach ($attachedFiles as $file): ?>
                        <div class="file-item-row" id="file-row-<?php echo $file['id']; ?>"
                            style="display: flex; justify-content: space-between; align-items: center; padding: 10px; background: #f8f9fa; border: 1px solid #eee; margin-bottom: 5px; border-radius: 6px;">
                            <span style="font-size: 0.9rem; color: #333; display:flex; align-items:center; gap:5px;">
                                📄 <?php echo htmlspecialchars($file['file_name']); ?>
                            </span>
                            <?php if ($file['id'] !== 'legacy'): ?>
                                <button type="button" onclick="deleteFile(<?php echo $file['id']; ?>)"
                                    style="background: #fee; border: 1px solid #fcc; color: #d63031; padding: 4px 8px; border-radius: 4px; cursor: pointer; font-size: 0.8rem;">
                                    삭제
                                </button>
                            <?php else: ?>
                                <span style="font-size:0.8rem; color:#999; padding:4px;">(구버전 파일)</span>
                            <?php endif; ?>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
            <label class="form-label" style="font-size: 0.9rem; margin-top:5px; display:block;">추가 파일 업로드</label>
            <input type="file" name="resource_files[]" class="form-control" style="padding: 9px;" multiple>
            <p style="font-size:0.8rem; color:#666; margin-top:5px;">* 파일을 여러 개 선택하여 추가할 수 있습니다.</p>
        </div>
        <div class="form-group">
            <label>링크 (선택)</label>
            <input type="text" name="link" value="<?php echo htmlspecialchars($resource['link']); ?>">
        </div>
        <div class="form-group">
            <label>설명</label>
            <textarea name="description" rows="5"
                style="width:100%; border:1px solid #ddd; border-radius:4px; padding:10px;"><?php echo htmlspecialchars($resource['description']); ?></textarea>
        </div>
        <div class="form-actions" style="display: flex; gap: 10px;">
            <button type="submit" class="btn btn-primary" style="flex: 1; padding: 12px; font-size: 1rem;">수정
                완료</button>
            <a href="../index.php" class="btn btn-outline"
                style="flex: 1; padding: 12px; font-size: 1rem; text-align: center; text-decoration: none;">취소</a>
        </div>
    </form>
    <script>
        function deleteFile(fileId) {
            if (!confirm('정말 이 파일을 삭제하시겠습니까?')) return;
            fetch('../api/delete-file.php?id=' + fileId, {
                method: 'GET'
            })
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        const el = document.getElementById('file-row-' + fileId);
                        if (el) {
                            el.style.opacity = '0';
                            setTimeout(() => el.remove(), 300);
                        }
                    } else {
                        alert('삭제 실패: ' + data.message);
                    }
                })
                .catch(err => {
                    console.error(err);
                    alert('오류가 발생했습니다.');
                });
        }
    </script>
</div>
</body>
</html>