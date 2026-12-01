<?php
require dirname(__DIR__) . '/includes/bootstrap.php';
require __DIR__ . '/includes/layout.php';

$admin = require_admin();

$grades  = grade_list();
$gradeId = isset($_GET['grade_id']) ? (int) $_GET['grade_id'] : 0;
$status  = isset($_GET['status']) ? (string) $_GET['status'] : '';
$page    = isset($_GET['page']) ? (int) $_GET['page'] : 1;

$where  = "c.deleted_at IS NULL";
$params = array();
if ($gradeId > 0) {
    $where .= " AND c.grade_id = ?";
    $params[] = $gradeId;
}
if ($status === '0' || $status === '1') {
    $where .= " AND c.status = ?";
    $params[] = (int) $status;
}

$total = (int) db_val("SELECT COUNT(*) FROM courses c WHERE $where", $params, 0);
$pager = paginate($total, $page, 15);

$sql = "SELECT c.*, g.name AS grade_name,
               (SELECT COUNT(*) FROM course_lines l WHERE l.course_id = c.id) AS line_count,
               (SELECT COUNT(*) FROM practice_records r WHERE r.course_id = c.id) AS record_count
          FROM courses c
          LEFT JOIN grades g ON g.id = c.grade_id
         WHERE $where
         ORDER BY g.sort ASC, c.sort ASC, c.id ASC
         LIMIT " . (int) $pager['per'] . " OFFSET " . (int) $pager['offset'];
$courses = db_all($sql, $params);

$qs = array();
if ($gradeId > 0) { $qs[] = 'grade_id=' . $gradeId; }
if ($status === '0' || $status === '1') { $qs[] = 'status=' . $status; }
$qsStr = implode('&', $qs);

$gradeOptions = array();
foreach ($grades as $g) {
    $gradeOptions[] = array('value' => (int) $g['id'], 'label' => $g['name']);
}

admin_head('课程管理', 'courses');
?>
<div class="panel">
  <div class="panel-head">
    <h2>课程列表</h2>
    <div class="panel-tools">
      <form class="filter-form" method="get">
        <select name="grade_id" onchange="this.form.submit()">
          <option value="0">全部年级</option>
          <?php foreach ($grades as $g): ?>
            <option value="<?php echo (int) $g['id']; ?>" <?php echo $gradeId === (int) $g['id'] ? 'selected' : ''; ?>><?php echo e($g['name']); ?></option>
          <?php endforeach; ?>
        </select>
        <select name="status" onchange="this.form.submit()">
          <option value="">全部状态</option>
          <option value="1" <?php echo $status === '1' ? 'selected' : ''; ?>>已发布</option>
          <option value="0" <?php echo $status === '0' ? 'selected' : ''; ?>>草稿</option>
        </select>
        <?php if ($qsStr !== ''): ?><a class="a-btn" href="<?php echo e(url('admin/courses.php')); ?>">重置</a><?php endif; ?>
      </form>
      <button type="button" class="a-btn a-primary" id="btnAddCourse">+ 新建课程</button>
    </div>
  </div>

  <table class="admin-table">
    <thead>
      <tr>
        <th style="width:60px">ID</th>
        <th>课程名称</th>
        <th style="width:110px">年级</th>
        <th style="width:90px">字词行</th>
        <th style="width:90px">练习数</th>
        <th style="width:100px">状态</th>
        <th style="width:140px">创建时间</th>
        <th style="width:300px">操作</th>
      </tr>
    </thead>
    <tbody>
    <?php foreach ($courses as $c): ?>
      <tr>
        <td class="muted"><?php echo (int) $c['id']; ?></td>
        <td>
          <b><?php echo e($c['title']); ?></b>
          <?php if ($c['intro'] !== null && $c['intro'] !== ''): ?>
            <div class="sub"><?php echo e($c['intro']); ?></div>
          <?php endif; ?>
        </td>
        <td class="muted"><?php echo e($c['grade_name']); ?></td>
        <td class="num"><?php echo (int) $c['line_count']; ?></td>
        <td class="num"><?php echo (int) $c['record_count']; ?></td>
        <td>
          <?php if ((int) $c['status'] === 1): ?>
            <span class="badge ok">已发布</span>
          <?php else: ?>
            <span class="badge">草稿</span>
          <?php endif; ?>
        </td>
        <td class="muted"><?php echo e(date('Y-m-d', strtotime($c['created_at']))); ?></td>
        <td class="ops">
          <a class="a-btn a-mini a-primary" href="<?php echo e(url('admin/words.php?course_id=' . (int) $c['id'])); ?>">字词管理</a>
          <button type="button" class="a-btn a-mini btn-course-edit"
                  data-id="<?php echo (int) $c['id']; ?>" data-title="<?php echo e($c['title']); ?>"
                  data-intro="<?php echo e($c['intro']); ?>" data-grade="<?php echo (int) $c['grade_id']; ?>"
                  data-status="<?php echo (int) $c['status']; ?>">编辑</button>
          <button type="button" class="a-btn a-mini btn-course-status"
                  data-id="<?php echo (int) $c['id']; ?>" data-status="<?php echo (int) $c['status']; ?>"
                  data-title="<?php echo e($c['title']); ?>"><?php echo (int) $c['status'] === 1 ? '下架' : '发布'; ?></button>
          <button type="button" class="a-btn a-mini a-danger btn-course-del"
                  data-id="<?php echo (int) $c['id']; ?>" data-title="<?php echo e($c['title']); ?>">删除</button>
        </td>
      </tr>
    <?php endforeach; ?>
    <?php if (count($courses) === 0): ?>
      <tr><td colspan="8" class="empty">还没有课程，点击右上角「新建课程」开始</td></tr>
    <?php endif; ?>
    </tbody>
  </table>

  <?php admin_pager($pager, url('admin/courses.php'), $qsStr); ?>
</div>

<p class="page-desc">
  课程下架或删除<b>不会扣除</b>学生已获得的积分，历史成绩全部保留。删除的课程进入回收站，可恢复或彻底清除。
</p>

<script>
(function () {
  var gradeOptions = <?php echo json_encode($gradeOptions, JSON_UNESCAPED_UNICODE); ?>;
  var statusOptions = [{ value: '1', label: '已发布' }, { value: '0', label: '草稿（学生不可见）' }];

  function refresh() { setTimeout(function () { location.reload(); }, 350); }

  document.getElementById('btnAddCourse').addEventListener('click', function () {
    Admin.form({
      title: '新建课程',
      fields: [
        { name: 'title', label: '课程名称', value: '', placeholder: '如 认识键盘', required: true },
        { name: 'intro', label: '课程简介', type: 'textarea', value: '', placeholder: '一句话介绍这门课（可留空）' },
        { name: 'grade_id', label: '所属年级', type: 'select', options: gradeOptions, required: true },
        { name: 'status', label: '状态', type: 'select', options: statusOptions, value: '0', hint: '草稿学生看不到；录入字词后再发布' }
      ],
      submitText: '创建并录入字词',
      onSubmit: function (v) {
        return Admin.api('course_save', v).then(function (res) {
          if (!res.ok) { throw new Error(res.msg); }
          window.location.href = '<?php echo e(url('admin/words.php')); ?>?course_id=' + res.id;
        });
      }
    });
  });

  document.querySelectorAll('.btn-course-edit').forEach(function (b) {
    b.addEventListener('click', function () {
      Admin.form({
        title: '编辑课程',
        fields: [
          { name: 'id', type: 'static', label: '课程ID', value: b.getAttribute('data-id') },
          { name: 'title', label: '课程名称', value: b.getAttribute('data-title'), required: true },
          { name: 'intro', label: '课程简介', type: 'textarea', value: b.getAttribute('data-intro') },
          { name: 'grade_id', label: '所属年级', type: 'select', options: gradeOptions, value: b.getAttribute('data-grade'), required: true },
          { name: 'status', label: '状态', type: 'select', options: statusOptions, value: b.getAttribute('data-status') }
        ],
        onSubmit: function (v) {
          return Admin.api('course_save', v).then(function (res) {
            if (!res.ok) { throw new Error(res.msg); }
            Admin.toast(res.msg); refresh(); Admin.close();
          });
        }
      });
    });
  });

  document.querySelectorAll('.btn-course-status').forEach(function (b) {
    b.addEventListener('click', function () {
      var cur = b.getAttribute('data-status');
      var next = cur === '1' ? 0 : 1;
      Admin.api('course_status', { id: b.getAttribute('data-id'), status: next }).then(function (res) {
        if (!res.ok) { Admin.toast(res.msg); return; }
        Admin.toast(res.msg);
        refresh();
      });
    });
  });

  document.querySelectorAll('.btn-course-del').forEach(function (b) {
    b.addEventListener('click', function () {
      Admin.confirm({
        title: '删除课程',
        text: '确定把《' + b.getAttribute('data-title') + '》移入回收站吗？<br>学生已获得的积分和历史成绩<b>不会受影响</b>。',
        okText: '移入回收站',
        onOk: function () {
          return Admin.api('course_delete', { id: b.getAttribute('data-id') }).then(function (r) {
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
