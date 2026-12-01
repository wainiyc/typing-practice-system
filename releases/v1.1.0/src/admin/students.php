<?php
require dirname(__DIR__) . '/includes/bootstrap.php';
require __DIR__ . '/includes/layout.php';

$admin = require_admin();

$grades  = grade_list();
$allClasses = db_all(
    "SELECT c.id, c.name, c.grade_id, g.name AS grade_name
       FROM classes c JOIN grades g ON g.id = c.grade_id
      ORDER BY g.sort ASC, c.sort ASC"
);

$gradeId = isset($_GET['grade_id']) ? (int) $_GET['grade_id'] : 0;
$classId = isset($_GET['class_id']) ? (int) $_GET['class_id'] : 0;
$kw      = isset($_GET['kw']) ? trim((string) $_GET['kw']) : '';
$page    = isset($_GET['page']) ? (int) $_GET['page'] : 1;

$where  = "s.deleted_at IS NULL";
$params = array();
if ($gradeId > 0) {
    $where .= " AND s.grade_id = ?";
    $params[] = $gradeId;
}
if ($classId > 0) {
    $where .= " AND s.class_id = ?";
    $params[] = $classId;
}
if ($kw !== '') {
    $where .= " AND (s.name LIKE ? OR s.student_no LIKE ?)";
    $params[] = '%' . $kw . '%';
    $params[] = '%' . $kw . '%';
}

$total = (int) db_val("SELECT COUNT(*) FROM students s WHERE $where", $params, 0);
$pager = paginate($total, $page, 20);

$sql = "SELECT s.*, g.name AS grade_name, c.name AS class_name,
               (SELECT COUNT(*) FROM practice_records r WHERE r.student_id = s.id) AS times
          FROM students s
          LEFT JOIN grades g ON g.id = s.grade_id
          LEFT JOIN classes c ON c.id = s.class_id
         WHERE $where
         ORDER BY s.student_no ASC
         LIMIT " . (int) $pager['per'] . " OFFSET " . (int) $pager['offset'];
$students = db_all($sql, $params);

$qs = array();
if ($gradeId > 0) { $qs[] = 'grade_id=' . $gradeId; }
if ($classId > 0) { $qs[] = 'class_id=' . $classId; }
if ($kw !== '') { $qs[] = 'kw=' . urlencode($kw); }
$qsStr = implode('&', $qs);

$classOptions = array();
foreach ($allClasses as $c) {
    $classOptions[] = array(
        'value' => (int) $c['id'],
        'label' => $c['grade_name'] . $c['name'],
        'grade' => (int) $c['grade_id'],
    );
}

admin_head('学生管理', 'students');
?>
<div class="panel">
  <div class="panel-head">
    <h2>学生列表</h2>
    <form class="filter-form" method="get">
      <select name="grade_id" onchange="this.form.submit()">
        <option value="0">全部年级</option>
        <?php foreach ($grades as $g): ?>
          <option value="<?php echo (int) $g['id']; ?>" <?php echo $gradeId === (int) $g['id'] ? 'selected' : ''; ?>><?php echo e($g['name']); ?></option>
        <?php endforeach; ?>
      </select>
      <select name="class_id" onchange="this.form.submit()">
        <option value="0">全部班级</option>
        <?php foreach ($allClasses as $c): ?>
          <?php if ($gradeId > 0 && (int) $c['grade_id'] !== $gradeId) { continue; } ?>
          <option value="<?php echo (int) $c['id']; ?>" <?php echo $classId === (int) $c['id'] ? 'selected' : ''; ?>><?php echo e($c['name']); ?></option>
        <?php endforeach; ?>
      </select>
      <input type="text" name="kw" value="<?php echo e($kw); ?>" placeholder="姓名 / 学号">
      <button type="submit" class="a-btn">搜索</button>
      <?php if ($qsStr !== ''): ?><a class="a-btn" href="<?php echo e(url('admin/students.php')); ?>">重置</a><?php endif; ?>
    </form>
  </div>

  <table class="admin-table">
    <thead>
      <tr>
        <th style="width:110px">学号</th>
        <th style="width:140px">姓名</th>
        <th style="width:130px">年级</th>
        <th style="width:110px">班级</th>
        <th style="width:90px">积分</th>
        <th style="width:90px">练习次数</th>
        <th style="width:150px">注册时间</th>
        <th style="width:250px">操作</th>
      </tr>
    </thead>
    <tbody>
    <?php foreach ($students as $s): ?>
      <tr>
        <td class="mono"><?php echo e($s['student_no']); ?></td>
        <td><b><?php echo e($s['name']); ?></b></td>
        <td class="muted"><?php echo e($s['grade_name']); ?></td>
        <td class="muted"><?php echo e($s['class_name']); ?></td>
        <td class="num"><b><?php echo (int) $s['points']; ?></b></td>
        <td class="num"><?php echo (int) $s['times']; ?></td>
        <td class="muted"><?php echo e(date('Y-m-d H:i', strtotime($s['created_at']))); ?></td>
        <td class="ops">
          <button type="button" class="a-btn a-mini btn-edit"
                  data-id="<?php echo (int) $s['id']; ?>" data-name="<?php echo e($s['name']); ?>" data-class="<?php echo (int) $s['class_id']; ?>">编辑</button>
          <button type="button" class="a-btn a-mini btn-pwd"
                  data-id="<?php echo (int) $s['id']; ?>" data-name="<?php echo e($s['name']); ?>">密码</button>
          <button type="button" class="a-btn a-mini btn-points"
                  data-id="<?php echo (int) $s['id']; ?>" data-name="<?php echo e($s['name']); ?>" data-points="<?php echo (int) $s['points']; ?>">积分</button>
          <button type="button" class="a-btn a-mini a-danger btn-del"
                  data-id="<?php echo (int) $s['id']; ?>" data-name="<?php echo e($s['name']); ?>">删除</button>
        </td>
      </tr>
    <?php endforeach; ?>
    <?php if (count($students) === 0): ?>
      <tr><td colspan="8" class="empty">没有找到学生</td></tr>
    <?php endif; ?>
    </tbody>
  </table>

  <?php admin_pager($pager, url('admin/students.php'), $qsStr); ?>
</div>

<p class="page-desc">
  提示：修改班级后学号不变，排行榜上显示的班级会立即变为新班级；删除学生只移入回收站，可随时恢复。
</p>

<script>
(function () {
  var classOptions = <?php echo json_encode($classOptions, JSON_UNESCAPED_UNICODE); ?>;

  function refresh() { setTimeout(function () { location.reload(); }, 350); }

  document.querySelectorAll('.btn-edit').forEach(function (b) {
    b.addEventListener('click', function () {
      Admin.form({
        title: '编辑学生',
        desc: '学号终身不变，修改班级只影响排行榜与课程显示。',
        fields: [
          { name: 'id', type: 'static', label: '学生ID', value: b.getAttribute('data-id') },
          { name: 'name', label: '姓名', value: b.getAttribute('data-name'), required: true },
          { name: 'class_id', label: '所属班级', type: 'select', options: classOptions, value: b.getAttribute('data-class'), required: true }
        ],
        onSubmit: function (v) {
          return Admin.api('student_save', v).then(function (res) {
            if (!res.ok) { throw new Error(res.msg); }
            Admin.toast(res.msg); refresh(); Admin.close();
          });
        }
      });
    });
  });

  document.querySelectorAll('.btn-pwd').forEach(function (b) {
    b.addEventListener('click', function () {
      Admin.api('student_password', { id: b.getAttribute('data-id'), mode: 'view' }).then(function (res) {
        if (!res.ok) { Admin.toast(res.msg); return; }
        Admin.form({
          title: '密码管理 · ' + b.getAttribute('data-name'),
          desc: '当前密码：<b class="pw-show">' + Admin.esc(res.password) + '</b>',
          fields: [
            { name: 'id', type: 'static', label: '学生ID', value: b.getAttribute('data-id') },
            { name: 'password', label: '新密码（留空则随机生成6位数字）', value: '', placeholder: '例如 123456' }
          ],
          submitText: '重置密码',
          onSubmit: function (v) {
            v.mode = 'reset';
            return Admin.api('student_password', v).then(function (r) {
              if (!r.ok) { throw new Error(r.msg); }
              Admin.toast('新密码：' + r.password);
              refresh();
              Admin.close();
            });
          }
        });
      });
    });
  });

  document.querySelectorAll('.btn-points').forEach(function (b) {
    b.addEventListener('click', function () {
      Admin.form({
        title: '调整积分 · ' + b.getAttribute('data-name'),
        desc: '当前积分：<b>' + b.getAttribute('data-points') + '</b> 分。调整后学生会在下次结算时看到原因。',
        fields: [
          { name: 'id', type: 'static', label: '学生ID', value: b.getAttribute('data-id') },
          {
            name: 'op', label: '操作', type: 'select', value: 'add',
            options: [{ value: 'add', label: '增加积分' }, { value: 'sub', label: '减少积分' }]
          },
          { name: 'amount', label: '积分数量', type: 'number', value: 1, required: true },
          { name: 'reason', label: '调整原因（必填）', value: '', placeholder: '如：课堂表现优秀', required: true }
        ],
        submitText: '确认调整',
        onSubmit: function (v) {
          var n = Math.abs(parseInt(v.amount, 10) || 0);
          if (n <= 0) { throw new Error('请输入正确的积分数量'); }
          var delta = (v.op === 'sub') ? -n : n;
          return Admin.api('student_points', { id: v.id, delta: delta, reason: v.reason }).then(function (r) {
            if (!r.ok) { throw new Error(r.msg); }
            Admin.toast(r.msg);
            refresh();
            Admin.close();
          });
        }
      });
    });
  });

  document.querySelectorAll('.btn-del').forEach(function (b) {
    b.addEventListener('click', function () {
      Admin.confirm({
        title: '删除学生',
        text: '确定把「' + b.getAttribute('data-name') + '」移入回收站吗？<br>历史成绩与积分不会被删除，可在回收站恢复。',
        okText: '移入回收站',
        onOk: function () {
          return Admin.api('student_delete', { id: b.getAttribute('data-id') }).then(function (r) {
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
