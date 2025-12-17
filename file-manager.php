<?php
// file-manager.php - 파일 관리 백엔드
error_reporting(E_ALL);
ini_set('display_errors', 1);

session_start();

// 1. 세션 체크
if (!isset($_SESSION['admin_logged_in']) || $_SESSION['admin_logged_in'] !== true) {
    http_response_code(403);
    header('Content-Type: application/json');
    echo json_encode(['error' => 'Unauthorized']);
    exit;
}

$action = $_GET['action'] ?? '';
$baseDir = __DIR__;

// 2. 파일 목록
if ($action === 'list') {
    $path = $_GET['path'] ?? '';
    
    if ($path === '/' || $path === '') {
        $fullPath = $baseDir;
    } else {
        $fullPath = $baseDir . '/' . ltrim($path, '/');
    }
    
    $items = [];
    
    if (is_dir($fullPath)) {
        $files = scandir($fullPath);
        foreach ($files as $file) {
            if ($file === '.' || $file === '..') continue;
            
            $itemPath = $fullPath . '/' . $file;
            $relativePath = '/' . ltrim(str_replace($baseDir, '', $itemPath), '/');
            
            $items[] = [
                'name' => $file,
                'path' => $relativePath,
                'type' => is_dir($itemPath) ? 'folder' : 'file',
                'size' => is_file($itemPath) ? filesize($itemPath) : 0
            ];
        }
    }
    
    header('Content-Type: application/json');
    echo json_encode(['items' => $items, 'currentPath' => $path]);
    exit;
}

// 3. 파일 읽기
if ($action === 'read') {
    $path = $_GET['path'] ?? '';
    
    if (empty($path)) {
        http_response_code(400);
        header('Content-Type: application/json');
        echo json_encode(['success' => false, 'message' => '파일 경로가 필요합니다.']);
        exit;
    }
    
    $fullPath = $baseDir . '/' . ltrim($path, '/');
    
    if (!file_exists($fullPath) || !is_file($fullPath)) {
        http_response_code(404);
        header('Content-Type: application/json');
        echo json_encode(['success' => false, 'message' => '파일을 찾을 수 없습니다: ' . $path]);
        exit;
    }
    
    // 파일 읽기 (바이너리 모드)
    $content = @file_get_contents($fullPath);
    
    if ($content === false) {
        http_response_code(500);
        header('Content-Type: application/json');
        echo json_encode(['success' => false, 'message' => '파일 읽기 실패']);
        exit;
    }
    
    $fileName = basename($fullPath);
    
    header('Content-Type: application/json');
    echo json_encode([
        'success' => true,
        'content' => $content,
        'fileName' => $fileName,
        'path' => $path,
        'size' => strlen($content)
    ]);
    exit;
}

// 4. 파일 생성
if ($action === 'create') {
    $data = json_decode(file_get_contents('php://input'), true);
    $path = $data['path'] ?? '/';
    $fileName = $data['fileName'] ?? '';
    $content = $data['content'] ?? '';
    
    if (empty($fileName)) {
        header('Content-Type: application/json');
        echo json_encode(['success' => false, 'message' => '파일명이 필요합니다.']);
        exit;
    }
    
    $targetDir = $baseDir . '/' . ltrim($path, '/');
    if (!is_dir($targetDir)) {
        mkdir($targetDir, 0755, true);
    }
    
    $fullPath = $targetDir . '/' . $fileName;
    
    if (file_exists($fullPath)) {
        header('Content-Type: application/json');
        echo json_encode(['success' => false, 'message' => '파일이 이미 존재합니다.']);
        exit;
    }
    
    if (file_put_contents($fullPath, $content) !== false) {
        header('Content-Type: application/json');
        echo json_encode(['success' => true, 'message' => '파일이 생성되었습니다.']);
    } else {
        header('Content-Type: application/json');
        echo json_encode(['success' => false, 'message' => '파일 생성 실패.']);
    }
    exit;
}

// 5. 파일 수정
if ($action === 'update') {
    $data = json_decode(file_get_contents('php://input'), true);
    $path = $data['path'] ?? '';
    $content = $data['content'] ?? '';
    
    if (empty($path)) {
        header('Content-Type: application/json');
        echo json_encode(['success' => false, 'message' => '파일 경로가 필요합니다.']);
        exit;
    }
    
    $fullPath = $baseDir . '/' . ltrim($path, '/');
    
    if (!file_exists($fullPath)) {
        header('Content-Type: application/json');
        echo json_encode(['success' => false, 'message' => '파일을 찾을 수 없습니다.']);
        exit;
    }
    
    if (file_put_contents($fullPath, $content) !== false) {
        header('Content-Type: application/json');
        echo json_encode(['success' => true, 'message' => '파일이 수정되었습니다.']);
    } else {
        header('Content-Type: application/json');
        echo json_encode(['success' => false, 'message' => '파일 수정 실패.']);
    }
    exit;
}

// 6. 폴더 생성
if ($action === 'mkdir') {
    $data = json_decode(file_get_contents('php://input'), true);
    $path = $data['path'] ?? '/';
    $folderName = $data['folderName'] ?? '';
    
    if (empty($folderName)) {
        header('Content-Type: application/json');
        echo json_encode(['success' => false, 'message' => '폴더명이 필요합니다.']);
        exit;
    }
    
    $targetDir = $baseDir . '/' . ltrim($path, '/');
    $fullPath = $targetDir . '/' . $folderName;
    
    if (mkdir($fullPath, 0755, true)) {
        header('Content-Type: application/json');
        echo json_encode(['success' => true, 'message' => '폴더가 생성되었습니다.']);
    } else {
        header('Content-Type: application/json');
        echo json_encode(['success' => false, 'message' => '폴더 생성 실패.']);
    }
    exit;
}

header('Content-Type: application/json');
echo json_encode(['error' => 'Unknown action: ' . $action]);
?>