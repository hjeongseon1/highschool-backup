<?php
// api/export-behavior-reports.php
require_once '../includes/config.php';

session_start();
if (!isset($_SESSION['user_id'])) {
    die("Unauthorized");
}
$user_id = $_SESSION['user_id'];

$host = $db_config['host'];
$dbname = $db_config['dbname'];
$username_db = $db_config['username'];
$password_db = $db_config['password'];

try {
    $pdo = new PDO("mysql:host=$host;dbname=$dbname;charset=utf8", $username_db, $password_db);
} catch (PDOException $e) {
    die("DB Error");
}

$class_name = $_GET['class_name'] ?? '';
if (!$class_name)
    die("No class specified");

// Fetch Data
$stmt = $pdo->prepare("
    SELECT s.student_number, s.name, 
           r.responses, 
           g.final_text 
    FROM students s
    LEFT JOIN behavior_responses r ON s.id = r.student_id AND r.class_name = ?
    LEFT JOIN behavior_generated g ON r.id = g.response_id
    WHERE s.teacher_id = ? AND s.subject = ? 
    ORDER BY s.student_number ASC
");
// Note: We used 'subject' column in students table to store 'class_name'
$stmt->execute([$class_name, $user_id, $class_name]);
$rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Headers for Excel download
header("Content-Type: application/vnd.ms-excel; charset=utf-8");
header("Content-Disposition: attachment; filename=behavior_report_" . urlencode($class_name) . "_" . date('Ymd') . ".xls");
header("Pragma: no-cache");
header("Expires: 0");

echo "<html><head><meta charset='utf-8'></head><body>";
echo "<table border='1'>";
echo "<thead><tr>
        <th style='background:#f0f0f0;'>학번</th>
        <th style='background:#f0f0f0;'>이름</th>
        <th style='background:#f0f0f0;'>학생 응답 내용 (전체)</th>
        <th style='background:#fff9c4;'>생성된 행발 (결과)</th>
      </tr></thead><tbody>";

foreach ($rows as $r) {
    $resp_text = "";
    if ($r['responses']) {
        $json = json_decode($r['responses'], true);
        if ($json) {
            foreach ($json as $k => $v) {
                $resp_text .= "Q{$k}: $v\n";
            }
        }
    }

    echo "<tr>";
    echo "<td>" . $r['student_number'] . "</td>";
    echo "<td>" . $r['name'] . "</td>";
    echo "<td style='white-space:pre-wrap;'>" . htmlspecialchars($resp_text) . "</td>";
    echo "<td style='white-space:pre-wrap;'>" . htmlspecialchars($r['final_text'] ?? '') . "</td>";
    echo "</tr>";
}

echo "</tbody></table></body></html>";
?>