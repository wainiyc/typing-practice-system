<?php
/**
 * 统一后端接口（学生端 AJAX）
 * 所有请求通过 action 参数分发，返回 JSON
 */
require __DIR__ . '/includes/bootstrap.php';

$action = isset($_REQUEST['action']) ? (string) $_REQUEST['action'] : '';

try {
    switch ($action) {

        /* ---------------- 静默状态探测（每 15 秒） ---------------- */
        case 'ping':
            try {
                db()->query('SELECT 1');
                json_out(array('ok' => true, 'db' => true, 'ts' => time()));
            } catch (Throwable $ex) {
                json_out(array('ok' => true, 'db' => false, 'ts' => time()));
            }
            break;

        /* ---------------- 注册 ---------------- */
        case 'register':
            if ($_SERVER['REQUEST_METHOD'] !== 'POST') { api_fail('请求方式错误'); }
            require_csrf();
            $gradeId  = isset($_POST['grade_id']) ? (int) $_POST['grade_id'] : 0;
            $classId  = isset($_POST['class_id']) ? (int) $_POST['class_id'] : 0;
            $name     = clean_name(isset($_POST['name']) ? $_POST['name'] : '');
            $password = isset($_POST['password']) ? (string) $_POST['password'] : '';

            if ($gradeId <= 0 || $classId <= 0) { api_fail('请选择年级和班级'); }
            if ($name === '' || mb_strlen($name, 'UTF-8') > 15) { api_fail('请输入正确的姓名（最多15个字）'); }
            if (!preg_match('/^[\x{4E00}-\x{9FFF}A-Za-z·]{1,15}$/u', $name)) { api_fail('姓名只能包含汉字或字母'); }
            if (!is_digit_password($password)) { api_fail('密码必须是6位纯数字'); }

            $grade = db_one("SELECT * FROM grades WHERE id = ?", array($gradeId));
            $class = db_one("SELECT * FROM classes WHERE id = ? AND grade_id = ?", array($classId, $gradeId));
            if (!$grade || !$class) { api_fail('年级或班级不存在'); }

            $pdo = db();
            $pdo->beginTransaction();
            try {
                $prefix = sprintf('%02d%02d', (int) $grade['code'], (int) $class['code']);
                $lastNo = db_val(
                    "SELECT student_no FROM students WHERE student_no LIKE ? ORDER BY student_no DESC LIMIT 1 FOR UPDATE",
                    array($prefix . '%'),
                    null
                );
                $seq = 1;
                if ($lastNo) {
                    $seq = (int) substr($lastNo, 4, 3) + 1;
                }
                if ($seq > 999) { throw new Exception('该班级学号已用尽，请联系老师'); }
                $studentNo = $prefix . sprintf('%03d', $seq);

                dbq(
                    "INSERT INTO students (student_no, name, password, grade_id, class_id, points, created_at) VALUES (?, ?, ?, ?, ?, 0, ?)",
                    array($studentNo, $name, $password, $gradeId, $classId, date('Y-m-d H:i:s'))
                );
                $newId = (int) $pdo->lastInsertId();
                $pdo->commit();
            } catch (Throwable $ex) {
                if ($pdo->inTransaction()) { $pdo->rollBack(); }
                api_fail($ex instanceof PDOException ? '注册失败，请稍后重试或联系老师' : $ex->getMessage());
            }

            $_SESSION['sid'] = $newId;
            session_regenerate_id(true);
            api_ok(array(
                'student_no' => $studentNo,
                'name'       => $name,
                'password'   => $password,
                'grade_name' => $grade['name'],
                'class_name' => $class['name'],
            ));
            break;

        /* ---------------- 登录 ---------------- */
        case 'login':
            if ($_SERVER['REQUEST_METHOD'] !== 'POST') { api_fail('请求方式错误'); }
            require_csrf();
            $mode     = isset($_POST['mode']) ? (string) $_POST['mode'] : 'no';
            $password = isset($_POST['password']) ? (string) $_POST['password'] : '';

            if (!is_digit_password($password)) { api_fail('密码必须是6位纯数字'); }

            $stu = null;

            if ($mode === 'no') {
                $studentNo = isset($_POST['student_no']) ? trim((string) $_POST['student_no']) : '';
                if (!is_student_no($studentNo)) { api_fail('学号应为7位数字，如 0401001'); }
                $row = db_one("SELECT * FROM students WHERE student_no = ? AND deleted_at IS NULL", array($studentNo));
                if (!$row) { api_fail('没有找到这个学号，请检查是否输入正确'); }
                if (!hash_equals((string) $row['password'], $password)) { api_fail('密码不正确，请重新输入'); }
                $stu = $row;
            } elseif ($mode === 'name') {
                $gradeId = isset($_POST['grade_id']) ? (int) $_POST['grade_id'] : 0;
                $classId = isset($_POST['class_id']) ? (int) $_POST['class_id'] : 0;
                $name    = clean_name(isset($_POST['name']) ? $_POST['name'] : '');
                if ($gradeId <= 0 || $classId <= 0) { api_fail('请选择年级和班级'); }
                if ($name === '') { api_fail('请输入姓名'); }

                $rows = db_all(
                    "SELECT * FROM students WHERE grade_id = ? AND class_id = ? AND name = ? AND deleted_at IS NULL ORDER BY student_no ASC",
                    array($gradeId, $classId, $name)
                );
                if (count($rows) === 0) { api_fail('该班级没有找到这个姓名，请检查年级班级是否选对'); }
                $matched = array();
                foreach ($rows as $r) {
                    if (hash_equals((string) $r['password'], $password)) { $matched[] = $r; }
                }
                if (count($matched) === 0) { api_fail('密码不正确，请重新输入'); }
                if (count($matched) === 1) {
                    $stu = $matched[0];
                } else {
                    // 默认展示学号后三位；若后三位仍然重号（如转班学生），则展示完整学号以便区分
                    $tails = array();
                    foreach ($matched as $m) {
                        $tails[] = substr($m['student_no'], 4, 3);
                    }
                    $hasCollision = (count(array_unique($tails)) < count($tails));
                    $options = array();
                    foreach ($matched as $m) {
                        $options[] = array(
                            'id'   => (int) $m['id'],
                            'tail' => $hasCollision ? $m['student_no'] : substr($m['student_no'], 4, 3),
                        );
                    }
                    api_out_need_choose($options);
                }
            } elseif ($mode === 'choose') {
                $gradeId   = isset($_POST['grade_id']) ? (int) $_POST['grade_id'] : 0;
                $classId   = isset($_POST['class_id']) ? (int) $_POST['class_id'] : 0;
                $name      = clean_name(isset($_POST['name']) ? $_POST['name'] : '');
                $studentId = isset($_POST['student_id']) ? (int) $_POST['student_id'] : 0;
                $row = db_one(
                    "SELECT * FROM students WHERE id = ? AND grade_id = ? AND class_id = ? AND name = ? AND deleted_at IS NULL",
                    array($studentId, $gradeId, $classId, $name)
                );
                if (!$row) { api_fail('请重新选择要登录的学号'); }
                if (!hash_equals((string) $row['password'], $password)) { api_fail('密码不正确，请重新输入'); }
                $stu = $row;
            } else {
                api_fail('登录方式不正确');
            }

            $_SESSION['sid'] = (int) $stu['id'];
            session_regenerate_id(true);
            api_ok(array('redirect' => url('home.php')));
            break;

        /* ---------------- 退出 ---------------- */
        case 'logout':
            unset($_SESSION['sid']);
            session_regenerate_id(true);
            api_ok(array('redirect' => url('index.php')));
            break;

        /* ---------------- 排行榜 ---------------- */
        case 'leaderboard':
            $stu = current_student();
            if (!$stu) { api_fail('登录已过期，请重新登录', array('redirect' => url('index.php'))); }

            $type  = isset($_REQUEST['type']) ? (string) $_REQUEST['type'] : 'time';
            $scope = isset($_REQUEST['scope']) ? (string) $_REQUEST['scope'] : 'school';

            if ($type === 'time') {
                $courseId = isset($_REQUEST['course_id']) ? (int) $_REQUEST['course_id'] : 0;
                $course = db_one("SELECT * FROM courses WHERE id = ? AND deleted_at IS NULL", array($courseId));
                if (!$course) { api_fail('课程不存在'); }
                $rows = course_ranks($courseId);
                $list = array();
                foreach ($rows as $r) {
                    if ($scope === 'class' && (int) $r['class_id'] !== (int) $stu['class_id']) { continue; }
                    $list[] = array(
                        'rank'         => (int) $r['rank'],
                        'name'         => $r['name'],
                        'grade_name'   => $r['grade_name'],
                        'class_name'   => $r['class_name'],
                        'value'        => duration_text($r['ms']) . ' 秒',
                        'is_me'        => ((int) $r['student_id'] === (int) $stu['id']),
                    );
                    if ($scope === 'school' && count($list) >= 10) { break; }
                }
                api_ok(array('list' => $list, 'title' => '时间排行榜', 'unit' => '秒'));
            } else {
                $rows = ($scope === 'class') ? points_ranks(0, (int) $stu['class_id']) : points_ranks(0, 0);
                $list = array();
                foreach ($rows as $r) {
                    $list[] = array(
                        'rank'       => (int) $r['rank'],
                        'name'       => $r['name'],
                        'grade_name' => $r['grade_name'],
                        'class_name' => $r['class_name'],
                        'value'      => (int) $r['points'] . ' 分',
                        'is_me'      => ((int) $r['student_id'] === (int) $stu['id']),
                    );
                    if ($scope === 'school' && count($list) >= 10) { break; }
                }
                api_ok(array('list' => $list, 'title' => '积分排行榜', 'unit' => '分'));
            }
            break;

        /* ---------------- 提交练习成绩 ---------------- */
        case 'submit_practice':
            if ($_SERVER['REQUEST_METHOD'] !== 'POST') { api_fail('请求方式错误'); }
            require_csrf();
            $stu = current_student();
            if (!$stu) { api_fail('登录已过期，请重新登录', array('redirect' => url('index.php'))); }

            $courseId = isset($_POST['course_id']) ? (int) $_POST['course_id'] : 0;
            $duration = isset($_POST['duration_ms']) ? (int) $_POST['duration_ms'] : 0;
            $charsIn  = isset($_POST['chars']) ? (int) $_POST['chars'] : 0;

            $course = db_one("SELECT * FROM courses WHERE id = ? AND deleted_at IS NULL AND status = 1", array($courseId));
            if (!$course) { api_fail('课程不存在或已下架'); }
            if ((int) $course['grade_id'] !== (int) $stu['grade_id']) { api_fail('这门课程不属于你的年级'); }

            $lines = course_lines($courseId);
            if (count($lines) === 0) { api_fail('这门课程还没有字词，无法记录成绩'); }
            $totalChars = lines_total_chars($lines);

            $duration = max(1000, min($duration, 3600000));
            $charsIn  = max($totalChars, min($charsIn, 999999));

            $pdo = db();
            $pdo->beginTransaction();
            try {
                $passCount = (int) db_val(
                    "SELECT COUNT(*) FROM practice_records WHERE student_id = ? AND course_id = ? AND is_pass = 1",
                    array((int) $stu['id'], $courseId),
                    0
                );
                $bestBefore = db_val(
                    "SELECT MIN(duration_ms) FROM practice_records WHERE student_id = ? AND course_id = ? AND is_pass = 1",
                    array((int) $stu['id'], $courseId),
                    null
                );

                dbq(
                    "INSERT INTO practice_records (student_id, course_id, course_title, duration_ms, chars, correct_chars, is_pass, created_at)
                     VALUES (?, ?, ?, ?, ?, ?, 1, ?)",
                    array((int) $stu['id'], $courseId, $course['title'], $duration, $charsIn, $totalChars, date('Y-m-d H:i:s'))
                );
                $recordId = (int) $pdo->lastInsertId();

                $firstPass   = ($passCount === 0);
                $pointsGain  = 0;
                $isNewRecord = false;
                if ($firstPass) {
                    add_points((int) $stu['id'], 1, '首次通关《' . $course['title'] . '》');
                    $pointsGain = 1;
                } elseif ($bestBefore !== null && $duration < (int) $bestBefore) {
                    add_points((int) $stu['id'], 1, '打破《' . $course['title'] . '》个人纪录');
                    $pointsGain  = 1;
                    $isNewRecord = true;
                }
                $pdo->commit();
            } catch (Throwable $ex) {
                if ($pdo->inTransaction()) { $pdo->rollBack(); }
                api_fail('成绩保存失败，请稍后重试');
            }

            $bestMs = ($bestBefore === null) ? $duration : min((int) $bestBefore, $duration);
            $ranks  = course_ranks($courseId);
            $myRank = 0;
            $bestRank = 0;
            $top = array();
            foreach ($ranks as $r) {
                if ((int) $r['student_id'] === (int) $stu['id']) {
                    if ($myRank === 0) { $myRank = (int) $r['rank']; }
                    if ((int) $r['ms'] === $bestMs && $bestRank === 0) { $bestRank = (int) $r['rank']; }
                }
                if (count($top) < 10) {
                    $top[] = array(
                        'rank'       => (int) $r['rank'],
                        'name'       => $r['name'],
                        'grade_name' => $r['grade_name'],
                        'class_name' => $r['class_name'],
                        'value'      => duration_text($r['ms']) . ' 秒',
                        'is_me'      => ((int) $r['student_id'] === (int) $stu['id']),
                    );
                }
            }
            if ($myRank === 0) { $myRank = count($ranks) + 1; }
            if ($bestRank === 0) { $bestRank = $myRank; }

            $gap = null;
            if ($myRank > 10 && isset($ranks[9])) {
                $gap = max(0, (int) $ranks[9]['ms'] - $bestMs);
            }

            api_ok(array(
                'record_id'      => $recordId,
                'redirect'       => url('settlement.php?rid=' . $recordId),
            ));
            break;

        /* ---------------- 教师调整积分提醒 ---------------- */
        case 'point_notice':
            $stu = current_student();
            if (!$stu) { api_fail('未登录'); }
            $logs = db_all(
                "SELECT id, delta, reason, created_at FROM point_logs WHERE student_id = ? AND source = 'admin' AND seen = 0 ORDER BY id ASC LIMIT 20",
                array((int) $stu['id'])
            );
            if (count($logs) > 0) {
                $ids = array();
                foreach ($logs as $l) { $ids[] = (int) $l['id']; }
                $in = implode(',', array_fill(0, count($ids), '?'));
                dbq("UPDATE point_logs SET seen = 1 WHERE id IN ($in)", $ids);
            }
            api_ok(array('logs' => $logs));
            break;

        default:
            api_fail('未知的请求');
    }
} catch (Throwable $ex) {
    api_fail(APP_DEBUG ? $ex->getMessage() : '服务器开小差了，请稍后重试');
}

function api_out_need_choose($options)
{
    json_out(array(
        'ok'         => false,
        'need_choose' => true,
        'msg'        => '该班级有重名同学，请选择你的学号后三位',
        'options'    => $options,
    ));
}
