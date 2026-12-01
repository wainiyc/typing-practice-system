<?php
/**
 * 公共函数库
 */

/* ============ 输出 ============ */

function e($v)
{
    return htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8');
}

function json_out($data, $httpCode = 200)
{
    if (!headers_sent()) {
        http_response_code($httpCode);
        header('Content-Type: application/json; charset=utf-8');
        header('Cache-Control: no-store, no-cache, must-revalidate');
    }
    echo json_encode($data, JSON_UNESCAPED_UNICODE);
    exit;
}

function api_ok($data = array())
{
    $data['ok'] = true;
    json_out($data);
}

function api_fail($msg, $extra = array())
{
    $extra['ok']  = false;
    $extra['msg'] = $msg;
    json_out($extra);
}

function redirect($path)
{
    header('Location: ' . $path);
    exit;
}

/** 拼接站点内链接，兼容子目录部署 */
function url($path = '')
{
    $base = defined('APP_BASE') ? APP_BASE : '';
    $path = ltrim((string) $path, '/');
    if ($path === '') {
        return $base === '' ? '/' : $base . '/';
    }
    return $base . '/' . $path;
}

/* ============ 会话 ============ */

function start_session()
{
    if (session_status() === PHP_SESSION_ACTIVE) {
        return;
    }
    // 不写入长效 Cookie：关闭浏览器即退出登录
    ini_set('session.use_strict_mode', '1');
    ini_set('session.use_only_cookies', '1');
    ini_set('session.cookie_httponly', '1');
    ini_set('session.gc_maxlifetime', '43200');
    session_name('XXTYPING');
    session_start();
}

/* ============ CSRF ============ */

function csrf_token()
{
    if (empty($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(16));
    }
    return $_SESSION['csrf'];
}

function csrf_field()
{
    return '<input type="hidden" name="csrf" value="' . e(csrf_token()) . '">';
}

function csrf_valid($token)
{
    return is_string($token) && $token !== '' && !empty($_SESSION['csrf']) && hash_equals($_SESSION['csrf'], $token);
}

function require_csrf()
{
    $token = isset($_POST['csrf']) ? $_POST['csrf'] : '';
    if (!csrf_valid($token)) {
        api_fail('页面已过期，请刷新页面后重试');
    }
}

/* ============ 学生登录态 ============ */

function current_student()
{
    static $cache = false;
    if ($cache !== false) {
        return $cache;
    }
    if (empty($_SESSION['sid'])) {
        $cache = null;
        return $cache;
    }
    $stu = db_one(
        "SELECT s.*, g.name AS grade_name, g.code AS grade_code, c.name AS class_name, c.code AS class_code
           FROM students s
           LEFT JOIN grades g ON g.id = s.grade_id
           LEFT JOIN classes c ON c.id = s.class_id
          WHERE s.id = ? AND s.deleted_at IS NULL",
        array((int) $_SESSION['sid'])
    );
    if (!$stu) {
        unset($_SESSION['sid']);
        $cache = null;
        return $cache;
    }
    $cache = $stu;
    return $cache;
}

function require_student()
{
    $stu = current_student();
    if (!$stu) {
        redirect(url('index.php'));
    }
    return $stu;
}

/* ============ 管理员登录态 ============ */

function current_admin()
{
    static $cache = false;
    if ($cache !== false) {
        return $cache;
    }
    if (empty($_SESSION['admin_id'])) {
        $cache = null;
        return $cache;
    }
    $row = db_one("SELECT * FROM admins WHERE id = ?", array((int) $_SESSION['admin_id']));
    $cache = $row ? $row : null;
    return $cache;
}

function require_admin()
{
    $admin = current_admin();
    if (!$admin) {
        redirect(url('admin/login.php'));
    }
    return $admin;
}

/* ============ 校验 ============ */

function is_hanzi_only($s)
{
    return is_string($s) && $s !== '' && preg_match('/^[\x{4E00}-\x{9FFF}]+$/u', $s) === 1;
}

function is_pinyin_only($s)
{
    return is_string($s) && $s !== '' && preg_match('/^[a-z]+$/', $s) === 1;
}

function is_digit_password($s)
{
    return is_string($s) && preg_match('/^\d{6}$/', $s) === 1;
}

function is_student_no($s)
{
    return is_string($s) && preg_match('/^\d{7}$/', $s) === 1;
}

function clean_name($s)
{
    $s = trim((string) $s);
    $s = preg_replace('/\s+/u', '', $s);
    return (string) $s;
}

/* ============ 学号 ============ */

/**
 * 生成学号：年级2位 + 班级2位 + 注册顺序3位
 * 顺序号取该班历史最大号 +1（删除的学生也占号，学号终身不复用）
 */
function next_student_no($gradeCode, $classCode)
{
    $prefix = sprintf('%02d%02d', (int) $gradeCode, (int) $classCode);
    $max = db_val(
        "SELECT MAX(CAST(SUBSTRING(student_no, 5, 3) AS UNSIGNED)) FROM students WHERE student_no LIKE ?",
        array($prefix . '%'),
        0
    );
    $seq = (int) $max + 1;
    if ($seq > 999) {
        return null;
    }
    return $prefix . sprintf('%03d', $seq);
}

/* ============ 业务数据 ============ */

function grade_list()
{
    return db_all("SELECT * FROM grades ORDER BY sort ASC, code ASC");
}

function class_list($gradeId = 0)
{
    if ($gradeId > 0) {
        return db_all("SELECT * FROM classes WHERE grade_id = ? ORDER BY sort ASC, code ASC", array($gradeId));
    }
    return db_all("SELECT * FROM classes ORDER BY grade_id ASC, sort ASC, code ASC");
}

function course_lines($courseId)
{
    return db_all("SELECT * FROM course_lines WHERE course_id = ? ORDER BY sort ASC, id ASC", array((int) $courseId));
}

function lines_total_chars($lines)
{
    $n = 0;
    foreach ($lines as $l) {
        $n += mb_strlen($l['content'], 'UTF-8');
    }
    return $n;
}

/** 课程时间排行榜（全校，按最佳用时升序，同成绩先达成者在前） */
function course_ranks($courseId)
{
    $rows = db_all(
        "SELECT s.id AS student_id, s.name, s.class_id, g.name AS grade_name, c.name AS class_name,
                b.ms, b.ts
           FROM (
                SELECT r.student_id, r.duration_ms AS ms, MIN(r.created_at) AS ts
                  FROM practice_records r
                  INNER JOIN (
                        SELECT student_id, MIN(duration_ms) AS m
                          FROM practice_records
                         WHERE course_id = ? AND is_pass = 1
                         GROUP BY student_id
                  ) x ON x.student_id = r.student_id AND x.m = r.duration_ms
                 WHERE r.course_id = ? AND r.is_pass = 1
                 GROUP BY r.student_id, r.duration_ms
           ) b
           INNER JOIN students s ON s.id = b.student_id
           LEFT JOIN grades g ON g.id = s.grade_id
           LEFT JOIN classes c ON c.id = s.class_id
          WHERE s.deleted_at IS NULL
          ORDER BY b.ms ASC, b.ts ASC",
        array((int) $courseId, (int) $courseId)
    );
    $rank = 0;
    foreach ($rows as $i => $r) {
        $rank++;
        $rows[$i]['rank'] = $rank;
    }
    return $rows;
}

/** 积分排行榜，可按年级 / 班级过滤 */
function points_ranks($gradeId = 0, $classId = 0)
{
    $sql = "SELECT s.id AS student_id, s.name, s.points, s.class_id, g.name AS grade_name, c.name AS class_name,
                   COALESCE((SELECT MAX(pl.created_at) FROM point_logs pl WHERE pl.student_id = s.id), s.created_at) AS reached_at
              FROM students s
              LEFT JOIN grades g ON g.id = s.grade_id
              LEFT JOIN classes c ON c.id = s.class_id
             WHERE s.deleted_at IS NULL";
    $params = array();
    if ($gradeId > 0) {
        $sql .= " AND s.grade_id = ?";
        $params[] = (int) $gradeId;
    }
    if ($classId > 0) {
        $sql .= " AND s.class_id = ?";
        $params[] = (int) $classId;
    }
    $sql .= " ORDER BY s.points DESC, reached_at ASC, s.id ASC";
    $rows = db_all($sql, $params);
    $rank = 0;
    foreach ($rows as $i => $r) {
        $rank++;
        $rows[$i]['rank'] = $rank;
    }
    return $rows;
}

/** 毫秒转“X 秒”展示 */
function duration_text($ms)
{
    $sec = round(((int) $ms) / 1000, 1);
    if ($sec == floor($sec)) {
        return (string) (int) $sec;
    }
    return number_format($sec, 1, '.', '');
}

function setting_get($key, $default = '')
{
    $v = db_val("SELECT svalue FROM settings WHERE skey = ?", array($key), null);
    return $v === null ? $default : $v;
}

function setting_set($key, $value)
{
    dbq(
        "INSERT INTO settings (skey, svalue) VALUES (?, ?) ON DUPLICATE KEY UPDATE svalue = VALUES(svalue)",
        array($key, (string) $value)
    );
}

/** 记录积分变动 */
function add_points($studentId, $delta, $reason, $source = 'system', $adminId = null)
{
    $delta = (int) $delta;
    if ($delta === 0) {
        return;
    }
    dbq("UPDATE students SET points = points + ? WHERE id = ?", array($delta, (int) $studentId));
    dbq(
        "INSERT INTO point_logs (student_id, delta, reason, source, admin_id, seen, created_at) VALUES (?, ?, ?, ?, ?, 0, ?)",
        array((int) $studentId, $delta, (string) $reason, (string) $source, $adminId, date('Y-m-d H:i:s'))
    );
}

/** 学生所在班级的全部学生数（分页用） */
function paginate($total, $page, $perPage)
{
    $page = max(1, (int) $page);
    $pages = (int) ceil($total / max(1, $perPage));
    if ($pages < 1) {
        $pages = 1;
    }
    if ($page > $pages) {
        $page = $pages;
    }
    return array('page' => $page, 'pages' => $pages, 'offset' => ($page - 1) * $perPage, 'per' => $perPage, 'total' => $total);
}
