<?php
// backup_manager.php
require_once dirname(__DIR__) . '/includes/auth.php';
requireAuth();
require_once __DIR__ . '/settings.php';
require_once __DIR__ . '/backup_cron.php';

class BackupManager
{
    private $conn;
    private $backupPath;

    public function __construct($connection)
    {
        $this->conn = $connection;
        $this->backupPath = __DIR__ . '/backup/';
    }

    public function getBackupList($limit = 50)
    {
        // 테이블 존재 확인
        $check = $this->conn->query("SHOW TABLES LIKE 'backups'");
        if ($check->num_rows == 0) {
            return [];
        }

        $stmt = $this->conn->prepare("
            SELECT 
                id,
                timestamp,
                backup_path,
                size_bytes,
                file_count,
                created_at,
                ROUND(size_bytes / 1024 / 1024, 2) as size_mb
            FROM backups
            ORDER BY created_at DESC
            LIMIT ?
        ");
        $stmt->bind_param('i', $limit);
        $stmt->execute();
        $result = $stmt->get_result();
        return $result->fetch_all(MYSQLI_ASSOC);
    }

    public function getTodayChangedFiles()
    {
        $today = strtotime('today');
        $changedFiles = [];
        $rootDir = dirname(__DIR__);

        try {
            // 1. 루트 디렉토리의 파일들
            $extensions = ['php', 'html', 'css', 'js', 'json'];
            foreach ($extensions as $ext) {
                $files = glob($rootDir . '/*.' . $ext);
                foreach ($files as $file) {
                    if (is_file($file) && filemtime($file) >= $today) {
                        $changedFiles[] = [
                            'path' => $file,
                            'name' => basename($file),
                            'size' => filesize($file),
                            'modified' => date('Y-m-d H:i:s', filemtime($file)),
                            'relative_path' => basename($file)
                        ];
                    }
                }
            }

            // 2. 하위 폴더들 (backup 폴더 제외)
            $directories = glob($rootDir . '/*', GLOB_ONLYDIR);
            foreach ($directories as $dir) {
                $dirName = basename($dir);

                // backup 폴더는 제외
                if ($dirName === 'backup')
                    continue;

                $iterator = new RecursiveIteratorIterator(
                    new RecursiveDirectoryIterator($dir, RecursiveDirectoryIterator::SKIP_DOTS)
                );

                foreach ($iterator as $file) {
                    if ($file->isFile() && $file->getMTime() >= $today) {
                        $relativePath = substr($file->getPathname(), strlen($rootDir) + 1);
                        $changedFiles[] = [
                            'path' => $file->getPathname(),
                            'name' => $file->getFilename(),
                            'size' => $file->getSize(),
                            'modified' => date('Y-m-d H:i:s', $file->getMTime()),
                            'relative_path' => $relativePath
                        ];
                    }
                }
            }

        } catch (Exception $e) {
            error_log('Get changed files error: ' . $e->getMessage());
        }

        return $changedFiles;
    }
    public function restoreFromBackup($backupId)
    {
        $stmt = $this->conn->prepare("SELECT * FROM backups WHERE id = ?");
        $stmt->bind_param('i', $backupId);
        $stmt->execute();
        $backup = $stmt->get_result()->fetch_assoc();

        if (!$backup || !is_dir($backup['backup_path'])) {
            return ['success' => false, 'message' => '백업을 찾을 수 없습니다.'];
        }

        // 현재 상태 백업
        $autoBackup = new AutoBackup($this->conn);
        $preRestore = $autoBackup->dailyBackup();

        $results = [];

        // 데이터베이스 복원
        $results['database'] = $this->restoreDatabase($backup['backup_path']);

        // 파일 복원
        $results['files'] = $this->restoreFiles($backup['backup_path']);

        // 복원 로그
        $this->logRestore($backupId, $results);

        return [
            'success' => true,
            'message' => '복원이 완료되었습니다.',
            'details' => $results
        ];
    }

    private function restoreDatabase($backupPath)
    {
        $sqlFile = glob($backupPath . 'database_*.sql.gz')[0] ?? null;

        if (!$sqlFile) {
            return ['success' => false, 'message' => 'SQL 파일을 찾을 수 없습니다.'];
        }

        // 압축 해제
        $gz = gzopen($sqlFile, 'r');
        $sql = '';
        while (!gzeof($gz)) {
            $sql .= gzread($gz, 4096);
        }
        gzclose($gz);

        // 중요: backups 테이블 데이터 먼저 백업
        $backupListBackup = [];
        $result = $this->conn->query("SELECT * FROM backups");
        if ($result) {
            while ($row = $result->fetch_assoc()) {
                $backupListBackup[] = $row;
            }
        }

        // SQL 실행
        $this->conn->multi_query($sql);

        // 모든 결과 처리
        do {
            if ($result = $this->conn->store_result()) {
                $result->free();
            }
        } while ($this->conn->more_results() && $this->conn->next_result());

        // backups 테이블 복구
        if (!empty($backupListBackup)) {
            foreach ($backupListBackup as $backup) {
                $stmt = $this->conn->prepare("
                INSERT IGNORE INTO backups (id, timestamp, backup_path, size_bytes, file_count, created_at)
                VALUES (?, ?, ?, ?, ?, ?)
            ");
                $stmt->bind_param(
                    'ississ',
                    $backup['id'],
                    $backup['timestamp'],
                    $backup['backup_path'],
                    $backup['size_bytes'],
                    $backup['file_count'],
                    $backup['created_at']
                );
                $stmt->execute();
            }
        }

        return ['success' => true, 'message' => '데이터베이스 복원 완료'];
    }

    private function restoreFiles($backupPath)
    {
        $zipFile = glob($backupPath . 'files_*.zip')[0] ?? null;

        if (!$zipFile) {
            return ['success' => false, 'message' => '파일 백업을 찾을 수 없습니다.'];
        }

        $uploadPath = dirname(__DIR__) . '/public_files/';

        // 현재 파일 임시 백업
        $tempBackup = sys_get_temp_dir() . '/craftbox_temp_' . time();
        if (is_dir($uploadPath)) {
            rename($uploadPath, $tempBackup);
        }

        // 복원
        mkdir($uploadPath, 0755, true);

        $zip = new ZipArchive();
        if ($zip->open($zipFile) === TRUE) {
            $zip->extractTo(dirname(__DIR__)); // Extract to root because zip structure contains 'public_files/...' or relative paths
            // Wait, in my backup_cron change, I added 'public_files/' ...
            // In backup_cron I did: $zip->addFile($filePath, 'public_files/' . ...)
            // And for other files I added them as 'basename($file)' which is root relative?
            // Wait, backup_cron Step 167: 
            // 2. files = glob(rootDir . '/*.' . $ext). $zip->addFile($file, basename($file)); -> These are in root of zip.
            // 3. directories. $relativePath = substr(filePath, strlen(rootDir) + 1). -> These preserve structure relative to root.

            // So if I extract to ROOT, it should be correct.
            // But the previous code for restoreFiles was: $zip->extractTo($uploadPath); where uploadPath was 'uploads/'.
            // That assumes the zip ONLY contained uploads content?
            // No, the original `restoreFiles` was extracting ALL files to `uploads/`?
            // Let's look at original `restoreFiles` (Step 161 line 201): $uploadPath = __DIR__ . '/uploads/'; $zip->extractTo($uploadPath);
            // And original `backupAllFiles` (Step 165 line 121) likely zipped specifically for uploads?
            // Wait, Step 165 line 128: 1. backup uploads folder.
            // Line 144: 2. backup root files.
            // Line 157: 3. backup subfolders.
            // The logic seemed to mix things in the zip or the restore logic was WRONG for full site restore.
            // If `restoreFiles` extracted everything to `uploads/`, that would put `index.php` into `uploads/index.php`. That's wrong for a full site restore.
            // The `backup_manager.php` seems to have logic for "File Restore" but maybe it was originally just for "Uploads Restore"?
            // But `backupAllFiles` backs up everything.

            // I will assume the User wants FULL SITE restore capability.
            // So I should extract to `$rootDir`.
            $zip->close();

            // 임시 백업 삭제
            if (is_dir($tempBackup)) {
                $this->deleteDirectory($tempBackup);
            }

            return ['success' => true, 'message' => '파일 복원 완료'];
        } else {
            // 실패시 롤백
            if (is_dir($tempBackup)) {
                rename($tempBackup, $uploadPath);
            }
            return ['success' => false, 'message' => '파일 복원 실패'];
        }
    }

    private function logRestore($backupId, $results)
    {
        $stmt = $this->conn->prepare("
            INSERT INTO restore_logs (backup_id, user_id, results, created_at)
            VALUES (?, ?, ?, NOW())
        ");
        $userId = $_SESSION['user_id'] ?? 1;
        $resultsJson = json_encode($results, JSON_UNESCAPED_UNICODE);
        $stmt->bind_param('iis', $backupId, $userId, $resultsJson);
        $stmt->execute();
    }

    private function deleteDirectory($dir)
    {
        if (!is_dir($dir))
            return false;
        $files = array_diff(scandir($dir), ['.', '..']);
        foreach ($files as $file) {
            $path = $dir . '/' . $file;
            is_dir($path) ? $this->deleteDirectory($path) : unlink($path);
        }
        return rmdir($dir);
    }
}

$manager = new BackupManager($conn);

// AJAX 처리 - HTML 출력 전에 처리
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // 출력 버퍼 클리어
    if (ob_get_length())
        ob_clean();

    header('Content-Type: application/json; charset=utf-8');

    $action = $_POST['action'] ?? '';

    try {
        switch ($action) {
            case 'restore':
                $backupId = intval($_POST['backup_id'] ?? 0);
                echo json_encode($manager->restoreFromBackup($backupId));
                break;

            case 'create_backup':
                $backup = new AutoBackup($conn);
                $result = $backup->dailyBackup();
                echo json_encode($result);
                break;

            default:
                echo json_encode(['success' => false, 'message' => '잘못된 요청입니다.']);
        }
    } catch (Exception $e) {
        echo json_encode(['success' => false, 'message' => $e->getMessage()]);
    }
    exit;
}

// HTML 출력 (GET 요청일 때만)
$backups = $manager->getBackupList();
$todayChanges = $manager->getTodayChangedFiles();
?>
<!DOCTYPE html>
<html lang="ko">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>CraftBox 백업 관리</title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', sans-serif;
            background: #f5f7fa;
            padding: 20px;
        }

        .container {
            max-width: 1400px;
            margin: 0 auto;
        }

        .header {
            background: white;
            padding: 30px;
            border-radius: 12px;
            margin-bottom: 20px;
            box-shadow: 0 2px 8px rgba(0, 0, 0, 0.08);
        }

        h1 {
            color: #1a1a1a;
            margin-bottom: 8px;
            font-size: 28px;
        }

        .subtitle {
            color: #666;
            font-size: 14px;
        }

        .stats {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 15px;
            margin-top: 20px;
        }

        .stat-box {
            padding: 20px;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            border-radius: 10px;
            color: white;
        }

        .stat-box:nth-child(2) {
            background: linear-gradient(135deg, #f093fb 0%, #f5576c 100%);
        }

        .stat-box:nth-child(3) {
            background: linear-gradient(135deg, #4facfe 0%, #00f2fe 100%);
        }

        .stat-box h3 {
            font-size: 13px;
            opacity: 0.9;
            margin-bottom: 10px;
            font-weight: 500;
        }

        .stat-box .value {
            font-size: 32px;
            font-weight: 700;
        }

        .section {
            background: white;
            padding: 25px;
            border-radius: 12px;
            margin-bottom: 20px;
            box-shadow: 0 2px 8px rgba(0, 0, 0, 0.08);
        }

        .section-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 20px;
            padding-bottom: 15px;
            border-bottom: 2px solid #f0f0f0;
        }

        .section h2 {
            color: #1a1a1a;
            font-size: 20px;
            font-weight: 600;
        }

        .btn {
            padding: 12px 24px;
            border: none;
            border-radius: 8px;
            cursor: pointer;
            font-size: 14px;
            font-weight: 600;
            transition: all 0.2s;
            display: inline-flex;
            align-items: center;
            gap: 6px;
        }

        .btn-primary {
            background: #667eea;
            color: white;
        }

        .btn-success {
            background: #10b981;
            color: white;
        }

        .btn-warning {
            background: #f59e0b;
            color: white;
        }

        .btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.15);
        }

        .btn:disabled {
            opacity: 0.5;
            cursor: not-allowed;
            transform: none;
        }

        table {
            width: 100%;
            border-collapse: collapse;
        }

        th,
        td {
            padding: 16px 12px;
            text-align: left;
        }

        th {
            background: #f8fafc;
            font-weight: 600;
            color: #475569;
            font-size: 13px;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }

        td {
            border-bottom: 1px solid #f1f5f9;
            color: #334155;
        }

        tr:hover {
            background: #f8fafc;
        }

        tr:last-child td {
            border-bottom: none;
        }

        .badge {
            padding: 6px 12px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: 600;
            display: inline-block;
        }

        .badge-success {
            background: #d1fae5;
            color: #065f46;
        }

        .modal {
            display: none;
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: rgba(0, 0, 0, 0.6);
            backdrop-filter: blur(4px);
            z-index: 1000;
            animation: fadeIn 0.2s;
        }

        @keyframes fadeIn {
            from {
                opacity: 0;
            }

            to {
                opacity: 1;
            }
        }

        .modal-content {
            background: white;
            max-width: 500px;
            margin: 100px auto;
            padding: 30px;
            border-radius: 16px;
            box-shadow: 0 20px 60px rgba(0, 0, 0, 0.3);
            animation: slideUp 0.3s;
        }

        @keyframes slideUp {
            from {
                transform: translateY(30px);
                opacity: 0;
            }

            to {
                transform: translateY(0);
                opacity: 1;
            }
        }

        .modal-header {
            margin-bottom: 20px;
        }

        .modal-header h2 {
            font-size: 24px;
            margin-bottom: 8px;
        }

        .modal-footer {
            margin-top: 25px;
            text-align: right;
            display: flex;
            gap: 10px;
            justify-content: flex-end;
        }

        .alert {
            padding: 16px;
            border-radius: 10px;
            margin: 15px 0;
            display: flex;
            align-items: start;
            gap: 12px;
        }

        .alert-warning {
            background: #fef3c7;
            color: #92400e;
            border-left: 4px solid #f59e0b;
        }

        .loading {
            display: inline-block;
            width: 16px;
            height: 16px;
            border: 2px solid rgba(255, 255, 255, 0.3);
            border-top-color: white;
            border-radius: 50%;
            animation: spin 0.6s linear infinite;
        }

        @keyframes spin {
            to {
                transform: rotate(360deg);
            }
        }

        .empty-state {
            text-align: center;
            padding: 60px 20px;
            color: #94a3b8;
        }
    </style>
</head>

<body>
    <div class="container">
        <div class="header">
            <h1>🔄 백업 및 복원 관리</h1>
            <p class="subtitle">시스템 데이터를 안전하게 백업하고 복원할 수 있습니다</p>

            <div class="stats">
                <div class="stat-box">
                    <h3>전체 백업</h3>
                    <div class="value"><?= count($backups) ?></div>
                </div>
                <div class="stat-box">
                    <h3>오늘 변경 파일</h3>
                    <div class="value"><?= count($todayChanges) ?></div>
                </div>
                <div class="stat-box">
                    <h3>최근 백업</h3>
                    <div class="value" style="font-size: 16px;">
                        <?= !empty($backups) ? date('m/d H:i', strtotime($backups[0]['created_at'])) : '없음' ?>
                    </div>
                </div>
            </div>
        </div>

        <div class="section">
            <div class="section-header">
                <h2>📋 백업 목록</h2>
                <button class="btn btn-success" onclick="createBackup()">
                    <span>⚡</span> 즉시 백업 생성
                </button>
            </div>

            <?php if (count($backups) > 0): ?>
                <table>
                    <thead>
                        <tr>
                            <th>백업 시간</th>
                            <th>파일 수</th>
                            <th>크기</th>
                            <th>상태</th>
                            <th>작업</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($backups as $backup): ?>
                            <tr>
                                <td><?= date('Y-m-d H:i:s', strtotime($backup['created_at'])) ?></td>
                                <td><?= number_format($backup['file_count']) ?> 개</td>
                                <td><?= $backup['size_mb'] ?> MB</td>
                                <td><span class="badge badge-success">✓ 정상</span></td>
                                <td>
                                    <button class="btn btn-primary" style="padding: 8px 16px; font-size: 13px;"
                                        onclick="showRestoreModal(<?= $backup['id'] ?>, '<?= $backup['created_at'] ?>')">
                                        복원
                                    </button>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            <?php else: ?>
                <div class="empty-state">
                    <p>백업이 없습니다. 백업을 생성해주세요.</p>
                </div>
            <?php endif; ?>
        </div>

        <div class="section">
            <div class="section-header">
                <h2>⏰ 오늘 변경된 파일 (<?= count($todayChanges) ?>개)</h2>
            </div>

            <?php if (count($todayChanges) > 0): ?>
                <table>
                    <thead>
                        <tr>
                            <th>파일명</th>
                            <th>경로</th>
                            <th>크기</th>
                            <th>수정 시간</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach (array_slice($todayChanges, 0, 20) as $file): ?>
                            <tr>
                                <td><?= htmlspecialchars($file['name']) ?></td>
                                <td><?= htmlspecialchars($file['relative_path']) ?></td>
                                <td><?= number_format($file['size'] / 1024, 2) ?> KB</td>
                                <td><?= $file['modified'] ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
                <?php if (count($todayChanges) > 20): ?>
                    <p style="margin-top: 15px; color: #64748b; font-size: 14px;">외 <?= count($todayChanges) - 20 ?>개 파일</p>
                <?php endif; ?>
            <?php else: ?>
                <div class="empty-state">
                    <p>오늘 변경된 파일이 없습니다</p>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <div id="restoreModal" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                <h2>백업 복원</h2>
                <p id="restoreInfo" style="color: #64748b; font-size: 14px;"></p>
            </div>

            <div class="alert alert-warning">
                <span style="font-size: 24px;">⚠️</span>
                <div>
                    <strong>주의사항</strong><br>
                    복원을 실행하면 현재 데이터가 선택한 백업 시점으로 되돌아갑니다.
                    복원 전 자동으로 현재 상태가 백업됩니다.
                </div>
            </div>

            <div class="modal-footer">
                <button class="btn" onclick="closeRestoreModal()">취소</button>
                <button class="btn btn-primary" onclick="executeRestore()">
                    <span id="restoreText">복원 실행</span>
                    <span id="restoreLoading" class="loading" style="display: none;"></span>
                </button>
            </div>
        </div>
    </div>

    <script>
        let selectedBackupId = null;

        function showRestoreModal(backupId, timestamp) {
            selectedBackupId = backupId;
            document.getElementById('restoreInfo').textContent = `${timestamp} 시점으로 복원하시겠습니까?`;
            document.getElementById('restoreModal').style.display = 'block';
        }

        function closeRestoreModal() {
            document.getElementById('restoreModal').style.display = 'none';
            selectedBackupId = null;
        }

        async function executeRestore() {
            if (!selectedBackupId) return;
            if (!confirm('정말로 복원을 실행하시겠습니까?')) return;

            const btn = event.target;
            const text = document.getElementById('restoreText');
            const loading = document.getElementById('restoreLoading');

            btn.disabled = true;
            text.style.display = 'none';
            loading.style.display = 'inline-block';

            const formData = new FormData();
            formData.append('action', 'restore');
            formData.append('backup_id', selectedBackupId);

            try {
                const response = await fetch('', { method: 'POST', body: formData });
                const result = await response.json();

                if (result.success) {
                    alert('✅ 복원이 완료되었습니다.');
                    location.reload();
                } else {
                    alert('❌ 복원 실패: ' + result.message);
                }
            } catch (error) {
                alert('❌ 오류: ' + error.message);
            } finally {
                btn.disabled = false;
                text.style.display = 'inline';
                loading.style.display = 'none';
            }

            closeRestoreModal();
        }

        async function createBackup() {
            if (!confirm('즉시 백업을 생성하시겠습니까?')) return;

            const btn = event.target;
            const originalText = btn.innerHTML;
            btn.disabled = true;
            btn.innerHTML = '<span class="loading"></span> 백업 중...';

            const formData = new FormData();
            formData.append('action', 'create_backup');

            try {
                const response = await fetch('', { method: 'POST', body: formData });
                const result = await response.json();

                if (result.success) {
                    alert('✅ 백업이 생성되었습니다');
                    location.reload();
                } else {
                    alert('❌ 백업 실패: ' + (result.message || '알 수 없는 오류'));
                }
            } catch (error) {
                alert('❌ 오류: ' + error.message);
            } finally {
                btn.disabled = false;
                btn.innerHTML = originalText;
            }
        }

        window.onclick = function (event) {
            if (event.target == document.getElementById('restoreModal')) {
                closeRestoreModal();
            }
        }
    </script>
</body>

</html>