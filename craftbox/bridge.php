<?php
// bridge.php - Full Remote Agent
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
// 설정
$my_password = 'h4075923';
// 1. 키 검증 (URL 파라미터 'secret_key'로 받음)
$input_key = $_GET['secret_key'] ?? '';
if ($input_key !== $my_password) {
    http_response_code(403);
    echo json_encode(['error' => 'Invalid Key', 'received' => $input_key]);
    exit;
}
$action = $_GET['action'] ?? '';
$baseDir = $_SERVER['DOCUMENT_ROOT']; // 사이트 전체 루트 (public_html)
// Helper: 상위 경로 접근 방지 및 전체 경로 생성
function getFullPath($base, $path)
{
    $path = str_replace('..', '', $path);
    return $base . '/' . ltrim($path, '/');
}
try {
    // 1. 목록 조회
    if ($action === 'list') {
        $path = $_GET['path'] ?? '/';
        $fullPath = getFullPath($baseDir, $path);
        if (!is_dir($fullPath)) {
            echo json_encode(['items' => [], 'error' => 'Directory not found']);
            exit;
        }
        $items = [];
        foreach (scandir($fullPath) as $f) {
            if ($f == '.' || $f == '..')
                continue;
            $items[] = [
                'name' => $f,
                'path' => ltrim($path, '/') . '/' . $f,
                'type' => is_dir($fullPath . '/' . $f) ? 'folder' : 'file',
                'size' => is_file($fullPath . '/' . $f) ? filesize($fullPath . '/' . $f) : 0
            ];
        }
        // 정렬: 폴더 우선, 그 다음 이름순
        usort($items, function ($a, $b) {
            if ($a['type'] === $b['type']) {
                return strcasecmp($a['name'], $b['name']);
            }
            return $a['type'] === 'folder' ? -1 : 1;
        });
        echo json_encode(['items' => $items, 'currentPath' => $path]);
        exit;
    }
    // 2. 파일 읽기 (Code: read)
    if ($action === 'read') {
        $path = $_GET['path'] ?? '';
        $fullPath = getFullPath($baseDir, $path);
        if (!is_file($fullPath)) {
            echo json_encode(['success' => false, 'message' => 'File not found']);
            exit;
        }
        $content = file_get_contents($fullPath);
        echo json_encode([
            'success' => true,
            'content' => $content,
            'fileName' => basename($fullPath),
            'path' => $path
        ]);
        exit;
    }
    // 3. 파일 쓰기 (Code: create / update)
    if ($action === 'create' || $action === 'update') {
        // POST 데이터 읽기
        $input = json_decode(file_get_contents('php://input'), true);
        $path = $input['path'] ?? '';
        $content = $input['content'] ?? '';
        $fileName = $input['fileName'] ?? ''; // create일 때만
        $targetPath = $path;
        if ($action === 'create') {
            $targetPath = rtrim($path, '/') . '/' . $fileName;
        }
        $fullPath = getFullPath($baseDir, $targetPath);
        // 폴더 자동 생성
        $dir = dirname($fullPath);
        if (!is_dir($dir))
            mkdir($dir, 0755, true);
        if (file_put_contents($fullPath, $content) !== false) {
            echo json_encode(['success' => true, 'message' => 'Saved successfully']);
        } else {
            echo json_encode(['success' => false, 'message' => 'Save failed']);
        }
        exit;
    }
    // 4. 폴더 생성 (Code: mkdir)
    if ($action === 'mkdir') {
        $input = json_decode(file_get_contents('php://input'), true);
        $path = $input['path'] ?? '/';
        $folderName = $input['folderName'] ?? '';
        $fullPath = getFullPath($baseDir, rtrim($path, '/') . '/' . $folderName);
        if (mkdir($fullPath, 0755, true)) {
            echo json_encode(['success' => true, 'message' => 'Folder created']);
        } else {
            echo json_encode(['success' => false, 'message' => 'Failed to create folder']);
        }
        exit;
    }
    // 기본 응답
    echo json_encode(['status' => 'connected', 'message' => 'Bridge is waiting for command']);
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['error' => $e->getMessage()]);
}
?>