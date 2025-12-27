<?php
// admin-handler.php - 관리자 로직 처리
require_once '../includes/auth.php';
requireAuth();
$configFile = __DIR__ . '/../includes/config.php';
// 기존 설정 로드 (db_config, ai_config 등)
require $configFile;
$response = ['success' => false, 'message' => ''];
// 링크 저장 처리
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['save_links'])) {
    $newCategories = [];
    // JSON 문자열로 넘어오는 경우 디코딩 처리
    $rawCategories = $_POST['categories'];
    if (is_string($rawCategories)) {
        $filesCategories = json_decode($rawCategories, true);
    } else {
        $filesCategories = $rawCategories;
    }
    if (is_array($filesCategories)) {
        foreach ($filesCategories as $catIndex => $catData) {
            $catName = trim($catData['name'] ?? '');
            if (empty($catName))
                continue;
            $newCategories[$catName] = ['subcategories' => []];
            // 하위 카테고리 처리
            if (isset($catData['subcategories'])) {
                foreach ($catData['subcategories'] as $subIndex => $subData) {
                    $subCatName = trim($subData['name'] ?? '');
                    if (empty($subCatName))
                        continue;
                    $newCategories[$catName]['subcategories'][$subCatName] = [];
                    // 링크 처리
                    if (isset($subData['links'])) {
                        foreach ($subData['links'] as $linkData) {
                            $linkName = trim($linkData['name'] ?? '');
                            $linkUrl = trim($linkData['url'] ?? '');
                            if (!empty($linkName) && !empty($linkUrl)) {
                                $newCategories[$catName]['subcategories'][$subCatName][] = [
                                    'name' => $linkName,
                                    'url' => $linkUrl,
                                    'desc' => trim($linkData['desc'] ?? ''),
                                    'role' => trim($linkData['role'] ?? 'associate')
                                ];
                            }
                        }
                    }
                }
            }
        }
    }
    // config.php 파일 재생성 (설정 보존)
    $phpCode = "<?php\n";
    $phpCode .= "// config.php - 통합 설정 파일\n";
    $phpCode .= "// 수정일: " . date('Y-m-d H:i:s') . "\n\n";
    // 기존 DB 설정 보존
    $current_db_config = isset($db_config) ? $db_config : [];
    $phpCode .= "// 데이터베이스 설정\n";
    $phpCode .= "\$db_config = " . var_export($current_db_config, true) . ";\n\n";
    // 기존 AI 설정 보존
    $current_ai_config = isset($ai_config) ? $ai_config : [];
    $phpCode .= "// AI API 설정\n";
    $phpCode .= "\$ai_config = " . var_export($current_ai_config, true) . ";\n\n";
    $phpCode .= "// 카테고리 구조\n";
    $phpCode .= "\$categories = " . var_export($newCategories, true) . ";\n";
    $phpCode .= "?>\n";
    if (file_put_contents($configFile, $phpCode)) {
        $response['success'] = true;
        $response['message'] = '저장되었습니다!';
        // 메모리 업데이트
        $categories = $newCategories;
    } else {
        $response['message'] = '저장에 실패했습니다.';
    }
    header('Content-Type: application/json');
    echo json_encode($response);
    exit;
}
// 로그아웃 처리
if (isset($_GET['logout'])) {
    handleLogout();
}
?>