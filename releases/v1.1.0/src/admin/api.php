<?php
/**
 * 教师后台统一接口
 */
require dirname(__DIR__) . '/includes/bootstrap.php';

$action = isset($_REQUEST['action']) ? (string) $_REQUEST['action'] : '';

/* 静默状态探测：未登录也要能返回数据库状态 */
if ($action === 'ping') {
    try {
        db()->query('SELECT 1');
        json_out(array('ok' => true, 'db' => true, 'ts' => time()));
    } catch (Throwable $ex) {
        json_out(array('ok' => true, 'db' => false, 'ts' => time()));
    }
}

$admin = current_admin();
if (!$admin) {
    api_fail('登录已过期，请重新登录', array('redirect' => url('admin/login.php')));
}

require_csrf();

$post = function ($key, $default = '') {
    return isset($_POST[$key]) ? trim((string) $_POST[$key]) : $default;
};

try {
    switch ($action) {

        /* ================= 年级 ================= */
        case 'grade_save':
            $id   = (int) $post('id', '0');
            $name = $post('name');
            $code = (int) $post('code', '0');
            if ($name === '' || mb_strlen($name, 'UTF-8') > 10) { api_fail('请填写年级名称（10字以内）'); }
            if ($code < 1 || $code > 99) { api_fail('年级代码应为 1-99 的数字'); }
            $dup = db_one("SELECT id FROM grades WHERE code = ? AND id <> ?", array($code, $id));
            if ($dup) { api_fail('年级代码已被占用'); }
            if ($id > 0) {
                if (!db_one("SELECT id FROM grades WHERE id = ?", array($id))) { api_fail('年级不存在'); }
                dbq("UPDATE grades SET name = ?, code = ? WHERE id = ?", array($name, $code, $id));
            } else {
                $sort = (int) db_val("SELECT COALESCE(MAX(sort),0)+1 FROM grades", array(), 1);
                dbq("INSERT INTO grades (name, code, sort) VALUES (?, ?, ?)", array($name, $code, $sort));
            }
            api_ok(array('msg' => '已保存'));
            break;

        case 'grade_delete':
            $id = (int) $post('id', '0');
            $cls = (int) db_val("SELECT COUNT(*) FROM classes WHERE grade_id = ?", array($id), 0);
            if ($cls > 0) { api_fail('该年级下还有 ' . $cls . ' 个班级，请先删除班级'); }
            $stu = (int) db_val("SELECT COUNT(*) FROM students WHERE grade_id = ?", array($id), 0);
            if ($stu > 0) { api_fail('该年级下还有学生，不能删除'); }
            dbq("DELETE FROM grades WHERE id = ?", array($id));
            api_ok(array('msg' => '年级已删除'));
            break;

        /* ================= 班级 ================= */
        case 'class_save':
            $id      = (int) $post('id', '0');
            $gradeId = (int) $post('grade_id', '0');
            $name    = $post('name');
            $code    = (int) $post('code', '0');
            if (!db_one("SELECT id FROM grades WHERE id = ?", array($gradeId))) { api_fail('请选择年级'); }
            if ($name === '' || mb_strlen($name, 'UTF-8') > 10) { api_fail('请填写班级名称（10字以内）'); }
            if ($code < 1 || $code > 9) { api_fail('班级代码应为 1-9 的数字（用于学号第3-4位）'); }
            $dup = db_one("SELECT id FROM classes WHERE grade_id = ? AND code = ? AND id <> ?", array($gradeId, $code, $id));
            if ($dup) { api_fail('该年级下已存在相同代码的班级'); }
            if ($id > 0) {
                $row = db_one("SELECT * FROM classes WHERE id = ?", array($id));
                if (!$row) { api_fail('班级不存在'); }
                // 学号终身不变：改班级代码不影响已生成的学号
                dbq("UPDATE classes SET grade_id = ?, name = ?, code = ? WHERE id = ?", array($gradeId, $name, $code, $id));
            } else {
                $sort = (int) db_val("SELECT COALESCE(MAX(sort),0)+1 FROM classes WHERE grade_id = ?", array($gradeId), 1);
                dbq("INSERT INTO classes (grade_id, name, code, sort) VALUES (?, ?, ?, ?)", array($gradeId, $name, $code, $sort));
            }
            api_ok(array('msg' => '已保存'));
            break;

        case 'class_delete':
            $id = (int) $post('id', '0');
            $row = db_one("SELECT * FROM classes WHERE id = ?", array($id));
            if (!$row) { api_fail('班级不存在'); }
            $cnt = (int) db_val("SELECT COUNT(*) FROM students WHERE class_id = ? AND deleted_at IS NULL", array($id), 0);
            if ($cnt > 0) { api_fail('该班级下还有 ' . $cnt . ' 名学生，禁止删除'); }
            dbq("DELETE FROM classes WHERE id = ?", array($id));
            api_ok(array('msg' => '班级已删除'));
            break;

        /* ================= 学生 ================= */
        case 'student_save':
            $id      = (int) $post('id', '0');
            $name    = clean_name($post('name'));
            $classId = (int) $post('class_id', '0');
            $stu = db_one("SELECT * FROM students WHERE id = ? AND deleted_at IS NULL", array($id));
            if (!$stu) { api_fail('学生不存在'); }
            if ($name === '' || !preg_match('/^[\x{4E00}-\x{9FFF}A-Za-z·]{1,15}$/u', $name)) { api_fail('姓名只能包含汉字或字母（15字以内）'); }
            $class = db_one("SELECT * FROM classes WHERE id = ?", array($classId));
            if (!$class) { api_fail('请选择班级'); }
            // 学号不变，仅更新姓名与所属班级（排行榜立即按新班级显示）
            dbq(
                "UPDATE students SET name = ?, class_id = ?, grade_id = ? WHERE id = ?",
                array($name, $classId, (int) $class['grade_id'], $id)
            );
            api_ok(array('msg' => '已保存，学号保持不变'));
            break;

        case 'student_password':
            $id  = (int) $post('id', '0');
            $stu = db_one("SELECT * FROM students WHERE id = ? AND deleted_at IS NULL", array($id));
            if (!$stu) { api_fail('学生不存在'); }
            $mode = $post('mode', 'view');
            if ($mode === 'reset') {
                $pwd = $post('password');
                if ($pwd === '') {
                    $pwd = (string) random_int(100000, 999999);
                } elseif (!is_digit_password($pwd)) {
                    api_fail('新密码必须是6位纯数字');
                }
                dbq("UPDATE students SET password = ? WHERE id = ?", array($pwd, $id));
                api_ok(array('password' => $pwd, 'msg' => '密码已重置，立即生效'));
            }
            api_ok(array('password' => $stu['password']));
            break;

        case 'student_points':
            $id     = (int) $post('id', '0');
            $delta  = (int) $post('delta', '0');
            $reason = $post('reason');
            $stu = db_one("SELECT * FROM students WHERE id = ? AND deleted_at IS NULL", array($id));
            if (!$stu) { api_fail('学生不存在'); }
            if ($delta === 0) { api_fail('加减积分数不能为 0'); }
            if (abs($delta) > 1000) { api_fail('单次调整不能超过 1000 分'); }
            if ($reason === '') { api_fail('必须填写调整原因'); }
            if (mb_strlen($reason, 'UTF-8') > 60) { api_fail('原因请控制在60字以内'); }
            add_points($id, $delta, $reason, 'admin', (int) $admin['id']);
            $now = (int) db_val("SELECT points FROM students WHERE id = ?", array($id), 0);
            api_ok(array('msg' => '积分已调整，学生下次结算时会收到提示', 'points' => $now));
            break;

        case 'student_delete':
            $id = (int) $post('id', '0');
            $stu = db_one("SELECT * FROM students WHERE id = ? AND deleted_at IS NULL", array($id));
            if (!$stu) { api_fail('学生不存在'); }
            dbq("UPDATE students SET deleted_at = ? WHERE id = ?", array(date('Y-m-d H:i:s'), $id));
            api_ok(array('msg' => '学生已移入回收站'));
            break;

        case 'student_restore':
            $id = (int) $post('id', '0');
            dbq("UPDATE students SET deleted_at = NULL WHERE id = ?", array($id));
            api_ok(array('msg' => '学生已恢复'));
            break;

        case 'student_purge':
            $id = (int) $post('id', '0');
            $stu = db_one("SELECT * FROM students WHERE id = ? AND deleted_at IS NOT NULL", array($id));
            if (!$stu) { api_fail('只能彻底清除回收站中的学生'); }
            $pdo = db();
            $pdo->beginTransaction();
            try {
                dbq("DELETE FROM practice_records WHERE student_id = ?", array($id));
                dbq("DELETE FROM point_logs WHERE student_id = ?", array($id));
                dbq("DELETE FROM students WHERE id = ?", array($id));
                $pdo->commit();
            } catch (Throwable $e) {
                if ($pdo->inTransaction()) { $pdo->rollBack(); }
                api_fail('清除失败，请重试');
            }
            api_ok(array('msg' => '学生及其成绩已彻底清除'));
            break;

        /* ================= 课程 ================= */
        case 'course_save':
            $id      = (int) $post('id', '0');
            $title   = $post('title');
            $intro   = $post('intro');
            $gradeId = (int) $post('grade_id', '0');
            $status  = (int) $post('status', '0') === 1 ? 1 : 0;
            if ($title === '' || mb_strlen($title, 'UTF-8') > 30) { api_fail('请填写课程名称（30字以内）'); }
            if (!db_one("SELECT id FROM grades WHERE id = ?", array($gradeId))) { api_fail('请选择年级'); }
            if (mb_strlen($intro, 'UTF-8') > 120) { api_fail('课程简介请控制在120字以内'); }
            if ($id > 0) {
                if (!db_one("SELECT id FROM courses WHERE id = ?", array($id))) { api_fail('课程不存在'); }
                dbq(
                    "UPDATE courses SET title = ?, intro = ?, grade_id = ?, status = ?, deleted_at = NULL WHERE id = ?",
                    array($title, $intro, $gradeId, $status, $id)
                );
            } else {
                $sort = (int) db_val("SELECT COALESCE(MAX(sort),0)+1 FROM courses WHERE grade_id = ?", array($gradeId), 1);
                dbq(
                    "INSERT INTO courses (title, intro, grade_id, status, sort, created_at) VALUES (?, ?, ?, ?, ?, ?)",
                    array($title, $intro, $gradeId, $status, $sort, date('Y-m-d H:i:s'))
                );
                $id = (int) db()->lastInsertId();
            }
            api_ok(array('msg' => '已保存', 'id' => $id));
            break;

        case 'course_status':
            $id = (int) $post('id', '0');
            $status = (int) $post('status', '0') === 1 ? 1 : 0;
            $course = db_one("SELECT * FROM courses WHERE id = ? AND deleted_at IS NULL", array($id));
            if (!$course) { api_fail('课程不存在'); }
            if ($status === 1) {
                $cnt = (int) db_val("SELECT COUNT(*) FROM course_lines WHERE course_id = ?", array($id), 0);
                if ($cnt === 0) { api_fail('课程还没有字词，不能发布'); }
            }
            dbq("UPDATE courses SET status = ? WHERE id = ?", array($status, $id));
            api_ok(array('msg' => $status === 1 ? '课程已发布' : '课程已下架'));
            break;

        case 'course_delete':
            $id = (int) $post('id', '0');
            $course = db_one("SELECT * FROM courses WHERE id = ? AND deleted_at IS NULL", array($id));
            if (!$course) { api_fail('课程不存在'); }
            // 下架/删除不扣除学生已获得的积分，历史成绩保留
            dbq("UPDATE courses SET deleted_at = ?, status = 0 WHERE id = ?", array(date('Y-m-d H:i:s'), $id));
            api_ok(array('msg' => '课程已移入回收站，学生积分与历史成绩不受影响'));
            break;

        case 'course_restore':
            $id = (int) $post('id', '0');
            dbq("UPDATE courses SET deleted_at = NULL WHERE id = ?", array($id));
            api_ok(array('msg' => '课程已恢复（状态为草稿，请确认后发布）'));
            break;

        case 'course_purge':
            $id = (int) $post('id', '0');
            $course = db_one("SELECT * FROM courses WHERE id = ? AND deleted_at IS NOT NULL", array($id));
            if (!$course) { api_fail('只能彻底清除回收站中的课程'); }
            $pdo = db();
            $pdo->beginTransaction();
            try {
                dbq("DELETE FROM course_lines WHERE course_id = ?", array($id));
                dbq("DELETE FROM courses WHERE id = ?", array($id));
                $pdo->commit();
            } catch (Throwable $e) {
                if ($pdo->inTransaction()) { $pdo->rollBack(); }
                api_fail('清除失败，请重试');
            }
            api_ok(array('msg' => '课程已彻底清除，历史成绩仍保留'));
            break;

        /* ================= 字词行 ================= */
        case 'line_save':
            $courseId = (int) $post('course_id', '0');
            $id       = (int) $post('id', '0');
            $content  = $post('content');
            $pinyin   = $post('pinyin');
            $course = db_one("SELECT * FROM courses WHERE id = ? AND deleted_at IS NULL", array($courseId));
            if (!$course) { api_fail('课程不存在'); }
            if (!is_hanzi_only($content)) { api_fail('汉字行只能包含纯中文汉字（不能有标点、数字、空格）'); }
            if (mb_strlen($content, 'UTF-8') > 20) { api_fail('一行最多20个汉字'); }
            if (!is_pinyin_only($pinyin)) { api_fail('拼音只能包含小写字母，且不能有空格和声调'); }
            if (mb_strlen($pinyin, 'UTF-8') > 100) { api_fail('拼音过长'); }
            if ($id > 0) {
                $row = db_one("SELECT * FROM course_lines WHERE id = ? AND course_id = ?", array($id, $courseId));
                if (!$row) { api_fail('字词行不存在'); }
                dbq("UPDATE course_lines SET content = ?, pinyin = ? WHERE id = ?", array($content, $pinyin, $id));
            } else {
                $sort = (int) db_val("SELECT COALESCE(MAX(sort),0)+1 FROM course_lines WHERE course_id = ?", array($courseId), 1);
                dbq(
                    "INSERT INTO course_lines (course_id, content, pinyin, sort) VALUES (?, ?, ?, ?)",
                    array($courseId, $content, $pinyin, $sort)
                );
            }
            api_ok(array('msg' => '已保存'));
            break;

        case 'line_delete':
            $id       = (int) $post('id', '0');
            $courseId = (int) $post('course_id', '0');
            dbq("DELETE FROM course_lines WHERE id = ? AND course_id = ?", array($id, $courseId));
            api_ok(array('msg' => '已删除'));
            break;

        case 'line_updown':
            $id  = (int) $post('id', '0');
            $dir = $post('dir', 'up');
            $row = db_one("SELECT * FROM course_lines WHERE id = ?", array($id));
            if (!$row) { api_fail('字词行不存在'); }
            $siblings = db_all(
                "SELECT id, sort FROM course_lines WHERE course_id = ? ORDER BY sort ASC, id ASC",
                array((int) $row['course_id'])
            );
            $idx = 0;
            foreach ($siblings as $i => $s) {
                if ((int) $s['id'] === $id) { $idx = $i; }
            }
            $swap = ($dir === 'up') ? $idx - 1 : $idx + 1;
            if ($swap < 0 || $swap >= count($siblings)) { api_ok(array('msg' => '已经到头了')); }
            $a = $siblings[$idx];
            $b = $siblings[$swap];
            dbq("UPDATE course_lines SET sort = ? WHERE id = ?", array((int) $b['sort'], (int) $a['id']));
            dbq("UPDATE course_lines SET sort = ? WHERE id = ?", array((int) $a['sort'], (int) $b['id']));
            api_ok(array('msg' => '顺序已调整'));
            break;

        default:
            api_fail('未知操作');
    }
} catch (Throwable $ex) {
    api_fail(APP_DEBUG ? $ex->getMessage() : '操作失败，请稍后重试');
}
