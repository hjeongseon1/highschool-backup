<?php
// delete-file.php - 파일 개별 삭제 처리
require_once 'auth.php'; // 세션 시작용
require_once 'config.php';

header('Content-Type: application/json');

// 로그인 체크
if (!isset($_SESSION['user_id'])) {
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit;
}

if (!isset($_GET['id'])) {
    echo json_encode(['success' => false, 'message' => 'File ID required']);
    exit;
}

$fileId = $_GET['id'];
$userId = $_SESSION['user_id'];
$userRole = $_SESSION['role'] ?? 'user';

try {
    $pdo = new PDO("mysql:host={$db_config['host']};dbname={$db_config['dbname']};charset=utf8", $db_config['username'], $db_config['password']);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

    // 파일 정보 및 소유권 확인
    // resource_files와 resources를 조인하여 resource의 user_id를 확인해야 함
    $stmt = $pdo->prepare("
        SELECT rf.*, r.user_id as owner_id 
        FROM resource_files rf 
        JOIN resources r ON rf.resource_id = r.id 
        WHERE rf.id = ?
    ");
    $stmt->execute([$fileId]);
    $file = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$file) {
        echo json_encode(['success' => false, 'message' => 'File not found']);
        exit;
    }

    // 권한 체크: 소유자이거나 관리자/스태프여야 함
    $isOwner = ($file['owner_id'] == $userId);
    $isAdmin = in_array($userRole, ['admin', 'staff']);

    if (!$isOwner && !$isAdmin) {
        echo json_encode(['success' => false, 'message' => 'Permission denied']);
        exit;
    }

    // 파일 삭제 (디스크)
    if (file_exists($file['file_path'])) {
        unlink($file['file_path']);
    }

    // DB 삭제
    $stmtDel = $pdo->prepare("DELETE FROM resource_files WHERE id = ?");
    $stmtDel->execute([$fileId]);

    echo json_encode(['success' => true]);

} catch (Exception $e) {
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}
?>