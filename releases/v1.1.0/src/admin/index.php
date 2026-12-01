<?php
require dirname(__DIR__) . '/includes/bootstrap.php';
require __DIR__ . '/includes/layout.php';

$admin = require_admin();

$studentCount  = (int) db_val("SELECT COUNT(*) FROM students WHERE deleted_at IS NULL", array(), 0);
$courseCount   = (int) db_val("SELECT COUNT(*) FROM courses WHERE deleted_at IS NULL", array(), 0);
$pubCount      = (int) db_val("SELECT COUNT(*) FROM courses WHERE deleted_at IS NULL AND status = 1", array(), 0);
$todayRecords  = (int) db_val("SELECT COUNT(*) FROM practice_records WHERE DATE(created_at) = CURDATE()", array(), 0);
$totalRecords  = (int) db_val("SELECT COUNT(*) FROM practice_records", array(), 0);
$pointSum      = (int) db_val("SELECT COALESCE(SUM(points),0) FROM students WHERE deleted_at IS NULL", array(), 0);
$delStudents   = (int) db_val("SELECT COUNT(*) FROM students WHERE deleted_at IS NOT NULL", array(), 0);
$delCourses    = (int) db_val("SELECT COUNT(*) FROM courses WHERE deleted_at IS NOT NULL", array(), 0);
$lineCount     = (int) db_val("SELECT COUNT(*) FROM course_lines", array(), 0);

$recent = db_all(
    "SELECT r.*, s.name AS student_name, g.name AS grade_name, c.name AS class_name
       FROM practice_records r
       JOIN students s ON s.id = r.student_id
       LEFT JOIN grades g ON g.id = s.grade_id
       LEFT JOIN classes c ON c.id = s.class_id
      ORDER BY r.id DESC
      LIMIT 12"
);

$classTop = db_all(
    "SELECT g.name AS grade_name, c.name AS class_name,
            COUNT(DISTINCT r.student_id) AS active_count,
            COUNT(r.id) AS times
       FROM grades g
       JOIN classes c ON c.grade_id = g.id
       LEFT JOIN students s ON s.class_id = c.id AND s.deleted_at IS NULL
       LEFT JOIN practice_records r ON r.student_id = s.id
      GROUP BY g.id, c.id
      ORDER BY times DESC, g.sort ASC, c.sort ASC
      LIMIT 8"
);

admin_head('数据概览', 'index');
?>
<div class="stat-grid">
  <div class="stat-box"><span>在校学生</span><b><?php echo $studentCount; ?></b><em>人</em></div>
  <div class="stat-box"><span>课程总数</span><b><?php echo $courseCount; ?></b><em>门 · 已发布 <?php echo $pubCount; ?></em></div>
  <div class="stat-box"><span>今日练习</span><b><?php echo $todayRecords; ?></b><em>次</em></div>
  <div class="stat-box"><span>累计积分</span><b><?php echo $pointSum; ?></b><em>分</em></div>
  <div class="stat-box"><span>字词总数</span><b><?php echo $lineCount; ?></b><em>行</em></div>
  <div class="stat-box"><span>练习总次数</span><b><?php echo $totalRecords; ?></b><em>次</em></div>
</div>

<div class="two-panel">
  <section class="panel">
    <div class="panel-head">
      <h2>最近练习动态</h2>
      <a class="link" href="<?php echo e(url('admin/export.php')); ?>">导出数据 →</a>
    </div>
    <table class="admin-table">
      <thead><tr><th>学生</th><th>班级</th><th>课程</th><th>用时</th><th>时间</th></tr></thead>
      <tbody>
      <?php if (count($recent) === 0): ?>
        <tr><td colspan="5" class="empty">还没有练习数据</td></tr>
      <?php else: ?>
        <?php foreach ($recent as $r): ?>
          <tr>
            <td><b><?php echo e($r['student_name']); ?></b></td>
            <td class="muted"><?php echo e($r['grade_name'] . $r['class_name']); ?></td>
            <td><?php echo e($r['course_title']); ?></td>
            <td class="num"><?php echo e(duration_text($r['duration_ms'])); ?> 秒</td>
            <td class="muted"><?php echo e(date('m-d H:i', strtotime($r['created_at']))); ?></td>
          </tr>
        <?php endforeach; ?>
      <?php endif; ?>
      </tbody>
    </table>
  </section>

  <section class="panel">
    <div class="panel-head"><h2>班级练习热度</h2></div>
    <table class="admin-table">
      <thead><tr><th>班级</th><th>参与人数</th><th>练习次数</th></tr></thead>
      <tbody>
      <?php foreach ($classTop as $c): ?>
        <tr>
          <td><?php echo e($c['grade_name'] . $c['class_name']); ?></td>
          <td class="num"><?php echo (int) $c['active_count']; ?></td>
          <td class="num"><?php echo (int) $c['times']; ?></td>
        </tr>
      <?php endforeach; ?>
      <?php if (count($classTop) === 0): ?>
        <tr><td colspan="3" class="empty">暂无数据</td></tr>
      <?php endif; ?>
      </tbody>
    </table>
  </section>
</div>

<section class="panel">
  <div class="panel-head">
    <h2>快捷操作</h2>
  </div>
  <div class="quick-links">
    <a href="<?php echo e(url('admin/students.php')); ?>">学生管理 · 改姓名 / 调班级 / 加减积分</a>
    <a href="<?php echo e(url('admin/courses.php')); ?>">课程管理 · 新建课程 / 上下架 / 字词录入</a>
    <a href="<?php echo e(url('admin/grades.php')); ?>">年级与班级 · 增删改</a>
    <a href="<?php echo e(url('admin/recycle.php')); ?>">回收站 · 已删除 <?php echo $delStudents; ?> 名学生 / <?php echo $delCourses; ?> 门课程</a>
  </div>
</section>

<section class="panel">
  <div class="panel-head"><h2>系统信息</h2></div>
  <table class="admin-table info-table">
    <tr><th>程序版本</th><td>v1.0（原生 PHP + MySQL）</td></tr>
    <tr><th>服务器环境</th><td>PHP <?php echo e(PHP_VERSION); ?> / MySQL <?php echo e(db_val('SELECT VERSION()', array(), '-')); ?></td></tr>
    <tr><th>安装目录</th><td><?php echo e(APP_BASE === '' ? '/' : APP_BASE); ?></td></tr>
    <tr><th>安全锁</th><td><?php echo is_file(APP_ROOT . '/install.lock') ? '<span class="ok">install.lock 已存在，安装向导已锁定</span>' : '<span class="bad">未检测到 install.lock，存在重复安装风险</span>'; ?></td></tr>
  </table>
</section>
<?php admin_foot(); ?>
