<?php
// pages/subject-reports.php - 과목별 세부능력 및 특기사항 관리 (교사용 Wizard UI)
// 해결: 화면 백지화 방지를 위해 로직 처리를 최상단으로 이동 (HTML 출력 전 리다이렉트)
// 1. 초기 설정 및 DB 연결
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require_once '../includes/config.php';
// DB Connection (Same as header.php but executed before header.php)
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
// Auth Check (Manual check before header.php)
// Note: The original code used a global $isLoggedIn variable set by header.php.
// Here, we manually check session for user_id.
$isLoggedIn = isset($_SESSION['user_id']);
if (!$isLoggedIn) {
    header("Location: ../index.php");
    exit;
}
$user_id = $_SESSION['user_id'];
$teacher_name = $_SESSION['username'] ?? '선생님';
// 테이블 정의
$students_table = 'students';
$responses_table = 'gasespecial_responses';
$questions_table = 'gasespecial_questions';
$generated_table = 'gasespecial_generated';
$settings_table = 'gasespecial_settings';
$tokens_table = 'gasespecial_tokens';
// Debugging: Enable errors to see why 500 is happening
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);
// --- DB Helpers ---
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
// --- Logic & Action Handlers (Processed BEFORE HTML Output) ---
// 1. 과목 설정
if (isset($_POST['set_subject'])) {
    $_SESSION['current_subject'] = $_POST['subject_name'];
    header("Location: subject-reports.php");
    exit;
}
$current_subject = $_SESSION['current_subject'] ?? '';
// 1.5 DB Schema Migration (Auto-Add subject column if missing)
try {
    $check = $pdo->query("SELECT subject FROM $students_table LIMIT 1");
} catch (Exception $e) {
    // Column missing, add it
    $pdo->exec("ALTER TABLE $students_table ADD COLUMN subject VARCHAR(100) DEFAULT NULL");
}
// 2. 학생 추가 (단건 및 일괄)
if (isset($_POST['add_student'])) {
    // Case A: Single Add
    if (!empty($_POST['student_name']) && !empty($_POST['student_number'])) {
        $name = trim($_POST['student_name']);
        $s_num = trim($_POST['student_number']);
        $class = '';
        $stmt = $pdo->prepare("INSERT INTO $students_table (teacher_id, subject, name, student_number, class) VALUES (?, ?, ?, ?, ?)");
        $stmt->execute([$user_id, $current_subject, $name, $s_num, $class]);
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
                $class = '';
                $stmt->execute([$user_id, $current_subject, $name, $s_num, $class]);
            }
        }
    }
    header("Location: subject-reports.php");
    exit;
}
if (isset($_GET['delete_all_students'])) {
    $stmt = $pdo->prepare("DELETE FROM $students_table WHERE teacher_id = ? AND subject = ?");
    $stmt->execute([$user_id, $current_subject]);
    $deleted = $stmt->rowCount();
    echo "<script>
        alert('총 {$deleted}명의 학생을 명단에서 삭제했습니다.\\n(과목: " . htmlspecialchars($current_subject) . ")'); 
        location.href='subject-reports.php';
    </script>";
    exit;
}
// 2.5 학생 비밀번호 초기화 (교사 권한)
if (isset($_POST['reset_password'])) {
    $sid = $_POST['student_id'];
    $stmt = $pdo->prepare("UPDATE $students_table SET access_password = NULL WHERE id = ? AND teacher_id = ?");
    $stmt->execute([$sid, $user_id]);
    header("Location: subject-reports.php?step=5");
    exit;
}
// 3. 질문 관리 (저장/수정/삭제)
if (isset($_POST['save_question'])) {
    $q_text = trim($_POST['question_text']);
    $subject = $_POST['subject'];
    if ($q_text) {
        $stmt = $pdo->prepare("INSERT INTO $questions_table (teacher_id, subject, question_text, order_num) VALUES (?, ?, ?, 0)");
        $stmt->execute([$user_id, $subject, $q_text]);
    }
    header("Location: subject-reports.php?step=2");
    exit;
}
if (isset($_POST['update_question'])) {
    $q_id = $_POST['question_id'];
    $q_text = trim($_POST['question_text']);
    if ($q_id && $q_text) {
        $stmt = $pdo->prepare("UPDATE $questions_table SET question_text = ? WHERE id = ? AND teacher_id = ?");
        $stmt->execute([$q_text, $q_id, $user_id]);
    }
    header("Location: subject-reports.php?step=2");
    exit;
}
if (isset($_POST['delete_question'])) {
    $q_id = $_POST['question_id'];
    $stmt = $pdo->prepare("DELETE FROM $questions_table WHERE id = ? AND teacher_id = ?");
    $stmt->execute([$q_id, $user_id]);
    header("Location: subject-reports.php?step=2");
    exit;
}
// 3-1. 기본 질문 불러오기 (New)
if (isset($_POST['load_default_questions'])) {
    $subject = $_POST['subject'];
    $defaults = [
        "이 과목을 공부하면서 가장 흥미로웠던 주제나 단원은 무엇이며, 그 이유는 무엇인가요?",
        "수업 시간에 수행한 활동(발표, 토론, 프로젝트 등) 중 자신의 역할과 기여한 점을 구체적으로 적어주세요.",
        "학습 과정에서 어려움을 겪었던 부분은 무엇이며, 이를 극복하기 위해 어떤 노력을 기울였나요?",
        "이 과목을 통해 새롭게 알게 된 사실이나 자신의 생각에 변화가 생긴 부분이 있다면 서술해주세요.",
        "이 과목과 관련하여 자신의 진로와 연계하여 더 탐구해보고 싶은 내용이 있나요?"
    ];
    $stmt = $pdo->prepare("INSERT INTO $questions_table (teacher_id, subject, question_text, order_num) VALUES (?, ?, ?, ?)");
    foreach ($defaults as $idx => $q_text) {
        $stmt->execute([$user_id, $subject, $q_text, $idx + 1]);
    }
    header("Location: subject-reports.php?step=2");
    exit;
}
// 4. 링크 생성
if (isset($_POST['create_token'])) {
    $subject = $_POST['subject'];
    $token = bin2hex(random_bytes(16));
    $expires = date('Y-m-d H:i:s', strtotime('+7 days'));
    $stmt = $pdo->prepare("INSERT INTO $tokens_table (token, teacher_id, subject, expires_at) VALUES (?, ?, ?, ?)");
    $stmt->execute([$token, $user_id, $subject, $expires]);
    header("Location: subject-reports.php?step=2");
    exit;
}
// 5. 수동 입력
if (isset($_POST['save_manual_response'])) {
    $student_id = $_POST['student_id'];
    $subject = $_POST['subject'];
    $responses = [];
    foreach ($_POST as $key => $value) {
        if (strpos($key, 'response_') === 0) {
            $responses[str_replace('response_', '', $key)] = $value;
        }
    }
    $json = json_encode($responses, JSON_UNESCAPED_UNICODE);
    // Upsert
    $existing = pdo_fetch_one($pdo, "SELECT id FROM $responses_table WHERE student_id = ? AND subject = ?", [$student_id, $subject]);
    if ($existing) {
        $stmt = $pdo->prepare("UPDATE $responses_table SET responses = ?, updated_at = NOW() WHERE id = ?");
        $stmt->execute([$json, $existing['id']]);
    } else {
        $stu = pdo_fetch_one($pdo, "SELECT * FROM $students_table WHERE id = ?", [$student_id]);
        $stmt = $pdo->prepare("INSERT INTO $responses_table (student_id, subject, responses, temp_student_name) VALUES (?, ?, ?, ?)");
        $stmt->execute([$student_id, $subject, $json, $stu['name']]);
    }
    header("Location: subject-reports.php?step=3");
    exit;
}
if (isset($_POST['delete_generated'])) {
    $gen_id = $_POST['generated_id'];
    $stmt = $pdo->prepare("DELETE FROM $generated_table WHERE id = ?");
    $stmt->execute([$gen_id]);
    header("Location: subject-reports.php?step=4");
    exit;
}
// --- Data Fetching (View Data) ---
$my_subjects = [];
if ($current_subject)
    $my_subjects[] = $current_subject;
$rows = pdo_fetch_all($pdo, "SELECT DISTINCT subject FROM $questions_table WHERE teacher_id = ?", [$user_id]);
foreach ($rows as $r) {
    if (!in_array($r['subject'], $my_subjects))
        $my_subjects[] = $r['subject'];
}
$questions = [];
$tokens = [];
$students = [];
$student_data = [];
if ($current_subject) {
    $questions = pdo_fetch_all($pdo, "SELECT * FROM $questions_table WHERE teacher_id = ? AND subject = ? ORDER BY order_num, id", [$user_id, $current_subject]);
    $tokens = pdo_fetch_all($pdo, "SELECT * FROM $tokens_table WHERE teacher_id = ? AND subject = ? AND is_active = 1 ORDER BY created_at DESC LIMIT 1", [$user_id, $current_subject]);
    // ORDER BY 5-digit number naturally? String comparison "10101" vs "10102" works.
    // Order by student number (implies class order if 5 digits)
    $students = pdo_fetch_all($pdo, "SELECT * FROM $students_table WHERE teacher_id = ? AND subject = ? ORDER BY student_number ASC", [$user_id, $current_subject]);
    foreach ($students as $stu) {
        $sid = $stu['id'];
        $resp = pdo_fetch_one($pdo, "SELECT * FROM $responses_table WHERE student_id = ? AND subject = ?", [$sid, $current_subject]);
        $gen = $resp ? pdo_fetch_one($pdo, "SELECT * FROM $generated_table WHERE response_id = ?", [$resp['id']]) : null;
        $student_data[] = ['info' => $stu, 'response' => $resp, 'generated' => $gen];
    }
}
// Initial Step
$active_step = isset($_GET['step']) ? (int) $_GET['step'] : 1;
// =========================================================
// HTML OUTPUT STARTS HERE
// =========================================================
$rel_path = '../';
require_once '../includes/header.php'; // Outputs <head>, <body>, <header>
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
<!-- Import Bootstrap 5 -->
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
<link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
<style>
    /* Wizard Custom Styles */
    body {
        background-color: #f5f7fa;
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
        justify-content: flex-start;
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
        color: #333;
        display: flex;
        align-items: center;
        gap: 10px;
    }
    /* Steps Navigation */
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
        color: var(--accent-color, #2563eb);
        border-bottom-color: var(--accent-color, #2563eb);
        background: #fff;
    }
    .step-item:hover {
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
        background: var(--accent-color, #2563eb);
    }
    /* Content Area */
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
        border-color: var(--accent-color, #2563eb);
    }
    .subject-btn {
        font-size: 1rem;
        padding: 10px 20px;
        border-radius: 30px;
        border: 1px solid #ddd;
        background: white;
        margin: 5px;
        cursor: pointer;
        transition: all 0.2s;
    }
    .subject-btn.active {
        background: var(--accent-color, #2563eb);
        color: white;
        border-color: var(--accent-color, #2563eb);
    }
</style>
<div class="wizard-container">
    <!-- Header -->
    <div class="wizard-header">
        <div class="wizard-title">
            <span style="font-size:1.5rem;">🎓</span> 과목별 세특 AI 도우미
        </div>
        <div class="text-muted small">
            <?php echo htmlspecialchars($teacher_name); ?> 선생님 |
            <?php echo $current_subject ? "현재 과목: <strong>$current_subject</strong>" : "과목을 선택해주세요"; ?>
        </div>
    </div>
    <!-- Steps -->
    <div class="steps-nav">
        <div class="step-item <?php echo $active_step == 1 ? 'active' : ''; ?>" onclick="location.href='?step=1'"
            id="nav-step-1">
            <span class="step-number">1</span>기초 설정 및 학생
        </div>
        <div class="step-item <?php echo $active_step == 2 ? 'active' : ''; ?>" onclick="location.href='?step=2'"
            id="nav-step-2">
            <span class="step-number">2</span>질문 및 링크
        </div>
        <div class="step-item <?php echo $active_step == 3 ? 'active' : ''; ?>" onclick="location.href='?step=3'"
            id="nav-step-3">
            <span class="step-number">3</span>응답 관리
        </div>
        <div class="step-item <?php echo $active_step == 4 ? 'active' : ''; ?>" onclick="location.href='?step=4'"
            id="nav-step-4">
            <span class="step-number">4</span>AI 생성 및 결과
        </div>
        <div class="step-item <?php echo $active_step == 5 ? 'active' : ''; ?>" onclick="location.href='?step=5'"
            id="nav-step-5">
            <span class="step-number">5</span>학생 관리
        </div>
    </div>
    <!-- Content -->
    <div class="wizard-content">
        <!-- STEP 1: 과목 & 학생 -->
        <div id="step-1" class="tab-pane <?php echo $active_step == 1 ? 'show' : ''; ?>">
            <div class="row g-4">
                <div class="col-md-5 border-end">
                    <h5 class="mb-3">📂 내 과목 관리</h5>
                    <div class="card bg-light mb-3">
                        <div class="card-body">
                            <h6 class="card-subtitle mb-2 text-muted">운영 중인 과목 목록</h6>
                            <div class="d-flex flex-wrap gap-2">
                                <?php foreach ($my_subjects as $subj): ?>
                                    <form method="POST" class="d-inline">
                                        <input type="hidden" name="set_subject" value="1">
                                        <input type="hidden" name="subject_name"
                                            value="<?php echo htmlspecialchars($subj); ?>">
                                        <button
                                            class="btn btn-sm <?php echo ($current_subject == $subj) ? 'btn-primary' : 'btn-outline-secondary'; ?>">
                                            <?php echo htmlspecialchars($subj); ?>
                                        </button>
                                    </form>
                                <?php endforeach; ?>
                                <?php if (empty($my_subjects)): ?>
                                    <span class="text-muted small">등록된 과목이 없습니다.</span>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                    <form method="POST" class="mt-3">
                        <label class="form-label fw-bold">새 과목 추가</label>
                        <div class="input-group">
                            <input type="hidden" name="set_subject" value="1">
                            <input type="text" name="subject_name" class="form-control" placeholder="예: 국어A, 1학년수학"
                                required>
                            <button class="btn btn-dark">+ 추가/이동</button>
                        </div>
                    </form>
                </div>
                <div class="col-md-7">
                    <h5 class="mb-3">👥 학생 명단 등록</h5>
                    <?php if ($current_subject): ?>
                        <div class="card border-primary mb-3">
                            <div class="card-header bg-primary text-white">
                                <i class="fas fa-user-plus"></i> 학생 등록
                            </div>
                            <div class="card-body">
                                <!-- Tab Nav -->
                                <ul class="nav nav-tabs mb-3" id="studentTab" role="tablist">
                                    <li class="nav-item" role="presentation">
                                        <button class="nav-link active" id="single-tab" data-bs-toggle="tab"
                                            data-bs-target="#single-pane" type="button">개별 등록 (따로)</button>
                                    </li>
                                    <li class="nav-item" role="presentation">
                                        <button class="nav-link" id="bulk-tab" data-bs-toggle="tab"
                                            data-bs-target="#bulk-pane" type="button">일괄 등록 (한번에)</button>
                                    </li>
                                </ul>
                                <div class="tab-content">
                                    <!-- Single Add -->
                                    <div class="tab-pane show active" id="single-pane">
                                        <form method="POST" class="row g-2 align-items-center">
                                            <input type="hidden" name="add_student" value="1">
                                            <div class="col-4">
                                                <input type="text" name="student_number" class="form-control"
                                                    placeholder="학번(10101)" required>
                                            </div>
                                            <div class="col-5">
                                                <input type="text" name="student_name" class="form-control" placeholder="이름"
                                                    required>
                                            </div>
                                            <div class="col-3">
                                                <button class="btn btn-primary w-100">추가</button>
                                            </div>
                                            <div class="col-12 text-muted small mt-2">
                                                * 학번과 이름을 입력하고 추가 버튼을 누르세요.
                                            </div>
                                        </form>
                                    </div>
                                    <!-- Bulk Add -->
                                    <div class="tab-pane" id="bulk-pane">
                                        <form method="POST">
                                            <input type="hidden" name="add_student" value="1">
                                            <p class="small text-muted mb-2">
                                                엑셀에서 <strong>[학번] [이름]</strong>을 복사해서 붙여넣으세요.
                                            </p>
                                            <textarea name="bulk_students" class="form-control mb-3" rows="8"
                                                placeholder="10101 홍길동&#13;&#10;10102 김철수"></textarea>
                                            <button class="btn btn-dark w-100">
                                                <i class="fas fa-upload"></i> 일괄 등록하기
                                            </button>
                                        </form>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="d-flex justify-content-between align-items-center bg-light p-2 rounded">
                        <span>현재 등록된 학생: <strong><?php echo count($students); ?></strong>명</span>
                        <?php if (!empty($students)): ?>
                            <button class="btn btn-sm btn-outline-danger"
                                onclick="if(confirm('정말 삭제하시겠습니까?')) location.href='?delete_all_students=1'">명단 초기화</button>
                        <?php endif; ?>
                    </div>
                    <!-- Mini List Preview -->
                    <div class="mt-2" style="max-height: 150px; overflow-y:auto; font-size:0.9rem;">
                        <?php foreach (array_slice($students, 0, 10) as $s): ?>
                            <span class="badge bg-secondary me-1"><?php echo $s['student_number']; ?>
                                <?php echo $s['name']; ?></span>
                        <?php endforeach; ?>
                        <?php if (count($students) > 10)
                            echo "..."; ?>
                    </div>
                <?php else: ?>
                    <div class="alert alert-warning d-flex align-items-center">
                        <span style="font-size: 2rem; margin-right: 15px;">👈</span>
                        <div>
                            <strong>과목이 선택되지 않았습니다.</strong><br>
                            왼쪽에서 과목을 선택하거나 새로 추가해주세요.
                        </div>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
    <!-- STEP 2: 질문 & 링크 -->
    <div id="step-2" class="tab-pane <?php echo $active_step == 2 ? 'show' : ''; ?>">
        <?php if (!$current_subject): ?>
            <div class="alert alert-danger text-center">과목이 선택되지 않았습니다. 1단계로 돌아가세요.</div>
        <?php else: ?>
            <div class="row">
                <div class="col-md-7">
                    <div class="d-flex justify-content-between align-items-center mb-3">
                        <h5 class="mb-0">❓ 질문 관리</h5>
                        <?php if (empty($questions)): ?>
                            <form method="POST">
                                <input type="hidden" name="load_default_questions" value="1">
                                <input type="hidden" name="subject" value="<?php echo htmlspecialchars($current_subject); ?>">
                                <button class="btn btn-sm btn-outline-success">
                                    <i class="fas fa-magic"></i> 추천 질문 5개 불러오기
                                </button>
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
                                        <button class="btn btn-sm btn-outline-primary" title="저장"><i
                                                class="fas fa-check"></i></button>
                                    </form>
                                    <form method="POST" class="d-flex">
                                        <input type="hidden" name="delete_question" value="1">
                                        <input type="hidden" name="question_id" value="<?php echo $q['id']; ?>">
                                        <input type="hidden" name="subject"
                                            value="<?php echo htmlspecialchars($current_subject); ?>">
                                        <button class="btn btn-sm btn-outline-danger border-0" title="삭제"><i
                                                class="fas fa-times"></i></button>
                                    </form>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                    <form method="POST" id="questionForm">
                        <input type="hidden" name="save_question" value="1">
                        <input type="hidden" name="subject" value="<?php echo htmlspecialchars($current_subject); ?>">
                        <div class="input-group">
                            <input type="text" name="question_text" class="form-control" placeholder="새로운 질문을 입력하세요"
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
                                <small><?php echo $rel_path; ?>pages/subject-response.php?token=<?php echo $t['token']; ?></small>
                            </div>
                            <button class="btn btn-outline-success btn-sm"
                                onclick="copyLink('<?php echo $rel_path; ?>pages/subject-response.php?token=<?php echo $t['token']; ?>')">주소
                                복사</button>
                        <?php else: ?>
                            <p class="text-muted mb-3">아직 링크가 없습니다.</p>
                            <form method="POST">
                                <input type="hidden" name="create_token" value="1">
                                <input type="hidden" name="subject" value="<?php echo htmlspecialchars($current_subject); ?>">
                                <button class="btn btn-primary">링크 생성하기</button>
                            </form>
                        <?php endif; ?>
                        <p class="mt-3 small text-muted">이 링크를 학생들에게 공유하면<br>자동으로 응답이 수집됩니다.</p>
                    </div>
                </div>
            </div>
        <?php endif; ?>
    </div>
    <!-- STEP 3: 응답 관리 -->
    <div id="step-3" class="tab-pane <?php echo $active_step == 3 ? 'show' : ''; ?>">
        <h5 class="mb-3">📝 학생 응답 현황</h5>
        <div class="table-responsive">
            <table class="table table-hover align-middle">
                <thead class="table-light">
                    <tr>
                        <th>학번/이름</th>
                        <th>상태</th>
                        <th>내용 미리보기</th>
                        <th>관리</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($student_data as $row):
                        $bg = $row['response'] ? 'bg-soft-success' : '';
                        ?>
                        <tr class="<?php echo $bg; ?>">
                            <td><strong><?php echo $row['info']['student_number']; ?></strong>
                                <?php echo $row['info']['name']; ?></td>
                            <td>
                                <?php if ($row['response']): ?>
                                    <span class="badge bg-success">제출완료</span>
                                <?php else: ?>
                                    <span class="badge bg-secondary">미제출</span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <small class="text-muted">
                                    <?php
                                    if ($row['response']) {
                                        $cnt = count(json_decode($row['response']['responses'], true));
                                        echo $cnt . "개의 답변이 작성됨";
                                    } else {
                                        echo "-";
                                    }
                                    ?>
                                </small>
                            </td>
                            <td>
                                <button class="btn btn-sm btn-outline-primary"
                                    onclick="openManualInput(<?php echo $row['info']['id']; ?>, '<?php echo $row['info']['name']; ?>', <?php echo $row['response'] ? htmlspecialchars($row['response']['responses'], ENT_QUOTES) : 'null'; ?>)">
                                    <?php echo $row['response'] ? '내용 수정' : '직접 입력'; ?>
                                </button>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
    <!-- STEP 4: AI 생성 -->
    <div id="step-4" class="tab-pane <?php echo $active_step == 4 ? 'show' : ''; ?>">
        <div class="d-flex justify-content-between align-items-center mb-4">
            <h5 class="mb-0">AI 세특 생성</h5>
            <div class="d-flex align-items-center gap-2">
                <select id="ai_model" class="form-select form-select-sm" style="width: 200px;">
                    <option value="claude">Claude 3.5 Sonnet</option>
                    <option value="gemini" selected>Google Gemini 2.5 Flash</option>
                </select>
                <button class="btn btn-primary btn-sm px-3" onclick="runGeneration()">
                    일괄 생성하기
                </button>
                <a href="../api/export-subject-reports.php?subject=<?php echo urlencode($current_subject); ?>"
                    target="_blank" class="btn btn-outline-success btn-sm">
                    엑셀 저장
                </a>
            </div>
        </div>
        <div class="alert alert-light border small text-muted mb-3">
            생성할 학생을 체크하고 [일괄 생성하기] 버튼을 누르세요.
        </div>
        <div class="table-responsive" style="max-height: 500px; overflow-y:auto;">
            <table class="table table-bordered">
                <thead>
                    <tr>
                        <th width="40"><input type="checkbox" onclick="toggleChecks(this)"></th>
                        <th width="150">학생</th>
                        <th>현재 생성 결과</th>
                    </tr>
                </thead>
                <tbody>
                    <?php
                    $prev_class_prefix = '';
                    foreach ($student_data as $row):
                        $has_resp = !empty($row['response']);
                        $res_id = $row['response']['id'] ?? '';
                        $s_num = $row['info']['student_number'];
                        // Infer class: 10101 -> 101 (Class)
                        $curr_prefix = substr($s_num, 0, -2); // Cut last 2 digits (Number)
                    
                        // Show header if class changes
                        if ($prev_class_prefix != $curr_prefix):
                            $prev_class_prefix = $curr_prefix;
                            ?>
                            <tr class="table-light border-bottom">
                                <td colspan="3" class="fw-bold ps-4 text-primary">
                                    <?php echo $curr_prefix; ?> (반/학급)
                                </td>
                            </tr>
                        <?php endif; ?>
                        <tr>
                            <td class="text-center">
                                <input type="checkbox" name="gen_check" value="<?php echo $res_id; ?>" <?php echo $has_resp ? '' : 'disabled'; ?>>
                            </td>
                            <td>
                                <span
                                    class="badge bg-light text-dark border me-1"><?php echo $row['info']['student_number']; ?></span>
                                <strong><?php echo $row['info']['name']; ?></strong>
                                <?php if (!$has_resp): ?>
                                    <br><span class='badge bg-danger mt-1'>미제출</span>
                                <?php endif; ?>
                                <?php
                                // Re-submitted Logic
                                if ($has_resp && $row['generated']) {
                                    $r_time = $row['response']['updated_at'] ?? $row['response']['created_at'];
                                    $g_time = $row['generated']['created_at'];
                                    // Give 10 seconds buffer just in case
                                    if (strtotime($r_time) > strtotime($g_time) + 10) {
                                        echo '<br><span class="badge bg-warning text-dark mt-1">📝 재작성함</span>';
                                    }
                                }
                                ?>
                            </td>
                            <td class="small text-muted" style="cursor: pointer;" onclick="openResultModal(this)"
                                data-full-text="<?php echo $row['generated'] ? htmlspecialchars($row['generated']['final_text']) : ''; ?>">
                                <?php if ($row['generated']):
                                    $full_text = $row['generated']['final_text'];
                                    $byte_len = strlen($full_text);
                                    ?>
                                    <div class="mb-2"
                                        style="white-space: pre-wrap; word-break: break-all; font-size: 0.95rem; line-height: 1.6;">
                                        <?php echo htmlspecialchars($full_text); ?>
                                    </div>
                                    <div class="d-flex align-items-center justify-content-between mt-2 pt-2 border-top">
                                        <span class="badge bg-light text-secondary border">
                                            <?php echo number_format($byte_len); ?> / 1500 Byte
                                        </span>
                                        <div>
                                            <button class="btn btn-sm btn-outline-primary py-0 px-2"
                                                onclick="copyCellText(this, event)">
                                                <i class="fas fa-copy"></i> 복사
                                            </button>
                                            <form method="POST" class="d-inline"
                                                onsubmit="return confirm('정말 삭제하고 다시 생성하시겠습니까?');">
                                                <input type="hidden" name="delete_generated" value="1">
                                                <input type="hidden" name="generated_id"
                                                    value="<?php echo $row['generated']['id']; ?>">
                                                <button class="btn btn-sm btn-outline-danger py-0 px-2 ms-1"
                                                    onclick="event.stopPropagation();">
                                                    <i class="fas fa-trash"></i> 삭제
                                                </button>
                                            </form>
                                        </div>
                                    </div>
                                <?php else: ?>
                                    <span class="text-muted">-</span>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
    <!-- STEP 5: 학생 관리 (비밀번호 초기화 등) -->
    <div id="step-5" class="tab-pane <?php echo $active_step == 5 ? 'show' : ''; ?>">
        <h5 class="mb-3">🔒 학생 비밀번호 관리</h5>
        <div class="alert alert-info">
            학생들이 비밀번호를 분실했을 경우, 여기서 초기화해 줄 수 있습니다.<br>
            초기화 후에는 학생이 다시 접속하여 새 비밀번호를 설정할 수 있습니다.
        </div>
        <div class="card shadow-sm">
            <div class="card-body p-0">
                <table class="table table-hover mb-0 align-middle">
                    <thead class="table-light">
                        <tr>
                            <th>학번</th>
                            <th>이름</th>
                            <th>비밀번호 상태</th>
                            <th>관리</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php
                        // Re-fetch students to check password status
                        $s_stmt = $pdo->prepare("SELECT id, name, student_number, access_password FROM $students_table WHERE teacher_id = ? AND subject = ? ORDER BY student_number");
                        $s_stmt->execute([$user_id, $current_subject]);
                        $all_students = $s_stmt->fetchAll(PDO::FETCH_ASSOC);
                        if ($all_students):
                            foreach ($all_students as $s):
                                ?>
                                <tr>
                                    <td><?php echo $s['student_number']; ?></td>
                                    <td><?php echo $s['name']; ?></td>
                                    <td>
                                        <?php if (!empty($s['access_password'])): ?>
                                            <span class="badge bg-success"><i class="fas fa-lock"></i> 설정됨</span>
                                        <?php else: ?>
                                            <span class="badge bg-secondary">설정 안됨</span>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <?php if (!empty($s['access_password'])): ?>
                                            <form method="POST"
                                                onsubmit="return confirm('정말 <?php echo $s['name']; ?> 학생의 비밀번호를 초기화하시겠습니까?');">
                                                <input type="hidden" name="reset_password" value="1">
                                                <input type="hidden" name="student_id" value="<?php echo $s['id']; ?>">
                                                <button class="btn btn-sm btn-outline-danger">
                                                    <i class="fas fa-unlock"></i> 초기화
                                                </button>
                                            </form>
                                        <?php else: ?>
                                            <button class="btn btn-sm btn-secondary" disabled>초기화 필요 없음</button>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                            <?php endforeach; else: ?>
                            <tr>
                                <td colspan="4" class="text-center py-4">등록된 학생이 없습니다. 1단계에서 학생을 등록해주세요.</td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
</div>
<!-- Modal: Manual Input -->
<div class="modal fade" id="manualInputModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">📝 응답 수동 입력</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form method="POST">
                <div class="modal-body">
                    <input type="hidden" name="save_manual_response" value="1">
                    <input type="hidden" name="student_id" id="modalStudentId">
                    <input type="hidden" name="subject" value="<?php echo htmlspecialchars($current_subject); ?>">
                    <h6 id="modalStudentName" class="mb-3 fw-bold text-primary"></h6>
                    <?php if ($questions):
                        foreach ($questions as $q): ?>
                            <div class="mb-3">
                                <label class="form-label fw-bold"><?php echo htmlspecialchars($q['question_text']); ?></label>
                                <textarea name="response_<?php echo $q['id']; ?>" class="form-control" rows="2"></textarea>
                            </div>
                        <?php endforeach; else: ?>
                        <p>등록된 질문이 없습니다. 2단계에서 질문을 추가해주세요.</p>
                    <?php endif; ?>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">취소</button>
                    <button type="submit" class="btn btn-primary">저장</button>
                </div>
            </form>
        </div>
    </div>
</div>
<!-- Modal: Result View -->
<div class="modal fade" id="resultModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">📄 생성된 세특 결과</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div id="resultModalContent" style="white-space: pre-wrap; line-height: 1.6; font-size: 1.1rem;"></div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">닫기</button>
                <button type="button" class="btn btn-primary" onclick="copyResultText()">복사하기</button>
            </div>
        </div>
    </div>
</div>
<!-- Modal: Loading -->
<div class="modal" id="loadingModal" data-bs-backdrop="static" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content text-center p-5">
            <div class="spinner-border text-primary mb-3" role="status" style="width: 3rem; height: 3rem;"></div>
            <h5>AI가 열심히 작성 중입니다...</h5>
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
    // Wizard Logic
    var activeStep = <?php echo $active_step; ?>;
    showStep(activeStep);
    function showStep(step) {
        document.querySelectorAll('.tab-pane').forEach(el => el.classList.remove('show'));
        document.querySelectorAll('.step-item').forEach(el => el.classList.remove('active'));
        // Safety check
        const targetStep = document.getElementById('step-' + step);
        if (targetStep) {
            targetStep.classList.add('show');
            document.getElementById('nav-step-' + step).classList.add('active');
        } else {
            // Fallback to 1
            document.getElementById('step-1').classList.add('show');
            document.getElementById('nav-step-1').classList.add('active');
        }
    }
    function nextStep(step) {
        showStep(step);
    }
    // Helpers
    function copyLink(url) {
        const fullUrl = window.location.origin + url.substring(2);
        navigator.clipboard.writeText(fullUrl).then(() => alert('링크 복사 완료!'));
    }
    function toggleChecks(source) {
        document.getElementsByName('gen_check').forEach(cb => {
            if (!cb.disabled) cb.checked = source.checked;
        });
    }
    function openManualInput(sid, name, responses) {
        document.getElementById('modalStudentId').value = sid;
        document.getElementById('modalStudentName').innerText = name + ' 학생의 답변 입력';
        // Clear previous
        document.querySelectorAll('#manualInputModal textarea').forEach(el => el.value = '');
        // Bind existing responses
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
        if (text) {
            navigator.clipboard.writeText(text).then(() => alert('복사되었습니다.'));
        }
    }
    function copyResultText() {
        const text = document.getElementById('resultModalContent').innerText;
        navigator.clipboard.writeText(text).then(() => alert('복사되었습니다.'));
    }
    // --- Batch Generation Logic (Subject) ---
    async function runGeneration() {
        const selected = [];
        document.querySelectorAll('input[name="gen_check"]:checked').forEach(cb => selected.push(cb.value));
        if (selected.length === 0) {
            alert('생성할 학생을 선택해주세요.');
            return;
        }
        // [Logic] Point / Key Check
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
            // Front-side prediction (actual deduction is on server)
            USER_STATE.points -= USER_STATE.cost;
        }
        const modal = new bootstrap.Modal(document.getElementById('loadingModal'));
        modal.show();
        const model = document.getElementById('ai_model').value;
        const total = selected.length;
        let successCount = 0;
        let failCount = 0;
        let errorMessages = [];
        const pBar = document.getElementById('genProgressBar');
        const pText = document.getElementById('genProgressText');
        for (let i = 0; i < total; i++) {
            const rid = selected[i];
            const percent = Math.round(((i) / total) * 100);
            pBar.style.width = percent + '%';
            pBar.innerText = percent + '%';
            pText.innerText = `${i + 1} / ${total} 명 처리 중...`;
            try {
                const res = await fetch('../api/generate-subject-report.php', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({
                        response_ids: [rid], // Send one by one
                        model: model
                    })
                });
                // Text first to catch non-JSON errors
                const text = await res.text();
                let data;
                try {
                    data = JSON.parse(text);
                } catch (e) {
                    throw new Error("서버 응답 오류(JSON 파싱 실패): " + text.substring(0, 100));
                }
                if (data.success) {
                    successCount++;
                } else {
                    failCount++;
                    const msg = data.message || (data.errors ? data.errors.join(", ") : "알 수 없는 오류");
                    errorMessages.push(`[${i + 1}번 학생] ${msg} `);
                }
            } catch (err) {
                console.error(err);
                failCount++;
                errorMessages.push(`[${i + 1}번 학생] 통신/ 시 스템 오류: ${err.message}`);
            }
        }
        pBar.style.width = '100%';
        pBar.innerText = '100%';
        pText.innerText = '완료! 페이지를 새로고침합니다.';
        setTimeout(() => {
            modal.hide();
            let finalMsg = `완료되었습니다.\n성공: ${successCount}건\n실패: ${failCount}건`;
            if (failCount > 0 && errorMessages.length > 0) {
                finalMsg += "\n\n[실패 원인]\n" + errorMessages.slice(0, 5).join("\n"); // Show top 5 errors
                if (errorMessages.length > 5) finalMsg += `\n...외 ${errorMessages.length - 5}건`;
            }
            alert(finalMsg);
            location.reload();
        }, 500);
    }
</script>
</body>
</html>