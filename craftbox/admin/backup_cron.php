<?php
// backup_cron.php
// 자동 백업 실행 스크립트
require_once __DIR__ . '/settings.php';

class AutoBackup
{
    private $backupPath;
    private $retentionDays = 30;
    private $conn;

    public function __construct($connection)
    {
        $this->conn = $connection;
        $this->backupPath = __DIR__ . '/backup/';

        if (!is_dir($this->backupPath)) {
            mkdir($this->backupPath, 0755, true);
        }
    }

    public function dailyBackup()
    {
        try {
            $timestamp = date('Y-m-d_H-i-s');
            $backupDir = $this->backupPath . $timestamp . '/';

            if (!is_dir($backupDir)) {
                mkdir($backupDir, 0755, true);
            }

            $results = [
                'database' => $this->backupDatabase($backupDir),
                'files' => $this->backupAllFiles($backupDir),
                'config' => $this->backupConfig($backupDir)
            ];

            if ($results['database'] && $results['files']) {
                $this->saveBackupMetadata($timestamp, $backupDir);
                $this->cleanOldBackups();
                return ['success' => true, 'timestamp' => $timestamp];
            }

            return ['success' => false, 'results' => $results, 'message' => 'Backup partially failed'];
        } catch (Exception $e) {
            return ['success' => false, 'message' => $e->getMessage()];
        }
    }

    private function backupDatabase($backupDir)
    {
        try {
            $filename = $backupDir . 'database_' . date('Y-m-d') . '.sql';
            return $this->phpDatabaseBackup($filename);
        } catch (Exception $e) {
            error_log('Database backup error: ' . $e->getMessage());
            return false;
        }
    }

    private function phpDatabaseBackup($filename)
    {
        try {
            $tables = [];
            $result = $this->conn->query("SHOW TABLES");

            if (!$result) {
                throw new Exception('Cannot get tables: ' . $this->conn->error);
            }

            while ($row = $result->fetch_array()) {
                $tables[] = $row[0];
            }

            $sqlDump = "-- CraftBox Database Backup\n";
            $sqlDump .= "-- Date: " . date('Y-m-d H:i:s') . "\n\n";
            $sqlDump .= "SET FOREIGN_KEY_CHECKS=0;\n\n";

            foreach ($tables as $table) {
                $result = $this->conn->query("SHOW CREATE TABLE `{$table}`");
                if (!$result)
                    continue;

                $row = $result->fetch_assoc();
                $sqlDump .= "DROP TABLE IF EXISTS `{$table}`;\n";
                $sqlDump .= $row['Create Table'] . ";\n\n";

                $result = $this->conn->query("SELECT * FROM `{$table}`");
                if ($result && $result->num_rows > 0) {
                    $sqlDump .= "INSERT INTO `{$table}` VALUES\n";
                    $rows = [];
                    while ($row = $result->fetch_assoc()) {
                        $values = array_map(function ($value) {
                            if ($value === null)
                                return 'NULL';
                            return "'" . $this->conn->real_escape_string($value) . "'";
                        }, $row);
                        $rows[] = '(' . implode(', ', $values) . ')';
                    }
                    $sqlDump .= implode(",\n", $rows) . ";\n\n";
                }
            }

            $sqlDump .= "SET FOREIGN_KEY_CHECKS=1;\n";

            $success = file_put_contents($filename, $sqlDump);
            if ($success) {
                $gz = gzopen($filename . '.gz', 'w9');
                if ($gz) {
                    gzwrite($gz, $sqlDump);
                    gzclose($gz);
                    if (file_exists($filename)) {
                        @unlink($filename);
                    }
                    return true;
                }
            }

            return false;
        } catch (Exception $e) {
            error_log('PHP Database backup error: ' . $e->getMessage());
            return false;
        }
    }

    private function backupAllFiles($backupDir)
    {
        try {
            $filename = $backupDir . 'files_' . date('Y-m-d') . '.zip';
            $rootDir = dirname(__DIR__);

            $zip = new ZipArchive();
            if ($zip->open($filename, ZipArchive::CREATE) !== TRUE) {
                return false;
            }

            // 1. public_files 폴더 백업
            if (is_dir($rootDir . '/public_files/')) {
                $files = new RecursiveIteratorIterator(
                    new RecursiveDirectoryIterator($rootDir . '/public_files/', RecursiveDirectoryIterator::SKIP_DOTS),
                    RecursiveIteratorIterator::LEAVES_ONLY
                );

                foreach ($files as $file) {
                    if (!$file->isDir()) {
                        $filePath = $file->getRealPath();
                        // Store inside zip as 'public_files/...'
                        $relativePath = 'public_files/' . substr($filePath, strlen($rootDir . '/public_files/') + 1);
                        $zip->addFile($filePath, $relativePath);
                    }
                }
            }

            // 2. 모든 PHP, HTML, CSS, JS 파일 백업 (Root)
            $extensions = ['php', 'html', 'css', 'js', 'json', 'htaccess'];
            foreach ($extensions as $ext) {
                $pattern = ($ext === 'htaccess') ? $rootDir . '/.*' : $rootDir . '/*.' . $ext;
                $files = glob($pattern);

                foreach ($files as $file) {
                    if (is_file($file) && basename($file) !== 'backup_cron.php') {
                        $zip->addFile($file, basename($file));
                    }
                }
            }

            // 3. 하위 폴더들도 백업 (backup, public_files, admin 제외 need careful handling)
            // Ideally explicit folder list or smarter exclude
            $directories = glob($rootDir . '/*', GLOB_ONLYDIR);
            foreach ($directories as $dir) {
                $dirName = basename($dir);

                // Exclude backup, public_files (already handled), and maybe others?
                if ($dirName === 'backup' || $dirName === 'public_files')
                    continue;

                // backup folder for the current operation is in admin/backup/.
                // The root backup folder... actually backup folder is now in admin/.
                // So if we scan root/admin/backup, we should exclude it.
                if ($dirName === 'admin') {
                    // Inside admin, exclude backup folder
                    // This complexity suggests we should perhaps just backup specific folders
                    // But for now, let's just backup everything except admin/backup
                }

                // Let's stick to simple logic: Backup everything else
                $files = new RecursiveIteratorIterator(
                    new RecursiveDirectoryIterator($dir, RecursiveDirectoryIterator::SKIP_DOTS),
                    RecursiveIteratorIterator::LEAVES_ONLY
                );

                foreach ($files as $file) {
                    if (!$file->isDir()) {
                        $filePath = $file->getRealPath();
                        // Ignore admin/backup files
                        if (strpos($filePath, DIRECTORY_SEPARATOR . 'backup' . DIRECTORY_SEPARATOR) !== false)
                            continue;

                        $relativePath = substr($filePath, strlen($rootDir) + 1);
                        $zip->addFile($filePath, $relativePath);
                    }
                }
            }

            return $zip->close();
        } catch (Exception $e) {
            error_log('File backup error: ' . $e->getMessage());
            return false;
        }
    }

    private function backupConfig($backupDir)
    {
        try {
            $configs = ['settings.php'];

            foreach ($configs as $config) {
                if (file_exists(__DIR__ . '/' . $config)) {
                    copy(__DIR__ . '/' . $config, $backupDir . $config);
                }
            }
            return true;
        } catch (Exception $e) {
            error_log('Config backup error: ' . $e->getMessage());
            return false;
        }
    }

    private function saveBackupMetadata($timestamp, $backupDir)
    {
        try {
            $size = $this->getDirectorySize($backupDir);
            $fileCount = $this->countFiles($backupDir);

            $stmt = $this->conn->prepare("
                INSERT INTO backups (timestamp, backup_path, size_bytes, file_count, created_at)
                VALUES (?, ?, ?, ?, NOW())
            ");

            if (!$stmt) {
                throw new Exception('Prepare failed: ' . $this->conn->error);
            }

            $stmt->bind_param('ssii', $timestamp, $backupDir, $size, $fileCount);
            $stmt->execute();
            $stmt->close();
        } catch (Exception $e) {
            error_log('Save metadata error: ' . $e->getMessage());
        }
    }

    private function cleanOldBackups()
    {
        try {
            $cutoffDate = date('Y-m-d', strtotime("-{$this->retentionDays} days"));

            $stmt = $this->conn->prepare("SELECT backup_path FROM backups WHERE DATE(created_at) < ?");
            if (!$stmt)
                return;

            $stmt->bind_param('s', $cutoffDate);
            $stmt->execute();
            $result = $stmt->get_result();

            while ($row = $result->fetch_assoc()) {
                if (is_dir($row['backup_path'])) {
                    $this->deleteDirectory($row['backup_path']);
                }
            }

            $stmt = $this->conn->prepare("DELETE FROM backups WHERE DATE(created_at) < ?");
            if ($stmt) {
                $stmt->bind_param('s', $cutoffDate);
                $stmt->execute();
            }
        } catch (Exception $e) {
            error_log('Clean old backups error: ' . $e->getMessage());
        }
    }

    private function getDirectorySize($path)
    {
        $size = 0;
        try {
            if (is_dir($path)) {
                foreach (new RecursiveIteratorIterator(new RecursiveDirectoryIterator($path, RecursiveDirectoryIterator::SKIP_DOTS)) as $file) {
                    $size += $file->getSize();
                }
            }
        } catch (Exception $e) {
            error_log('Get directory size error: ' . $e->getMessage());
        }
        return $size;
    }

    private function countFiles($path)
    {
        $count = 0;
        try {
            if (is_dir($path)) {
                foreach (new RecursiveIteratorIterator(new RecursiveDirectoryIterator($path, RecursiveDirectoryIterator::SKIP_DOTS)) as $file) {
                    if ($file->isFile())
                        $count++;
                }
            }
        } catch (Exception $e) {
            error_log('Count files error: ' . $e->getMessage());
        }
        return $count;
    }

    private function deleteDirectory($dir)
    {
        try {
            if (!is_dir($dir))
                return false;

            $files = array_diff(scandir($dir), ['.', '..']);
            foreach ($files as $file) {
                $path = $dir . '/' . $file;
                is_dir($path) ? $this->deleteDirectory($path) : @unlink($path);
            }
            return @rmdir($dir);
        } catch (Exception $e) {
            error_log('Delete directory error: ' . $e->getMessage());
            return false;
        }
    }
}

// CLI에서 실행시
if (php_sapi_name() === 'cli') {
    if (isset($conn) && $conn) {
        $backup = new AutoBackup($conn);
        $result = $backup->dailyBackup();
        echo json_encode($result) . "\n";
    } else {
        echo json_encode(['success' => false, 'message' => 'DB 연결 실패']) . "\n";
    }
}
?>