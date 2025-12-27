<?php
// api/export-subject-reports.php - 엑셀 다운로드
require_once '../includes/config.php';
session_start();

// 로그인 확인
if (!isset($_SESSION['user_id'])) {
    die("로그인이 필요합니다.");
}

$user_id = $_SESSION['user_id'];
$subject = $_GET['subject'] ?? '';

if (!$subject) {
    die("과목이 선택되지 않았습니다.");
}

// DB Connection
$host = $db_config['host'];
$dbname = $db_config['dbname'];
$username_db = $db_config['username'];
$password_db = $db_config['password'];

try {
    $pdo = new PDO("mysql:host=$host;dbname=$dbname;charset=utf8", $username_db, $password_db);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch (PDOException $e) {
    die("DB Connection Failed");
}

$generated_table = 'gasespecial_generated';
$responses_table = 'gasespecial_responses';
$students_table = 'students';

// Fetch Data
$sql = "
    SELECT 
        s.class, s.student_number, s.name,
        r.subject,
        COALESCE(g.final_text, g.generated_text) as content,
        g.created_at
    FROM $students_table s
    JOIN $responses_table r ON r.student_id = s.id
    JOIN $generated_table g ON g.response_id = r.id
    WHERE s.teacher_id = ? AND r.subject = ?
    ORDER BY s.class, s.student_number
";

$stmt = $pdo->prepare($sql);
$stmt->execute([$user_id, $subject]);
$rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Header for Excel download
$filename = "과목별세특_{$subject}_" . date('Ymd_His') . ".xls";
header('Content-Type: application/vnd.ms-excel; charset=UTF-8');
header("Content-Disposition: attachment; filename=\"$filename\"");
header('Cache-Control: max-age=0');

// UTF-8 BOM
echo "\xEF\xBB\xBF";
?>
<!DOCTYPE html>
<html>

<head>
    <meta charset="UTF-8">
    <style>
        table {
            border-collapse: collapse;
            width: 100%;
        }

        th,
        td {
            border: 1px solid #000;
            padding: 5px;
            text-align: center;
            vertical-align: middle;
        }

        th {
            background-color: #f0f0f0;
        }

        .content-cell {
            text-align: left;
            white-space: pre-wrap;
        }
    </style>
</head>

<body>
    <h3>[<?php echo htmlspecialchars($subject); ?>] 과목별 세부능력 및 특기사항</h3>
    <table>
        <thead>
            <tr>
                <th width="80">반</th>
                <th width="80">번호</th>
                <th width="100">이름</th>
                <th>과세특 내용</th>
                <th width="80">바이트(Byte)</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($rows as $row):
                $content = $row['content'];
                $len = strlen($content); // Byte length in UTF-8
                ?>
                <tr>
                    <td><?php echo htmlspecialchars($row['class']); ?></td>
                    <td><?php echo htmlspecialchars($row['student_number']); ?></td>
                    <td><?php echo htmlspecialchars($row['name']); ?></td>
                    <td class="content-cell"><?php echo htmlspecialchars($content); ?></td>
                    <td><?php echo number_format($len); ?></td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</body>

</html>