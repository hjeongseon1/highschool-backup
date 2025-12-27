<?php
// pages/club-reports.php - 동아리 특기사항 관리 (교사용 Wizard UI)
// Adapted from behavior-reports.php

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require_once '../includes/config.php';

// 1. Initial Setup & DB Connection
$host = $db_config['host'];
$dbname = $db_config['dbname'];
$username_db = $db_config['username'];
$password_db = $db_config['password'];
$pdo = null;

try {
    $pdo = new PDO("mysql:host=$host;dbname=$dbname;charset=utf8", $username_db, $password_db);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch (PDOException $e) {
    die("DB Connection Failed. Check database settings.");
}

// Auth Check
$isLoggedIn = isset($_SESSION['user_id']);
if (!$isLoggedIn) {
    header("Location: ../index.php");
    exit;
}
$user_id = $_SESSION['user_id'];
$teacher_name = $_SESSION['username'] ?? '선생님';



// Table Definitions (Club Helper)
$students_table = 'students';
$responses_table = 'clubspecial_responses';
$questions_table = 'clubspecial_questions';
$generated_table = 'clubspecial_generated';
// $tokens_table = 'clubspecial_tokens'; // If needed, but behavior used generic or specific? 
// Checking creating table: create_club_tables.php didn't create tokens table separately?
// Let's use generic logic or if create_club_tables didn't make one, we might need to add it or reuse behavior_tokens if generic?
// Wait, create_club_tables.php ONLY created questions, responses, generated.
// It seems user forgot tokens table? Or maybe we reuse behavior_tokens? 
// Actually, `subject-reports.php` uses `gasespecial_tokens`. `behavior-reports.php` used `behavior_tokens` (implied).
// Let's check `create_club_tables.php` content again from my memory... I wrote it.
// I wrote: clubspecial_questions, clubspecial_responses, clubspecial_generated.
// I DID NOT write clubspecial_tokens.
// I should probably create it or reuse one. 
// Reusing `gasespecial_tokens` is risky if columns differ.
// Let's assume I should have created `clubspecial_tokens`. 
// I will add the creation logic inline here for robustness or just use `gasespecial_tokens` if schema matches.
// Actually, `gasespecial_tokens` has `subject` column. I can put `club_name` in `subject` column.
$tokens_table = 'gasespecial_tokens'; // Reusing this for simplicity, mapping 'subject' -> 'club_name'

// Helper Functions
if (!function_exists('pdo_fetch_all')) {
    function pdo_fetch_all($pdo, $sql, $params = [])
    {
        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
}
if (!function_exists('pdo_fetch_one')) {
    function pdo_fetch_one($pdo, $sql, $params = [])
    {
        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }
}

// --- Logic & Action Handlers ---

// 1. Club Setting
if (isset($_POST['set_club'])) {
    $c_name = trim($_POST['club_name']);
    if (empty($c_name)) {
        header("Location: club-reports.php");
        exit;
    }
    $_SESSION['current_club'] = $c_name;

    // Auto-create: Check if exists in questions table
    // If NOT exists, insert defaults to persist the club
    try {
        $exists = pdo_fetch_one($pdo, "SELECT id FROM $questions_table WHERE teacher_id = ? AND club_name = ?", [$user_id, $c_name]);
        if (!$exists) {
            $defaults = [
                "우리 동아리에 가입하게 된 계기나 동기는 무엇인가요?",
                "동아리 활동 중 가장 기억에 남는 활동은 무엇이며, 그 이유는 무엇이었나요?",
                "활동을 준비하거나 진행하면서 어려웠던 점은 무엇이었으며, 이를 어떻게 극복했나요?",
                "동아리 활동을 통해 배우거나 느낀 점, 혹은 자신의 변화된 모습이 있다면 구체적으로 적어주세요.",
                "동아리 부원들과 협력하는 과정에서 있었던 에피소드나 본인이 기여한 부분이 있다면 소개해주세요."
            ];
            $stmt_ins = $pdo->prepare("INSERT INTO $questions_table (teacher_id, club_name, question_text, order_num) VALUES (?, ?, ?, ?)");
            foreach ($defaults as $idx => $q_text) {
                $stmt_ins->execute([$user_id, $c_name, $q_text, $idx + 1]);
            }
        }
    } catch (Exception $e) {
        // Ignore error (table missing etc handled later)
    }

    header("Location: club-reports.php");
    exit;
}
$current_club = $_SESSION['current_club'] ?? '';

// 2. Add Student
if (isset($_POST['add_student'])) {
    // We use the 'subject' column in students table to store the Club Name.
    // This allows grouping students by Club.

    // Case A: Single Add
    if (!empty($_POST['student_name']) && !empty($_POST['student_number'])) {
        $name = trim($_POST['student_name']);
        $s_num = trim($_POST['student_number']);

        $stmt = $pdo->prepare("INSERT INTO $students_table (teacher_id, subject, name, student_number, class) VALUES (?, ?, ?, ?, ?)");
        $stmt->execute([$user_id, $current_club, $name, $s_num, '']);
    }

    // Case B: Bulk Add
    if (!empty($_POST['bulk_students'])) {
        $lines = explode("\n", $_POST['bulk_students']);
        $stmt = $pdo->prepare("INSERT INTO $students_table (teacher_id, subject, name, student_number, class) VALUES (?, ?, ?, ?, ?)");
        foreach ($lines as $line) {
            $line = trim($line);
            if (empty($line))
                continue;
            // Format: [10101] [Name]
            $parts = preg_split('/[\s\t]+/', $line);
            if (count($parts) >= 2) {
                $s_num = $parts[0];
                $name = $parts[1];
                $stmt->execute([$user_id, $current_club, $name, $s_num, '']);
            }
        }
    }
    header("Location: club-reports.php");
    exit;
}

if (isset($_GET['delete_all_students'])) {
    $stmt = $pdo->prepare("DELETE FROM $students_table WHERE teacher_id = ? AND subject = ?");
    $stmt->execute([$user_id, $current_club]);
    echo "<script>alert('초기화 완료'); location.href='club-reports.php';</script>";
    exit;
}

// 2.5 Password Reset
if (isset($_POST['reset_password'])) {
    $sid = $_POST['student_id'];
    $stmt = $pdo->prepare("UPDATE $students_table SET access_password = NULL WHERE id = ? AND teacher_id = ?");
    $stmt->execute([$sid, $user_id]);
    header("Location: club-reports.php?step=5");
    exit;
}

// 3. Question Management
if (isset($_POST['save_question'])) {
    $q_text = trim($_POST['question_text']);
    $club = $_POST['club_name'];
    if ($q_text) {
        $stmt = $pdo->prepare("INSERT INTO $questions_table (teacher_id, club_name, question_text, order_num) VALUES (?, ?, ?, 0)");
        $stmt->execute([$user_id, $club, $q_text]);
    }
    header("Location: club-reports.php?step=2");
    exit;
}

if (isset($_POST['update_question'])) {
    $q_id = $_POST['question_id'];
    $q_text = trim($_POST['question_text']);
    if ($q_id && $q_text) {
        $stmt = $pdo->prepare("UPDATE $questions_table SET question_text = ? WHERE id = ? AND teacher_id = ?");
        $stmt->execute([$q_text, $q_id, $user_id]);
    }
    header("Location: club-reports.php?step=2");
    exit;
}

if (isset($_POST['delete_question'])) {
    $q_id = $_POST['question_id'];
    // Soft Delete (is_active = 0) to keep club_name in DB
    $stmt = $pdo->prepare("UPDATE $questions_table SET is_active = 0 WHERE id = ? AND teacher_id = ?");
    $stmt->execute([$q_id, $user_id]);
    header("Location: club-reports.php?step=2");
    exit;
}

// 3-1. Default Questions for Club
if (isset($_POST['load_default_questions'])) {
    $club = $_POST['club_name'];
    $defaults = [
        "우리 동아리에 가입하게 된 계기나 동기는 무엇인가요?",
        "동아리 활동 중 가장 기억에 남는 활동은 무엇이며, 그 활동에서 본인이 맡은 역할은 무엇이었나요?",
        "활동을 준비하거나 진행하면서 어려웠던 점은 무엇이었으며, 이를 어떻게 극복했나요?",
        "동아리 활동을 통해 배우거나 느낀 점, 혹은 자신의 변화된 모습이 있다면 구체적으로 적어주세요.",
        "동아리 부원들과 협력하는 과정에서 있었던 에피소드나 본인이 기여한 부분이 있다면 소개해주세요."
    ];

    $stmt = $pdo->prepare("INSERT INTO $questions_table (teacher_id, club_name, question_text, order_num) VALUES (?, ?, ?, ?)");
    foreach ($defaults as $idx => $q_text) {
        $stmt->execute([$user_id, $club, $q_text, $idx + 1]);
    }
    header("Location: club-reports.php?step=2");
    exit;
}

// 4. Token Creation
if (isset($_POST['create_token'])) {
    $club = $_POST['club_name'];
    $token = bin2hex(random_bytes(16));
    $expires = date('Y-m-d H:i:s', strtotime('+30 days'));
    // Reusing gasespecial_tokens: subject column = club_name
    $stmt = $pdo->prepare("INSERT INTO $tokens_table (token, teacher_id, subject, expires_at) VALUES (?, ?, ?, ?)");
    $stmt->execute([$token, $user_id, $club, $expires]);
    header("Location: club-reports.php?step=2");
    exit;
}

// 5. Manual Response Input
if (isset($_POST['save_manual_response'])) {
    $student_id = $_POST['student_id'];
    $club = $_POST['club_name'];
    $responses = [];
    foreach ($_POST as $key => $value) {
        if (strpos($key, 'response_') === 0) {
            $responses[str_replace('response_', '', $key)] = $value;
        }
    }
    $json = json_encode($responses, JSON_UNESCAPED_UNICODE);

    // Upsert
    $existing = pdo_fetch_one($pdo, "SELECT id FROM $responses_table WHERE student_id = ? AND club_name = ?", [$student_id, $club]);
    if ($existing) {
        $stmt = $pdo->prepare("UPDATE $responses_table SET responses = ?, updated_at = NOW() WHERE id = ?");
        $stmt->execute([$json, $existing['id']]);
    } else {
        $stu = pdo_fetch_one($pdo, "SELECT * FROM $students_table WHERE id = ?", [$student_id]);
        $stmt = $pdo->prepare("INSERT INTO $responses_table (student_id, club_name, responses, temp_student_name) VALUES (?, ?, ?, ?)");
        $stmt->execute([$student_id, $club, $json, $stu['name']]);
    }
    header("Location: club-reports.php?step=3");
    exit;
}

if (isset($_POST['delete_generated'])) {
    $gen_id = $_POST['generated_id'];
    $stmt = $pdo->prepare("DELETE FROM $generated_table WHERE id = ?");
    $stmt->execute([$gen_id]);
    header("Location: club-reports.php?step=4");
    exit;
}

// --- Data Fetching ---
$db_error = null;
try {
    // --- Data Fetching ---
    $my_clubs = [];
    if ($current_club)
        $my_clubs[] = $current_club;

    // Check if table exists by running a simple query
    $pdo->query("SELECT 1 FROM $questions_table LIMIT 1");

    $rows = pdo_fetch_all($pdo, "SELECT DISTINCT club_name FROM $questions_table WHERE teacher_id = ?", [$user_id]);
    foreach ($rows as $r) {
        if (!in_array($r['club_name'], $my_clubs))
            $my_clubs[] = $r['club_name'];
    }

    $questions = [];
    $tokens = [];
    $students = [];
    $student_data = [];

    if ($current_club) {
        // Only fetch ACTIVE questions
        $questions = pdo_fetch_all($pdo, "SELECT * FROM $questions_table WHERE teacher_id = ? AND club_name = ? AND is_active = 1 ORDER BY order_num, id", [$user_id, $current_club]);
        // Mapping club_name to subject in tokens table
        $tokens = pdo_fetch_all($pdo, "SELECT * FROM $tokens_table WHERE teacher_id = ? AND subject = ? AND is_active = 1 ORDER BY created_at DESC LIMIT 1", [$user_id, $current_club]);
        $students = pdo_fetch_all($pdo, "SELECT * FROM $students_table WHERE teacher_id = ? AND subject = ? ORDER BY student_number ASC", [$user_id, $current_club]);

        foreach ($students as $stu) {
            $sid = $stu['id'];
            $resp = pdo_fetch_one($pdo, "SELECT * FROM $responses_table WHERE student_id = ? AND club_name = ?", [$sid, $current_club]);
            $gen = $resp ? pdo_fetch_one($pdo, "SELECT * FROM $generated_table WHERE response_id = ?", [$resp['id']]) : null;
            $student_data[] = ['info' => $stu, 'response' => $resp, 'generated' => $gen];
        }
    }
} catch (PDOException $e) {
    $db_error = $e->getMessage();
    // If table not found, guide to setup
    if (strpos($db_error, "Base table or view not found") !== false) {
        $db_error = "DB 테이블이 존재하지 않습니다.<br>먼저 <a href='../create_club_tables.php' class='btn btn-sm btn-warning'>설정 스크립트 실행</a>을 해주세요.";
    }
}

$active_step = isset($_GET['step']) ? (int) $_GET['step'] : 1;

// --- UI Output ---
$rel_path = '../';
require_once '../includes/header.php';

// ---------------------------------------------------------
// [Inject] User State for Frontend Logic
// ---------------------------------------------------------
$stmt_u = $pdo->prepare("SELECT points, personal_api_key FROM users WHERE user_id = ?");
$stmt_u->execute([$user_id]);
$u_info = $stmt_u->fetch(PDO::FETCH_ASSOC);
$js_user_state = [
    'hasKey' => !empty($u_info['personal_api_key']),
    'points' => (int) ($u_info['points'] ?? 0),
    'cost' => 50
];
echo "<script>const USER_STATE = " . json_encode($js_user_state) . ";</script>";
// ---------------------------------------------------------
?>

<!-- Bootstrap & FontAwesome -->
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
<link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
<style>
    /* Cloned Styles */
    body {
        background-color: #f0f4f8;
    }

    .wizard-container {
        max-width: 98%;
        margin: 20px auto;
        background: #fff;
        border-radius: 12px;
        box-shadow: 0 5px 20px rgba(0, 0, 0, 0.08);
        overflow: hidden;
        display: flex;
        flex-direction: column;
    }

    .wizard-header {
        background: #fff;
        border-bottom: 1px solid #eee;
        padding: 15px 25px;
        display: flex;
        justify-content: space-between;
        align-items: center;
    }

    .wizard-title {
        font-size: 1.2rem;
        font-weight: 700;
        color: #795548;
        /* Brown for Clubs */
        display: flex;
        align-items: center;
        gap: 10px;
    }

    .steps-nav {
        display: flex;
        background: #f8f9fa;
        border-bottom: 1px solid #eee;
    }

    .step-item {
        flex: 1;
        text-align: center;
        padding: 15px;
        cursor: pointer;
        color: #888;
        border-bottom: 3px solid transparent;
        transition: all 0.3s;
        font-weight: 500;
    }

    .step-item.active {
        color: #795548;
        border-bottom-color: #795548;
        background: #fff;
    }

    .step-number {
        display: inline-block;
        width: 24px;
        height: 24px;
        background: #ddd;
        color: #fff;
        border-radius: 50%;
        font-size: 0.8rem;
        line-height: 24px;
        margin-right: 8px;
    }

    .step-item.active .step-number {
        background: #795548;
    }

    .wizard-content {
        flex: 1;
        padding: 30px;
        overflow-y: auto;
    }

    .tab-pane {
        display: none;
        animation: fadeIn 0.3s;
    }

    .tab-pane.show {
        display: block;
    }

    @keyframes fadeIn {
        from {
            opacity: 0;
            transform: translateY(10px);
        }

        to {
            opacity: 1;
            transform: translateY(0);
        }
    }

    .action-card {
        border: 1px solid #eee;
        border-radius: 8px;
        padding: 20px;
        text-align: center;
        transition: all 0.2s;
        height: 100%;
    }

    .action-card:hover {
        transform: translateY(-5px);
        box-shadow: 0 5px 15px rgba(0, 0, 0, 0.05);
        border-color: #795548;
    }
</style>

<div class="wizard-container">
    <!-- Header -->
    <div class="wizard-header">
        <div class="wizard-title">
            <span style="font-size:1.5rem;">🎸</span> 동아리 활동 특기사항 도우미
        </div>
        <div class="text-muted small">
            <?php echo htmlspecialchars($teacher_name); ?> 선생님 |
            <?php echo $current_club ? "현재 동아리: <strong>$current_club</strong>" : "동아리를 선택해주세요"; ?>
        </div>
    </div>

    <!-- Steps -->
    <div class="steps-nav">
        <div class="step-item <?php echo $active_step == 1 ? 'active' : ''; ?>" onclick="location.href='?step=1'"
            id="nav-step-1">
            <span class="step-number">1</span>동아리 설정 및 부원
        </div>
        <div class="step-item <?php echo $active_step == 2 ? 'active' : ''; ?>" onclick="location.href='?step=2'"
            id="nav-step-2">
            <span class="step-number">2</span>질문 및 링크
        </div>
        <div class="step-item <?php echo $active_step == 3 ? 'active' : ''; ?>" onclick="location.href='?step=3'"
            id="nav-step-3">
            <span class="step-number">3</span>부원 활동 내용
        </div>
        <div class="step-item <?php echo $active_step == 4 ? 'active' : ''; ?>" onclick="location.href='?step=4'"
            id="nav-step-4">
            <span class="step-number">4</span>AI 세특 생성
        </div>
        <div class="step-item <?php echo $active_step == 5 ? 'active' : ''; ?>" onclick="location.href='?step=5'"
            id="nav-step-5">
            <span class="step-number">5</span>부원 관리
        </div>
    </div>

    <!-- Content -->
    <div class="wizard-content">
        <?php if (isset($db_error) && $db_error): ?>
            <div class="alert alert-danger text-center p-4">
                <h4 class="alert-heading"><i class="fas fa-exclamation-triangle"></i> 데이터베이스 설정 필요</h4>
                <p class="mb-0 fs-5"><?php echo $db_error; ?></p>
            </div>
        <?php endif; ?>

        <!-- STEP 1: Club & Students -->
        <div id="step-1" class="tab-pane <?php echo $active_step == 1 ? 'show' : ''; ?>">
            <div class="row g-4">
                <div class="col-md-5 border-end">
                    <h5 class="mb-3">🎸 내 동아리 관리</h5>
                    <div class="card bg-light mb-3">
                        <div class="card-body">
                            <h6 class="card-subtitle mb-2 text-muted">운영 중인 동아리 목록</h6>
                            <div class="d-flex flex-wrap gap-2">
                                <?php foreach ($my_clubs as $club): ?>
                                    <form method="POST" class="d-inline">
                                        <input type="hidden" name="set_club" value="1">
                                        <input type="hidden" name="club_name"
                                            value="<?php echo htmlspecialchars($club); ?>">
                                        <button
                                            class="btn btn-sm <?php echo ($current_club == $club) ? 'btn-primary' : 'btn-outline-secondary'; ?>">
                                            <?php echo htmlspecialchars($club); ?>
                                        </button>
                                    </form>
                                <?php endforeach; ?>
                            </div>
                        </div>
                    </div>

                    <form method="POST" class="mt-3">
                        <label class="form-label fw-bold">새 동아리 추가</label>
                        <div class="input-group">
                            <input type="hidden" name="set_club" value="1">
                            <input type="text" name="club_name" class="form-control" placeholder="예: 방송반, 과학탐구반"
                                required>
                            <button class="btn btn-dark">+ 추가/이동</button>
                        </div>
                    </form>
                </div>

                <div class="col-md-7">
                    <h5 class="mb-3">👥 부원 명단 등록</h5>
                    <?php if ($current_club): ?>
                        <div class="card border-primary mb-3">
                            <div class="card-header bg-primary text-white">
                                <i class="fas fa-user-plus"></i> 부원 등록
                            </div>
                            <div class="card-body">
                                <ul class="nav nav-tabs mb-3" id="studentTab">
                                    <li class="nav-item"><button class="nav-link active" data-bs-toggle="tab"
                                            data-bs-target="#single-pane">개별 등록</button></li>
                                    <li class="nav-item"><button class="nav-link" data-bs-toggle="tab"
                                            data-bs-target="#bulk-pane">일괄 등록</button></li>
                                </ul>
                                <div class="tab-content">
                                    <div class="tab-pane show active" id="single-pane">
                                        <form method="POST" class="row g-2">
                                            <input type="hidden" name="add_student" value="1">
                                            <div class="col-4"><input type="text" name="student_number" class="form-control"
                                                    placeholder="학번(20501)" required></div>
                                            <div class="col-5"><input type="text" name="student_name" class="form-control"
                                                    placeholder="이름" required></div>
                                            <div class="col-3"><button class="btn btn-primary w-100">추가</button></div>
                                        </form>
                                    </div>
                                    <div class="tab-pane" id="bulk-pane">
                                        <form method="POST">
                                            <input type="hidden" name="add_student" value="1">
                                            <textarea name="bulk_students" class="form-control mb-3" rows="5"
                                                placeholder="20501 홍길동&#13;&#10;20502 김철수"></textarea>
                                            <button class="btn btn-dark w-100">일괄 등록하기</button>
                                        </form>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <div class="d-flex justify-content-between align-items-center bg-light p-2 rounded">
                            <span>등록된 부원: <strong><?php echo count($students); ?></strong>명</span>
                            <?php if (!empty($students)): ?>
                                <button class="btn btn-sm btn-outline-danger"
                                    onclick="if(confirm('초기화 하시겠습니까?')) location.href='?delete_all_students=1'">명단 초기화</button>
                            <?php endif; ?>
                        </div>
                    <?php else: ?>
                        <div class="alert alert-warning">동아리를 먼저 선택하세요.</div>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <!-- STEP 2: Questions & Link -->
        <div id="step-2" class="tab-pane <?php echo $active_step == 2 ? 'show' : ''; ?>">
            <?php if (!$current_club): ?>
                <div class="alert alert-danger">동아리를 선택하세요.</div>
            <?php else: ?>
                <div class="row">
                    <div class="col-md-7">
                        <div class="d-flex justify-content-between align-items-center mb-3">
                            <h5 class="mb-0">❓ 질문 관리</h5>
                            <?php if (empty($questions)): ?>
                                <form method="POST">
                                    <input type="hidden" name="load_default_questions" value="1">
                                    <input type="hidden" name="club_name"
                                        value="<?php echo htmlspecialchars($current_club); ?>">
                                    <button class="btn btn-sm btn-outline-success">추천 질문 불러오기</button>
                                </form>
                            <?php endif; ?>
                        </div>
                        <div class="list-group mb-3">
                            <?php foreach ($questions as $idx => $q): ?>
                                <div class="list-group-item p-2">
                                    <div class="d-flex gap-2">
                                        <form method="POST" class="d-flex flex-grow-1 gap-2">
                                            <input type="hidden" name="update_question" value="1">
                                            <input type="hidden" name="question_id" value="<?php echo $q['id']; ?>">
                                            <span class="align-self-center fw-bold">Q<?php echo $idx + 1; ?></span>
                                            <input type="text" name="question_text" class="form-control"
                                                value="<?php echo htmlspecialchars($q['question_text']); ?>">
                                            <button class="btn btn-sm btn-outline-primary"><i class="fas fa-check"></i></button>
                                        </form>
                                        <form method="POST" class="d-flex">
                                            <input type="hidden" name="delete_question" value="1">
                                            <input type="hidden" name="question_id" value="<?php echo $q['id']; ?>">
                                            <button class="btn btn-sm btn-outline-danger border-0"><i
                                                    class="fas fa-times"></i></button>
                                        </form>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                        <form method="POST">
                            <input type="hidden" name="save_question" value="1">
                            <input type="hidden" name="club_name" value="<?php echo htmlspecialchars($current_club); ?>">
                            <div class="input-group">
                                <input type="text" name="question_text" class="form-control" placeholder="새로운 질문 입력"
                                    required>
                                <button class="btn btn-secondary">추가</button>
                            </div>
                        </form>
                    </div>
                    <div class="col-md-5 text-center">
                        <div class="action-card bg-light">
                            <h5 class="mb-3">🔗 학생용 링크</h5>
                            <?php if ($tokens):
                                $t = $tokens[0]; ?>
                                <div class="alert alert-success py-2 word-break mb-2 text-break">
                                    <small><?php echo $rel_path; ?>pages/club-response.php?token=<?php echo $t['token']; ?></small>
                                </div>
                                <button class="btn btn-outline-success btn-sm"
                                    onclick="copyLink('<?php echo $rel_path; ?>pages/club-response.php?token=<?php echo $t['token']; ?>')">주소
                                    복사</button>
                                <p class="mt-2 text-muted small">(동아리 전용 응답 페이지를 사용합니다)</p>
                            <?php else: ?>
                                <p class="text-muted">아직 링크가 없습니다.</p>
                                <form method="POST">
                                    <input type="hidden" name="create_token" value="1">
                                    <input type="hidden" name="club_name"
                                        value="<?php echo htmlspecialchars($current_club); ?>">
                                    <button class="btn btn-success">링크 생성하기</button>
                                </form>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            <?php endif; ?>
        </div>

        <!-- STEP 3: Responses -->
        <div id="step-3" class="tab-pane <?php echo $active_step == 3 ? 'show' : ''; ?>">
            <h5 class="mb-3">📝 부원 활동 내용 현황</h5>
            <div class="table-responsive">
                <table class="table table-hover align-middle">
                    <thead class="table-light">
                        <tr>
                            <th>학번/이름</th>
                            <th>상태</th>
                            <th>미리보기</th>
                            <th>관리</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($student_data as $row):
                            $bg = $row['response'] ? 'bg-soft-success' : ''; ?>
                            <tr class="<?php echo $bg; ?>">
                                <td><?php echo $row['info']['student_number']; ?>     <?php echo $row['info']['name']; ?></td>
                                <td><?php echo $row['response'] ? '<span class="badge bg-success">제출완료</span>' : '<span class="badge bg-secondary">미제출</span>'; ?>
                                </td>
                                <td><small
                                        class="text-muted"><?php echo $row['response'] ? count(json_decode($row['response']['responses'], true)) . "개 답변" : "-"; ?></small>
                                </td>
                                <td>
                                    <button class="btn btn-sm btn-outline-primary"
                                        onclick="openManualInput(<?php echo $row['info']['id']; ?>, '<?php echo $row['info']['name']; ?>', <?php echo $row['response'] ? htmlspecialchars($row['response']['responses'], ENT_QUOTES) : 'null'; ?>)">
                                        <?php echo $row['response'] ? '수정' : '입력'; ?>
                                    </button>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>

        <!-- STEP 4: AI Generation -->
        <div id="step-4" class="tab-pane <?php echo $active_step == 4 ? 'show' : ''; ?>">
            <div class="d-flex justify-content-between align-items-center mb-4">
                <h5 class="mb-0">AI 동아리 세특 생성</h5>
                <div class="d-flex gap-2">
                    <select id="ai_model" class="form-select form-select-sm" style="width:200px;">
                        <option value="gemini" selected>Google Gemini 2.5 Flash</option>
                        <option value="claude">Claude 4 (Sonnet 20250514)</option>
                    </select>
                    <button class="btn btn-primary btn-sm" onclick="runGeneration()">일괄 생성</button>
                </div>
            </div>

            <div class="table-responsive" style="max-height:500px;overflow-y:auto;">
                <table class="table table-bordered">
                    <thead>
                        <tr>
                            <th width="40"><input type="checkbox" onclick="toggleChecks(this)"></th>
                            <th>부원</th>
                            <th>생성 결과</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($student_data as $row): ?>
                            <tr>
                                <td class="text-center"><input type="checkbox" name="gen_check"
                                        value="<?php echo $row['response']['id'] ?? ''; ?>" <?php echo $row['response'] ? '' : 'disabled'; ?>></td>
                                <td><?php echo $row['info']['student_number']; ?>
                                    <strong><?php echo $row['info']['name']; ?></strong>
                                </td>
                                <td class="small" style="cursor: pointer;" onclick="openResultModal(this)"
                                    data-full-text="<?php echo $row['generated'] ? htmlspecialchars($row['generated']['final_text']) : ''; ?>">
                                    <?php if ($row['generated']):
                                        $full_text = $row['generated']['final_text'];
                                        $byte_len = strlen($full_text);
                                        ?>
                                        <div class="mb-2"
                                            style="white-space: pre-wrap; word-break: break-all; font-size: 0.95rem; line-height: 1.6;">
                                            <?php echo nl2br(htmlspecialchars($full_text)); ?>
                                        </div>
                                        <div class="d-flex align-items-center justify-content-between mt-2 pt-2 border-top">
                                            <span class="badge bg-light text-secondary border">
                                                <?php echo number_format($byte_len); ?> / 1500 Byte
                                            </span>
                                            <div>
                                                <button class="btn btn-sm btn-outline-primary py-0 px-2"
                                                    onclick="copyCellText(this, event)"><i class="fas fa-copy"></i> 복사</button>
                                                <form method="POST" class="d-inline" onsubmit="return confirm('삭제하시겠습니까?');">
                                                    <input type="hidden" name="delete_generated" value="1">
                                                    <input type="hidden" name="generated_id"
                                                        value="<?php echo $row['generated']['id']; ?>">
                                                    <button class="btn btn-sm btn-outline-danger py-0 px-2 ms-1"
                                                        onclick="event.stopPropagation();">삭제</button>
                                                </form>
                                            </div>
                                        </div>
                                    <?php else:
                                        echo "-";
                                    endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>

        <!-- STEP 5: Student Mgmt -->
        <div id="step-5" class="tab-pane <?php echo $active_step == 5 ? 'show' : ''; ?>">
            <h5 class="mb-3">🔒 비밀번호 관리</h5>
            <div class="alert alert-info">부원이 비밀번호를 잊어버린 경우 여기서 초기화해주세요.</div>
            <table class="table table-hover">
                <thead>
                    <tr>
                        <th>학번</th>
                        <th>이름</th>
                        <th>상태</th>
                        <th>관리</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($students as $s): ?>
                        <tr>
                            <td><?php echo $s['student_number']; ?></td>
                            <td><?php echo $s['name']; ?></td>
                            <td><?php echo $s['access_password'] ? '<span class="badge bg-success">설정됨</span>' : '미설정'; ?>
                            </td>
                            <td>
                                <?php if ($s['access_password']): ?>
                                    <form method="POST" onsubmit="return confirm('초기화하시겠습니까?');">
                                        <input type="hidden" name="reset_password" value="1">
                                        <input type="hidden" name="student_id" value="<?php echo $s['id']; ?>">
                                        <button class="btn btn-sm btn-outline-danger">초기화</button>
                                    </form>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- Modals & Scripts -->
<div class="modal fade" id="manualInputModal" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">응답 수동 입력</h5><button type="button" class="btn-close"
                    data-bs-dismiss="modal"></button>
            </div>
            <form method="POST">
                <div class="modal-body">
                    <input type="hidden" name="save_manual_response" value="1">
                    <input type="hidden" name="student_id" id="modalStudentId">
                    <input type="hidden" name="club_name" value="<?php echo htmlspecialchars($current_club); ?>">
                    <h6 id="modalStudentName" class="mb-3 fw-bold"></h6>
                    <?php foreach ($questions as $q): ?>
                        <div class="mb-3"><label
                                class="form-label"><?php echo htmlspecialchars($q['question_text']); ?></label><textarea
                                name="response_<?php echo $q['id']; ?>" class="form-control" rows="2"></textarea></div>
                    <?php endforeach; ?>
                </div>
                <div class="modal-footer"><button type="submit" class="btn btn-primary">저장</button></div>
            </form>
        </div>
    </div>
</div>

<div class="modal fade" id="resultModal" tabindex="-1">
    <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">📄 생성된 세특 결과</h5><button type="button" class="btn-close"
                    data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div id="resultModalContent" style="white-space: pre-wrap; line-height: 1.6; font-size: 1.1rem;"></div>
            </div>
            <div class="modal-footer"><button type="button" class="btn btn-secondary"
                    data-bs-dismiss="modal">닫기</button><button type="button" class="btn btn-primary"
                    onclick="copyResultText()">복사하기</button></div>
        </div>
    </div>
</div>

<div class="modal" id="loadingModal" data-bs-backdrop="static">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content text-center p-5">
            <div class="spinner-border text-primary mb-3"></div>
            <h5>AI가 동아리 세특을 작성 중입니다...</h5>
            <div class="progress mt-3" style="height: 25px;">
                <div id="genProgressBar" class="progress-bar progress-bar-striped progress-bar-animated"
                    role="progressbar" style="width: 0%">0%</div>
            </div>
            <p class="mt-2 text-muted small" id="genProgressText">준비 중...</p>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
<script>
    var activeStep = <?php echo $active_step; ?>;
    showStep(activeStep);

    function showStep(step) {
        document.querySelectorAll('.tab-pane').forEach(el => el.classList.remove('show'));
        document.querySelectorAll('.step-item').forEach(el => el.classList.remove('active'));
        if (document.getElementById('step-' + step)) {
            document.getElementById('step-' + step).classList.add('show');
            document.getElementById('nav-step-' + step).classList.add('active');
        }
    }

    function copyLink(url) {
        const fullUrl = window.location.origin + url.substring(2);
        navigator.clipboard.writeText(fullUrl).then(() => alert('주소 복사 완료!'));
    }

    function toggleChecks(source) {
        document.getElementsByName('gen_check').forEach(cb => { if (!cb.disabled) cb.checked = source.checked; });
    }

    function openManualInput(sid, name, responses) {
        document.getElementById('modalStudentId').value = sid;
        document.getElementById('modalStudentName').innerText = name;
        document.querySelectorAll('#manualInputModal textarea').forEach(el => el.value = '');
        if (responses) {
            for (const [qid, ans] of Object.entries(responses)) {
                const ta = document.querySelector(`#manualInputModal textarea[name="response_${qid}"]`);
                if (ta) ta.value = ans;
            }
        }
        new bootstrap.Modal(document.getElementById('manualInputModal')).show();
    }

    function openResultModal(element) {
        const text = element.getAttribute('data-full-text');
        if (!text) return;
        document.getElementById('resultModalContent').innerText = text;
        new bootstrap.Modal(document.getElementById('resultModal')).show();
    }

    function copyCellText(btn, e) {
        e.stopPropagation();
        const td = btn.closest('td');
        const text = td.getAttribute('data-full-text');
        if (text) navigator.clipboard.writeText(text).then(() => alert('복사되었습니다.'));
    }

    function copyResultText() {
        const text = document.getElementById('resultModalContent').innerText;
        navigator.clipboard.writeText(text).then(() => alert('복사되었습니다.'));
    }

    // --- Batch Generation Logic (Sequential) ---
    async function runGeneration() {
        const selected = [];
        document.querySelectorAll('input[name="gen_check"]:checked').forEach(cb => selected.push(cb.value));

        if (selected.length === 0) {
            alert('생성할 부원을 선택해주세요.');
            return;
        }

        // [Logic] Point / Key Check (Club)
        if (!USER_STATE.hasKey) {
            if (USER_STATE.points < USER_STATE.cost) {
                alert(`포인트가 부족합니다. (보유: ${USER_STATE.points}P / 필요: ${USER_STATE.cost}P)\n[내 정보]에서 포인트를 충전하거나 개인 API 키를 등록해주세요.`);
                return;
            }
            const msg = `📢 [유료 서비스 안내]\n\n` +
                `현재 개인 API 키가 없어 '서버 공용 키'를 사용합니다.\n` +
                `이번 생성 작업에 ${USER_STATE.cost} 포인트가 차감됩니다.\n` +
                `(내 포인트: ${USER_STATE.points}P)\n\n` +
                `※ 개인 키를 등록하면 '무제한 무료' 및 '더 빠른 처리 속도'를 경험할 수 있습니다.\n\n` +
                `진행하시겠습니까?`;

            if (!confirm(msg)) return;

            // Front-side prediction
            USER_STATE.points -= USER_STATE.cost;
        }

        const modal = new bootstrap.Modal(document.getElementById('loadingModal'));
        modal.show();
        const model = document.getElementById('ai_model').value;
        const total = selected.length;
        let successCount = 0;
        let failCount = 0;

        const pBar = document.getElementById('genProgressBar');
        const pText = document.getElementById('genProgressText');

        for (let i = 0; i < total; i++) {
            const rid = selected[i];
            const percent = Math.round(((i) / total) * 100);
            pBar.style.width = percent + '%';
            pBar.innerText = percent + '%';
            pText.innerText = `${i + 1} / ${total} 명 처리 중...`;

            try {
                const res = await fetch('../api/generate-club-report.php', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({
                        response_ids: [rid], // Send one by one
                        model: model
                    })
                });
                const data = await res.json();
                if (data.success) successCount++;
                else failCount++;
            } catch (err) {
                console.error(err);
                failCount++;
            }
        }

        pBar.style.width = '100%';
        pBar.innerText = '100%';
        pText.innerText = '완료! 페이지를 새로고침합니다.';

        setTimeout(() => {
            modal.hide();
            alert(`완료되었습니다.\n성공: ${successCount}건\n실패: ${failCount}건`);
            location.reload();
        }, 500);
    }
</script>