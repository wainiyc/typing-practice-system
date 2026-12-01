<?php
require dirname(__DIR__) . '/includes/bootstrap.php';
require dirname(__DIR__) . '/includes/excel.php';

$admin = current_admin();
if (!$admin) {
    redirect(url('admin/login.php'));
}

$type    = isset($_REQUEST['type']) ? (string) $_REQUEST['type'] : '';
$gradeId = isset($_REQUEST['grade_id']) ? (int) $_REQUEST['grade_id'] : 0;
$classId = isset($_REQUEST['class_id']) ? (int) $_REQUEST['class_id'] : 0;

/* ---------------- 字词导入模板 ---------------- */
if ($type === 'template') {
    $rows = array(
        array('汉字', '拼音'),
        array('键盘', 'jianpan'),
        array('显示器', 'xianshiqi'),
        array('网络', 'wangluo'),
        array('人工智能', 'rengongzhineng'),
    );
    xlsx_send($rows, '字词导入模板.xlsx', '字词模板');
}

/* ---------------- 学生名单 ---------------- */
if ($type === 'students') {
    $sql = "SELECT s.student_no, s.name, g.name AS grade_name, c.name AS class_name, s.points, s.created_at
              FROM students s
              LEFT JOIN grades g ON g.id = s.grade_id
              LEFT JOIN classes c ON c.id = s.class_id
             WHERE s.deleted_at IS NULL";
    $params = array();
    if ($gradeId > 0) {
        $sql .= " AND s.grade_id = ?";
        $params[] = $gradeId;
    }
    $sql .= " ORDER BY s.student_no ASC";
    $list = db_all($sql, $params);

    $rows = array(array('学号', '姓名', '年级', '班级', '总积分', '注册时间'));
    foreach ($list as $s) {
        $rows[] = array(
            $s['student_no'],
            $s['name'],
            $s['grade_name'],
            $s['class_name'],
            (string) (int) $s['points'],
            date('Y-m-d H:i', strtotime($s['created_at'])),
        );
    }
    $gradeName = '';
    if ($gradeId > 0) {
        $gradeName = (string) db_val("SELECT name FROM grades WHERE id = ?", array($gradeId), '');
    }
    xlsx_send($rows, ($gradeName === '' ? '全校' : $gradeName) . '学生名单_' . date('Ymd') . '.xlsx', '学生名单');
}

/* ---------------- 班级成绩 ---------------- */
if ($type === 'class') {
    if ($classId <= 0) {
        header('Content-Type: text/html; charset=utf-8');
        echo '请先选择要导出的班级。<a href="' . htmlspecialchars(url('admin/export.php'), ENT_QUOTES, 'UTF-8') . '">返回</a>';
        exit;
    }
    $class = db_one(
        "SELECT c.*, g.name AS grade_name FROM classes c LEFT JOIN grades g ON g.id = c.grade_id WHERE c.id = ?",
        array($classId)
    );
    if (!$class) {
        header('Content-Type: text/html; charset=utf-8');
        echo '班级不存在。';
        exit;
    }

    $students = db_all(
        "SELECT s.*, (SELECT COUNT(*) FROM practice_records r WHERE r.student_id = s.id) AS times
           FROM students s
          WHERE s.class_id = ? AND s.deleted_at IS NULL
          ORDER BY s.student_no ASC",
        array($classId)
    );

    $courses = db_all(
        "SELECT id, title FROM courses WHERE grade_id = ? AND deleted_at IS NULL ORDER BY sort ASC, id ASC",
        array((int) $class['grade_id'])
    );

    $bestMap = array();
    if (count($courses) > 0) {
        $ids = array();
        foreach ($courses as $c) { $ids[] = (int) $c['id']; }
        $in = implode(',', array_fill(0, count($ids), '?'));
        $rowsBest = db_all(
            "SELECT student_id, course_id, MIN(duration_ms) AS ms, COUNT(*) AS times
               FROM practice_records
              WHERE course_id IN ($in) AND is_pass = 1
              GROUP BY student_id, course_id",
            $ids
        );
        foreach ($rowsBest as $b) {
            $bestMap[(int) $b['student_id']][(int) $b['course_id']] = $b;
        }
    }

    $header = array('序号', '学号', '姓名', '总积分', '练习次数');
    foreach ($courses as $c) {
        $header[] = $c['title'] . '（用时/秒）';
    }

    $rows = array($header);
    $i = 0;
    foreach ($students as $s) {
        $i++;
        $line = array(
            (string) $i,
            $s['student_no'],
            $s['name'],
            (string) (int) $s['points'],
            (string) (int) $s['times'],
        );
        foreach ($courses as $c) {
            $cid = (int) $c['id'];
            if (isset($bestMap[(int) $s['id']][$cid])) {
                $line[] = duration_text($bestMap[(int) $s['id']][$cid]['ms']);
            } else {
                $line[] = '未完成';
            }
        }
        $rows[] = $line;
    }

    // 班级汇总行
    $avg = array('', '', '班级平均/完成人数', '', '');
    foreach ($courses as $c) {
        $cid = (int) $c['id'];
        $sum = 0;
        $cnt = 0;
        foreach ($students as $s) {
            if (isset($bestMap[(int) $s['id']][$cid])) {
                $sum += (int) $bestMap[(int) $s['id']][$cid]['ms'];
                $cnt++;
            }
        }
        $avg[] = $cnt > 0 ? ('平均 ' . duration_text((int) round($sum / $cnt)) . ' 秒 / ' . $cnt . ' 人完成') : '0 人完成';
    }
    $rows[] = $avg;

    $name = $class['grade_name'] . $class['name'] . '成绩_' . date('Ymd') . '.xlsx';
    xlsx_send($rows, $name, '班级成绩');
}

/* ---------------- 导出页面 ---------------- */
require __DIR__ . '/includes/layout.php';

$grades  = grade_list();
$allClasses = db_all(
    "SELECT c.id, c.name, c.grade_id, g.name AS grade_name,
            (SELECT COUNT(*) FROM students s WHERE s.class_id = c.id AND s.deleted_at IS NULL) AS student_count
       FROM classes c JOIN grades g ON g.id = c.grade_id
      ORDER BY g.sort ASC, c.sort ASC"
);
$totalStudents = (int) db_val("SELECT COUNT(*) FROM students WHERE deleted_at IS NULL", array(), 0);

admin_head('数据导出', 'export');
?>
<div class="two-panel">
  <section class="panel">
    <div class="panel-head"><h2>导出班级成绩</h2></div>
    <form class="export-form" method="get" action="<?php echo e(url('admin/export.php')); ?>">
      <input type="hidden" name="type" value="class">
      <label>选择班级</label>
      <select name="class_id" required>
        <option value="">请选择班级</option>
        <?php foreach ($allClasses as $c): ?>
          <option value="<?php echo (int) $c['id']; ?>"><?php echo e($c['grade_name'] . $c['name']); ?>（<?php echo (int) $c['student_count']; ?>人）</option>
        <?php endforeach; ?>
      </select>
      <p class="muted small">导出内容：学号、姓名、总积分、练习次数，以及该年级每门课程的最佳用时，最后一行附班级平均用时与完成人数。</p>
      <button type="submit" class="a-btn a-primary">导出为 Excel</button>
    </form>
  </section>

  <section class="panel">
    <div class="panel-head"><h2>导出学生名单</h2></div>
    <form class="export-form" method="get" action="<?php echo e(url('admin/export.php')); ?>">
      <input type="hidden" name="type" value="students">
      <label>范围</label>
      <select name="grade_id">
        <option value="0">全校（共 <?php echo $totalStudents; ?> 人）</option>
        <?php foreach ($grades as $g): ?>
          <option value="<?php echo (int) $g['id']; ?>"><?php echo e($g['name']); ?></option>
        <?php endforeach; ?>
      </select>
      <p class="muted small">导出内容：学号、姓名、年级、班级、总积分、注册时间。学号为文本格式，不会丢失前导 0。</p>
      <button type="submit" class="a-btn a-primary">导出为 Excel</button>
    </form>
  </section>
</div>

<section class="panel">
  <div class="panel-head"><h2>字词导入模板</h2></div>
  <p class="page-desc" style="margin-top:0">
    批量录入课程字词时，请先下载模板。模板共两列：<b>第一列汉字</b>（纯中文，无标点）、<b>第二列拼音</b>（纯小写字母，无声调、无空格）。
    导入时系统会自动跳过格式错误的行，并提示跳过数量。
  </p>
  <a class="a-btn" href="<?php echo e(url('admin/export.php?type=template')); ?>">下载 Excel 模板</a>
</section>
<?php admin_foot(); ?>
