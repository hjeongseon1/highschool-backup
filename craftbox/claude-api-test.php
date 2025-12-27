<?php
// claude-api-test.php - 테스트 버전
error_reporting(E_ALL);
ini_set('display_errors', 1);

echo "PHP is working!<br>";

session_start();

if (!isset($_SESSION['admin_logged_in'])) {
    die('Not logged in');
}

echo "Session OK<br>";

$action = $_GET['action'] ?? '';
echo "Action: " . $action . "<br>";

if ($action === 'chat') {
    $input = file_get_contents('php://input');
    echo "Input received: " . strlen($input) . " bytes<br>";
    
    $data = json_decode($input, true);
    if ($data === null) {
        die('JSON decode error: ' . json_last_error_msg());
    }
    
    echo "JSON decoded OK<br>";
    echo "<pre>";
    print_r($data);
    echo "</pre>";
}

echo "Script completed successfully";
?>