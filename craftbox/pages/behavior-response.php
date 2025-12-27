<?php
// pages/behavior-response.php - 행동특성 및 종합의견 학생 응답 페이지
// Cloned from subject-response.php and adapted for behavior reports.

require_once '../includes/config.php';

// 1. DB Connection
$host = $db_config['host'];
$dbname = $db_config['dbname'];
$username_db = $db_config['username'];
$password_db = $db_config['password'];
$pdo = null;

try {
    $pdo = new PDO("mysql:host=$host;dbname=$dbname;charset=utf8", $username_db, $password_db);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

    // Auto-Schema Update: Add password column if not exists (reusing students table)
    $cols = $pdo->query("SHOW COLUMNS FROM students LIKE 'access_password'")->fetchAll();
    if (empty($cols)) {
        $pdo->exec("ALTER TABLE students ADD COLUMN access_password VARCHAR(255) NULL");
    }
} catch (PDOException $e) {
    die("<div style='text-align:center; margin-top:50px;'><h3>서비스 연결 중 오류가 발생했습니다.</h3></div>");
}

$token = $_GET['token'] ?? '';
$error_msg = "";
$success_msg = "";

// Table Configurations for Behavior Helper
$tokens_table = 'behavior_tokens';
$questions_table = 'behavior_questions';
$responses_table = 'behavior_responses';
$students_table = 'students'; // Reuse students table

// --- Verification Logic (AJAX) ---
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['verify_student'])) {
    ob_end_clean();
    header('Content-Type: application/json');

    $s_num = trim($_POST['student_number']);
    $s_name = trim($_POST['student_name']);
    $s_pw = trim($_POST['student_password'] ?? '');

    // [New] Fetch Token Info for Context
    $token = $_GET['token'] ?? '';
    // Note: Behavior table uses 'class_name' instead of 'subject' in token table
    $stmt_t = $pdo->prepare("SELECT teacher_id, class_name FROM $tokens_table WHERE token = ? AND is_active = 1");
    $stmt_t->execute([$token]);
    $t_info = $stmt_t->fetch(PDO::FETCH_ASSOC);

    if (!$t_info) {
        echo json_encode(['success' => false, 'message' => '유효하지 않은 링크입니다.']);
        exit;
    }

    if (empty($s_num) || empty($s_name)) {
        echo json_encode(['success' => false, 'message' => '학번과 이름을 입력해주세요.']);
        exit;
    }

    // Check DB (Filtered by teacher and subject/class)
    // IMPORTANT: 'subject' column in student table is used for grouping. 
    // For behavior helper, we expect the teacher to register students under a "Class Name" essentially stored in 'subject' column or we need to be careful.
    // *Strategy*: We'll assume the 'subject' column in students table holds the class name (e.g. "3-1") for this use case, just like "Math" is stored there.
    $stmt = $pdo->prepare("SELECT * FROM $students_table WHERE student_number = ? AND name = ? AND teacher_id = ? AND subject = ?");
    $stmt->execute([$s_num, $s_name, $t_info['teacher_id'], $t_info['class_name']]);
    $student = $stmt->fetch(PDO::FETCH_ASSOC);

    if ($student) {
        // Password Check
        if (!empty($student['access_password'])) {
            // Password required
            if (empty($s_pw)) {
                echo json_encode(['success' => false, 'code' => 'REQUIRE_PASSWORD', 'message' => '비밀번호를 입력해주세요.']);
                exit;
            }
            if (!password_verify($s_pw, $student['access_password'])) {
                echo json_encode(['success' => false, 'message' => '비밀번호가 일치하지 않습니다.']);
                exit;
            }
        }

        // Fetch Existing Responses
        $prev_resp = [];
        // Re-fetch token info to be safe
        $stmt_t = $pdo->prepare("SELECT class_name FROM $tokens_table WHERE token = ?");
        $stmt_t->execute([$token]);
        $t_info_b = $stmt_t->fetch(PDO::FETCH_ASSOC);

        if ($t_info_b) {
            $stmt_r = $pdo->prepare("SELECT responses FROM $responses_table WHERE student_id = ? AND class_name = ?");
            $stmt_r->execute([$student['id'], $t_info_b['class_name']]);
            $r_row = $stmt_r->fetch(PDO::FETCH_ASSOC);
            if ($r_row) {
                $prev_resp = json_decode($r_row['responses'], true);
            }
        }

        // Success
        echo json_encode([
            'success' => true,
            'message' => '확인되었습니다.',
            'student_class' => $student['class'],
            'student_id' => $student['id'],
            'has_password' => !empty($student['access_password']),
            'previous_responses' => $prev_resp
        ]);
    } else {
        echo json_encode(['success' => false, 'message' => '일치하는 학생 정보가 없습니다. (우리 반 명단에 없습니다)']);
    }
    exit;
}

// --- Token Validation ---
$token_info = null;
if ($token) {
    $stmt = $pdo->prepare("SELECT * FROM $tokens_table WHERE token = ? AND is_active = 1");
    $stmt->execute([$token]);
    $token_info = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$token_info) {
        $error_msg = "유효하지 않은 링크입니다.";
    } elseif ($token_info['expires_at'] && strtotime($token_info['expires_at']) < time()) {
        $error_msg = "만료된 링크입니다.";
    }
} else {
    $error_msg = "링크 정보가 없습니다.";
}

// --- Fetch Questions ---
$questions = [];
if ($token_info && !$error_msg) {
    $stmt = $pdo->prepare("SELECT * FROM $questions_table WHERE class_name = ? AND is_active = 1 ORDER BY order_num");
    $stmt->execute([$token_info['class_name']]);
    $questions = $stmt->fetchAll(PDO::FETCH_ASSOC);
}

// --- Form Submission ---
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['submit_responses'])) {
    $s_num = trim($_POST['student_number']);
    $s_name = trim($_POST['student_name']);
    $s_id = $_POST['student_id'] ?? null;
    $s_class = $_POST['student_class'] ?? '';

    // Password setting
    $new_pw = trim($_POST['new_password'] ?? '');

    // Reload student to check current password state
    $stmt = $pdo->prepare("SELECT * FROM $students_table WHERE id = ?");
    $stmt->execute([$s_id]);
    $stu_db = $stmt->fetch(PDO::FETCH_ASSOC);

    if (empty($stu_db['access_password']) && empty($new_pw)) {
        $error_msg = "본인 확인용 비밀번호를 설정해주세요.";
    } else {
        // Parse Responses
        $responses = [];
        $has_content = false;
        foreach ($_POST as $key => $val) {
            if (strpos($key, 'response_') === 0) {
                $qid = str_replace('response_', '', $key);
                $responses[$qid] = trim($val);
                if (trim($val))
                    $has_content = true;
            }
        }

        if (!$has_content) {
            $error_msg = "하나 이상의 답변을 작성해주세요.";
        } else {
            $responses_json = json_encode($responses, JSON_UNESCAPED_UNICODE);

            // Save Password if New
            if (empty($stu_db['access_password']) && $new_pw) {
                $hash = password_hash($new_pw, PASSWORD_DEFAULT);
                $stmt = $pdo->prepare("UPDATE $students_table SET access_password = ? WHERE id = ?");
                $stmt->execute([$hash, $s_id]);
            }

            // Save Responses
            $existing = null;
            if ($s_id) {
                $stmt = $pdo->prepare("SELECT id FROM $responses_table WHERE student_id = ? AND class_name = ?");
                $stmt->execute([$s_id, $token_info['class_name']]);
                $existing = $stmt->fetch(PDO::FETCH_ASSOC);
            }

            if ($existing) {
                $stmt = $pdo->prepare("UPDATE $responses_table SET responses = ?, updated_at = NOW() WHERE id = ?");
                $stmt->execute([$responses_json, $existing['id']]);
                $success_msg = "답변이 수정되었습니다.";
            } else {
                $stmt = $pdo->prepare("INSERT INTO $responses_table (student_id, token_id, class_name, responses, temp_student_number, temp_student_name) VALUES (?, ?, ?, ?, ?, ?)");
                $stmt->execute([$s_id, $token_info['id'], $token_info['class_name'], $responses_json, $s_num, $s_name]);
                $pdo->prepare("UPDATE $tokens_table SET uses_count = uses_count + 1 WHERE id = ?")->execute([$token_info['id']]);
                $success_msg = "제출되었습니다! 설정한 비밀번호는 나중에 수정할 때 필요하니 기억해주세요.";
            }
        }
    }
}
?>

<!DOCTYPE html>
<html lang="ko">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo htmlspecialchars($token_info['class_name'] ?? '행동발달'); ?> 1년 동안의 기록</title>
    <link href="https://fonts.googleapis.com/css2?family=Noto+Sans+KR:wght@300;400;500;700&display=swap"
        rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <style>
        body {
            background-color: #e0f7fa;
            /* Different accent color for Behavior */
            font-family: 'Noto Sans KR', sans-serif;
            color: #202124;
        }

        .main-container {
            max-width: 640px;
            margin: 0 auto;
            padding-bottom: 60px;
        }

        .header-card {
            background-color: #fff;
            border-radius: 8px;
            border-top: 10px solid #0097a7;
            /* Teal accent */
            padding: 24px;
            margin-bottom: 12px;
            box-shadow: 0 1px 2px 0 rgba(60, 64, 67, 0.3);
        }

        .title {
            font-size: 20pt;
            font-weight: 400;
            margin-bottom: 10px;
        }

        .description {
            font-size: 11pt;
            color: #5f6368;
            line-height: 1.5;
        }

        .question-card {
            background-color: #fff;
            border-radius: 8px;
            padding: 24px;
            margin-bottom: 12px;
            box-shadow: 0 1px 2px 0 rgba(60, 64, 67, 0.3);
            border: 1px solid #dadce0;
        }

        .q-title {
            font-size: 11pt;
            font-weight: 500;
            margin-bottom: 12px;
        }

        .form-control {
            border: none;
            border-bottom: 1px solid #dadce0;
            border-radius: 0;
            background-color: #f8f9fa;
            padding: 10px 0;
        }

        .form-control:focus {
            box-shadow: none;
            border-bottom: 2px solid #0097a7;
            background-color: #f1f3f4;
        }

        textarea.form-control {
            background-color: #fafafa;
            border: 1px solid #eee;
            border-radius: 4px;
            padding: 12px;
        }

        textarea.form-control:focus {
            background-color: #fff;
            border: 2px solid #0097a7;
        }

        .btn-submit {
            background-color: #0097a7;
            color: #fff;
            font-weight: 500;
            padding: 10px 24px;
            border-radius: 4px;
            border: none;
            width: 100%;
            transition: all 0.2s;
        }

        .btn-submit:hover {
            background-color: #00838f;
            transform: translateY(-1px);
        }

        .password-section {
            background-color: #e0f2f1;
            padding: 15px;
            border-radius: 8px;
            border: 1px solid #b2dfdb;
            margin-bottom: 20px;
        }
    </style>
</head>

<body>

    <div class="main-container py-4">

        <?php if ($success_msg): ?>
            <div class="header-card text-center py-5">
                <h1 class="text-success mb-3"><i class="fas fa-check-circle"></i></h1>
                <h3>완료되었습니다.</h3>
                <p class="description mt-3"><?php echo $success_msg; ?></p>
                <p class="text-muted mt-5 small">창을 닫으셔도 됩니다.</p>
            </div>
        <?php elseif ($error_msg): ?>
            <div class="header-card text-center py-5">
                <h1 class="text-danger mb-3"><i class="fas fa-exclamation-triangle"></i></h1>
                <h3>오류</h3>
                <p class="description mt-3"><?php echo $error_msg; ?></p>
                <button class="btn btn-secondary mt-4" onclick="history.back()">뒤로 가기</button>
            </div>
        <?php elseif ($token_info): ?>

            <div class="header-card">
                <h1 class="title"><?php echo htmlspecialchars($token_info['class_name'] ?? '우리 반'); ?> 1년 돌아보기</h1>
                <div class="description">
                    한 해 동안 학교 생활을 통해 성장한 자신의 모습을 기록해주세요.<br>
                    나의 장점, 친구들과의 관계, 봉사활동, 진로 노력 등을 솔직하게 적어주면 선생님이 생활기록부에 멋지게 담아줄게요!
                </div>
                <div class="mt-3 text-danger small">* 필수 항목입니다</div>
            </div>

            <!-- Step 1: Verify -->
            <div id="step-verify">
                <div class="question-card">
                    <h5 class="q-title">학생 본인 확인 <span class="text-danger">*</span></h5>
                    <div class="mb-3">
                        <label class="small text-muted mb-1">학번 (예: 10101)</label>
                        <input type="text" id="verify_num" class="form-control" placeholder="학번 입력">
                    </div>
                    <div class="mb-3">
                        <label class="small text-muted mb-1">이름</label>
                        <input type="text" id="verify_name" class="form-control" placeholder="이름 입력">
                    </div>

                    <!-- Password Field (Initially Hidden) -->
                    <div id="password-area" style="display:none;" class="mb-4">
                        <label class="small text-danger fw-bold mb-1">비밀번호 확인</label>
                        <input type="password" id="verify_pw" class="form-control" placeholder="설정한 비밀번호를 입력하세요">
                        <div class="small text-muted mt-1">이전에 설정한 비밀번호입니다.</div>
                    </div>

                    <div class="d-grid mt-4">
                        <button type="button" class="btn-submit" onclick="verifyStudent()">확인하기</button>
                    </div>
                    <div id="verify-msg" class="mt-2 text-danger small text-center"></div>
                </div>
            </div>

            <!-- Step 2: Form -->
            <div id="step-form" style="display:none;">
                <div class="alert alert-success d-flex align-items-center justify-content-between mb-3">
                    <div class="small">
                        <i class="fas fa-user-check me-1"></i>
                        <strong><span id="disp_name"></span></strong> 학생 인증됨
                    </div>
                    <button type="button" class="btn btn-sm btn-outline-success bg-white" onclick="resetVerify()">
                        <i class="fas fa-redo"></i> 변경
                    </button>
                </div>

                <form method="POST">
                    <input type="hidden" name="submit_responses" value="1">
                    <input type="hidden" name="student_id" id="form_sid">
                    <input type="hidden" name="student_number" id="form_snum">
                    <input type="hidden" name="student_name" id="form_sname">
                    <input type="hidden" name="student_class" id="form_sclass">

                    <!-- New Password Setting (Only for new users) -->
                    <div id="new-password-area" class="question-card border-info">
                        <h5 class="q-title text-info"><i class="fas fa-lock"></i> 본인 확인용 비밀번호 설정 <span
                                class="text-danger">*</span></h5>
                        <p class="small text-muted mb-2">
                            다른 사람이 내 글을 보거나 고치지 못하게<br>
                            <strong>비밀번호(4자리 이상 숫자)</strong>를 정해주세요.
                        </p>
                        <input type="password" name="new_password" class="form-control" placeholder="비밀번호 입력" required>
                    </div>

                    <?php foreach ($questions as $idx => $q): ?>
                        <div class="question-card">
                            <h5 class="q-title"><?php echo htmlspecialchars($q['question_text']); ?> <span
                                    class="text-danger">*</span></h5>
                            <textarea name="response_<?php echo $q['id']; ?>" class="form-control" rows="5"
                                placeholder="생각나는 대로 자유롭게 적어보세요." required></textarea>
                        </div>
                    <?php endforeach; ?>

                    <div class="d-grid mt-4">
                        <button type="submit" class="btn-submit btn-lg">제출하기</button>
                    </div>
                </form>
            </div>

        <?php endif; ?>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        function verifyStudent() {
            const num = document.getElementById('verify_num').value.trim();
            const name = document.getElementById('verify_name').value.trim();
            const pw = document.getElementById('verify_pw').value.trim();
            const msg = document.getElementById('verify-msg');

            if (!num || !name) {
                msg.textContent = '학번과 이름을 모두 입력해주세요.';
                return;
            }

            msg.textContent = '확인 중...';
            msg.className = 'text-primary small text-center mt-2';

            const formData = new FormData();
            formData.append('verify_student', '1');
            formData.append('student_number', num);
            formData.append('student_name', name);
            if (pw) formData.append('student_password', pw);

            fetch('', {
                method: 'POST',
                body: formData
            })
                .then(res => res.json())
                .then(data => {
                    if (data.success) {
                        // Success
                        document.getElementById('step-verify').style.display = 'none';
                        document.getElementById('step-form').style.display = 'block';

                        document.getElementById('disp_name').textContent = name;
                        document.getElementById('form_sid').value = data.student_id;
                        document.getElementById('form_snum').value = num;
                        document.getElementById('form_sname').value = name;
                        document.getElementById('form_sclass').value = data.student_class;

                        // If password exists, hide the 'Set Password' box
                        if (data.has_password) {
                            const newPwArea = document.getElementById('new-password-area');
                            if (newPwArea) newPwArea.style.display = 'none';
                            const newPwInput = document.querySelector('input[name="new_password"]');
                            if (newPwInput) newPwInput.required = false;
                        }

                        // Populate Previous Responses if any
                        if (data.previous_responses) {
                            for (const [qid, ans] of Object.entries(data.previous_responses)) {
                                const ta = document.querySelector(`textarea[name="response_${qid}"]`);
                                if (ta) ta.value = ans;
                            }
                        }

                        window.scrollTo(0, 0);
                    } else {
                        if (data.code === 'REQUIRE_PASSWORD') {
                            document.getElementById('password-area').style.display = 'block';
                            document.getElementById('verify_pw').focus();
                            msg.textContent = '🔒 정보 보호를 위해 비밀번호를 입력해주세요.';
                        } else {
                            msg.textContent = data.message;
                        }
                        msg.className = 'text-danger small text-center mt-2';
                    }
                })
                .catch(err => {
                    console.error(err);
                    msg.textContent = '통신 오류가 발생했습니다.';
                    msg.className = 'text-danger small text-center mt-2';
                });
        }

        function resetVerify() {
            if (!confirm('처음 화면으로 돌아갑니까? 작성 중인 내용은 사라집니다.')) return;
            location.reload();
        }
    </script>
</body>

</html>