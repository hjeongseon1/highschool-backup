<?php
// delete-resource.php - 자료 삭제 처리
require_once 'header.php';

// 로그인 필요
if (!$isLoggedIn) {
    echo "<script>alert('로그인이 필요합니다.'); history.back();</script>";
    exit;
}

if (!isset($_GET['id'])) {
    echo "<script>alert('잘못된 접근입니다.'); history.back();</script>";
    exit;
}

$resource_id = $_GET['id'];
$currentUserRole = $_SESSION['role'] ?? 'user';
$currentUserId = $_SESSION['user_id'];

// 1. 해당 리소스 정보 가져오기 (작성자 확인용)
$stmt = $pdo->prepare("SELECT user_id, file_path FROM resources WHERE id = ?");
$stmt->execute([$resource_id]);
$resource = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$resource) {
    echo "<script>alert('존재하지 않는 자료입니다.'); history.back();</script>";
    exit;
}

// 2. 권한 확인
// - 관리자(admin/staff)는 무조건 가능
// - 우수회원(premium)은 본인 글만 가능
$isOwner = ($resource['user_id'] == $currentUserId);
$isAdminOrStaff = in_array($currentUserRole, ['admin', 'staff']);
$isPremiumOwner = ($currentUserRole === 'premium' && $isOwner);

if (!$isAdminOrStaff && !$isPremiumOwner) {
    echo "<script>alert('삭제 권한이 없습니다.'); history.back();</script>";
    exit;
}

// 3. 파일 삭제
if (!empty($resource['file_path']) && file_exists($resource['file_path'])) {
    unlink($resource['file_path']);
}

// 4. DB 삭제
$stmt = $pdo->prepare("DELETE FROM resources WHERE id = ?");
$stmt->execute([$resource_id]);

echo "<script>alert('삭제되었습니다.'); location.href='index.php';</script>";
?>