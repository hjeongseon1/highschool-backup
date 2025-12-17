<?php
// admin-handler.php - 관리자 로직 처리
require_once 'auth.php';
requireAuth();

$configFile = __DIR__ . '/config.php';
require_once $configFile;

$response = ['success' => false, 'message' => ''];

// 링크 저장 처리
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['save_links'])) {
    $newCategories = [];
    
    if (isset($_POST['categories'])) {
        foreach ($_POST['categories'] as $catIndex => $catData) {
            $catName = trim($catData['name'] ?? '');
            if (empty($catName)) continue;
            
            $newCategories[$catName] = ['subcategories' => []];
            
            // 하위 카테고리 처리
            if (isset($catData['subcategories'])) {
                foreach ($catData['subcategories'] as $subIndex => $subData) {
                    $subCatName = trim($subData['name'] ?? '');
                    if (empty($subCatName)) continue;
                    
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
                                    'desc' => trim($linkData['desc'] ?? '')
                                ];
                            }
                        }
                    }
                }
            }
        }
    }
    
    // config.php 파일 생성
    $phpCode = "<?php\n";
    $phpCode .= "// config.php - 자동 생성된 파일\n";
    $phpCode .= "// 생성일: " . date('Y-m-d H:i:s') . "\n\n";
    $phpCode .= "// 카테고리 구조:\n";
    $phpCode .= "// 카테고리명 => [\n";
    $phpCode .= "//     'subcategories' => [\n";
    $phpCode .= "//         하위카테고리명 => [링크 배열]\n";
    $phpCode .= "//     ]\n";
    $phpCode .= "// ]\n\n";
    $phpCode .= "\$categories = " . var_export($newCategories, true) . ";\n";
    $phpCode .= "?>\n";
    
    if (file_put_contents($configFile, $phpCode)) {
        $response['success'] = true;
        $response['message'] = '저장되었습니다!';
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