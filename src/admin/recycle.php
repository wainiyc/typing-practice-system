<?php
require dirname(__DIR__) . '/includes/bootstrap.php';
require __DIR__ . '/includes/layout.php';

$admin = require_admin();

$tab = (isset($_GET['tab']) && $_GET['tab'] === 'course') ? 'course' : 'student';

$deletedStudents = db_all(
    "SELECT s.*, g.name AS grade_name, c.name AS class_name,
            (SELECT COUNT(*) FROM practice_records r WHERE r.student_id = s.id) AS times
       FROM students s
       LEFT JOIN grades g ON g.id = s.grade_id
       LEFT JOIN classes c ON c.id = s.class_id
      WHERE s.deleted_at IS NOT NULL
      ORDER BY s.deleted_at DESC"
);

$deletedCourses = db_all(
    "SELECT c.*, g.name AS grade_name,
            (SELECT COUNT(*) FROM course_lines l WHERE l.course_id = c.id) AS line_count,
            (SELECT COUNT(*) FROM practice_records r WHERE r.course_id = c.id) AS record_count
       FROM courses c
       LEFT JOIN grades g ON g.id = c.grade_id
      WHERE c.deleted_at IS NOT NULL
      ORDER BY c.deleted_at DESC"
);

admin_head('回收站', 'recycle');
?>
<div class="tabs-bar">
  <a class="tab-item <?php echo $tab === 'student' ? 'active' : ''; ?>" href="<?php echo e(url('admin/recycle.php?tab=student')); ?>">已删除学生 <b><?php echo count($deletedStudents); ?></b></a>
  <a class="tab-item <?php echo $tab === 'course' ? 'active' : ''; ?>" href="<?php echo e(url('admin/recycle.php?tab=course')); ?>">已删除课程 <b><?php echo count($deletedCourses); ?></b></a>
</div>

<?php if ($tab === 'student'): ?>
<div class="panel">
  <div class="panel-head">
    <h2>已删除学生</h2>
    <span class="muted">回收站永久保留，可随时恢复；彻底清除会同时删除该生的成绩与积分流水</span>
  </div>
  <table class="admin-table">
    <thead>
      <tr><th style="width:110px">学号</th><th style="width:140px">姓名</th><th style="width:180px">原班级</th>
          <th style="width:90px">积分</th><th style="width:90px">练习数</th><th style="width:160px">删除时间</th><th style="width:220px">操作</th></tr>
    </thead>
    <tbody>
    <?php foreach ($deletedStudents as $s): ?>
      <tr>
        <td class="mono"><?php echo e($s['student_no']); ?></td>
        <td><b><?php echo e($s['name']); ?></b></td>
        <td class="muted"><?php echo e($s['grade_name'] . $s['class_name']); ?></td>
        <td class="num"><?php echo (int) $s['points']; ?></td>
        <td class="num"><?php echo (int) $s['times']; ?></td>
        <td class="muted"><?php echo e(date('Y-m-d H:i', strtotime($s['deleted_at']))); ?></td>
        <td class="ops">
          <button type="button" class="a-btn a-mini btn-restore-stu" data-id="<?php echo (int) $s['id']; ?>" data-name="<?php echo e($s['name']); ?>">恢复</button>
          <button type="button" class="a-btn a-mini a-danger btn-purge-stu" data-id="<?php echo (int) $s['id']; ?>" data-name="<?php echo e($s['name']); ?>">彻底清除</button>
        </td>
      </tr>
    <?php endforeach; ?>
    <?php if (count($deletedStudents) === 0): ?>
      <tr><td colspan="7" class="empty">回收站里没有学生</td></tr>
    <?php endif; ?>
    </tbody>
  </table>
</div>
<?php else: ?>
<div class="panel">
  <div class="panel-head">
    <h2>已删除课程</h2>
    <span class="muted">彻底清除会删除课程与字词，学生历史成绩仍保留</span>
  </div>
  <table class="admin-table">
    <thead>
      <tr><th style="width:60px">ID</th><th>课程名称</th><th style="width:120px">年级</th>
          <th style="width:90px">字词行</th><th style="width:90px">练习数</th><th style="width:160px">删除时间</th><th style="width:220px">操作</th></tr>
    </thead>
    <tbody>
    <?php foreach ($deletedCourses as $c): ?>
      <tr>
        <td class="muted"><?php echo (int) $c['id']; ?></td>
        <td><b><?php echo e($c['title']); ?></b></td>
        <td class="muted"><?php echo e($c['grade_name']); ?></td>
        <td class="num"><?php echo (int) $c['line_count']; ?></td>
        <td class="num"><?php echo (int) $c['record_count']; ?></td>
        <td class="muted"><?php echo e(date('Y-m-d H:i', strtotime($c['deleted_at']))); ?></td>
        <td class="ops">
          <button type="button" class="a-btn a-mini btn-restore-course" data-id="<?php echo (int) $c['id']; ?>" data-title="<?php echo e($c['title']); ?>">恢复</button>
          <button type="button" class="a-btn a-mini a-danger btn-purge-course" data-id="<?php echo (int) $c['id']; ?>" data-title="<?php echo e($c['title']); ?>">彻底清除</button>
        </td>
      </tr>
    <?php endforeach; ?>
    <?php if (count($deletedCourses) === 0): ?>
      <tr><td colspan="7" class="empty">回收站里没有课程</td></tr>
    <?php endif; ?>
    </tbody>
  </table>
</div>
<?php endif; ?>

<script>
(function () {
  function refresh() { setTimeout(function () { location.reload(); }, 350); }

  document.querySelectorAll('.btn-restore-stu').forEach(function (b) {
    b.addEventListener('click', function () {
      Admin.api('student_restore', { id: b.getAttribute('data-id') }).then(function (r) {
        Admin.toast(r.msg);
        if (r.ok) { refresh(); }
      });
    });
  });

  document.querySelectorAll('.btn-purge-stu').forEach(function (b) {
    b.addEventListener('click', function () {
      Admin.confirm({
        title: '彻底清除学生',
        text: '确定彻底清除「' + b.getAttribute('data-name') + '」吗？<br><b>该操作不可恢复</b>，将同时删除其全部成绩与积分流水。',
        okText: '彻底清除',
        onOk: function () {
          return Admin.api('student_purge', { id: b.getAttribute('data-id') }).then(function (r) {
            if (!r.ok) { throw new Error(r.msg); }
            Admin.toast(r.msg); refresh();
          });
        }
      });
    });
  });

  document.querySelectorAll('.btn-restore-course').forEach(function (b) {
    b.addEventListener('click', function () {
      Admin.api('course_restore', { id: b.getAttribute('data-id') }).then(function (r) {
        Admin.toast(r.msg);
        if (r.ok) { refresh(); }
      });
    });
  });

  document.querySelectorAll('.btn-purge-course').forEach(function (b) {
    b.addEventListener('click', function () {
      Admin.confirm({
        title: '彻底清除课程',
        text: '确定彻底清除《' + b.getAttribute('data-title') + '》吗？<br><b>该操作不可恢复</b>，课程与字词将被删除，学生历史成绩仍保留。',
        okText: '彻底清除',
        onOk: function () {
          return Admin.api('course_purge', { id: b.getAttribute('data-id') }).then(function (r) {
            if (!r.ok) { throw new Error(r.msg); }
            Admin.toast(r.msg); refresh();
          });
        }
      });
    });
  });
})();
</script>
<?php admin_foot(); ?>
