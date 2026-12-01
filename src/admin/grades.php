<?php
require dirname(__DIR__) . '/includes/bootstrap.php';
require __DIR__ . '/includes/layout.php';

$admin = require_admin();

$grades = db_all(
    "SELECT g.*,
            (SELECT COUNT(*) FROM classes c WHERE c.grade_id = g.id) AS class_count,
            (SELECT COUNT(*) FROM students s WHERE s.grade_id = g.id AND s.deleted_at IS NULL) AS student_count
       FROM grades g
      ORDER BY g.sort ASC, g.code ASC"
);

$filterGrade = isset($_GET['grade_id']) ? (int) $_GET['grade_id'] : 0;
$sql = "SELECT c.*, g.name AS grade_name,
               (SELECT COUNT(*) FROM students s WHERE s.class_id = c.id AND s.deleted_at IS NULL) AS student_count
          FROM classes c
          JOIN grades g ON g.id = c.grade_id";
$params = array();
if ($filterGrade > 0) {
    $sql .= " WHERE c.grade_id = ?";
    $params[] = $filterGrade;
}
$sql .= " ORDER BY g.sort ASC, c.sort ASC, c.code ASC";
$classes = db_all($sql, $params);

$gradeOptions = array();
$classOptions = array();
foreach ($grades as $g) {
    $gradeOptions[] = array('value' => (int) $g['id'], 'label' => $g['name'] . '（代码 ' . $g['code'] . '）');
}
foreach ($grades as $g) {
    foreach ($classes as $c) {
        if ((int) $c['grade_id'] === (int) $g['id']) {
            $classOptions[] = array(
                'value' => (int) $c['id'],
                'label' => $g['name'] . $c['name'],
                'grade' => (int) $g['id'],
            );
        }
    }
}
// 补全未在当前筛选结果中的班级
if ($filterGrade > 0) {
    $allClasses = db_all("SELECT c.id, c.name, c.grade_id, g.name AS grade_name FROM classes c JOIN grades g ON g.id = c.grade_id ORDER BY g.sort, c.sort");
    $classOptions = array();
    foreach ($allClasses as $c) {
        $classOptions[] = array('value' => (int) $c['id'], 'label' => $c['grade_name'] . $c['name'], 'grade' => (int) $c['grade_id']);
    }
}

admin_head('年级与班级', 'grades');
?>
<p class="page-desc">年级决定学号前两位，班级决定学号第 3-4 位。班级下还有学生时禁止删除。</p>

<section class="panel">
  <div class="panel-head">
    <h2>年级</h2>
    <button type="button" class="a-btn a-primary" id="btnAddGrade">+ 新增年级</button>
  </div>
  <table class="admin-table">
    <thead>
      <tr><th style="width:90px">ID</th><th>年级名称</th><th style="width:120px">代码</th><th style="width:110px">班级数</th><th style="width:110px">学生数</th><th style="width:190px">操作</th></tr>
    </thead>
    <tbody>
    <?php foreach ($grades as $g): ?>
      <tr>
        <td class="muted"><?php echo (int) $g['id']; ?></td>
        <td><b><?php echo e($g['name']); ?></b></td>
        <td class="num"><?php echo sprintf('%02d', (int) $g['code']); ?></td>
        <td class="num"><?php echo (int) $g['class_count']; ?></td>
        <td class="num"><?php echo (int) $g['student_count']; ?></td>
        <td class="ops">
          <button type="button" class="a-btn a-mini btn-grade-edit"
                  data-id="<?php echo (int) $g['id']; ?>" data-name="<?php echo e($g['name']); ?>" data-code="<?php echo (int) $g['code']; ?>">编辑</button>
          <button type="button" class="a-btn a-mini a-danger btn-grade-del" data-id="<?php echo (int) $g['id']; ?>" data-name="<?php echo e($g['name']); ?>">删除</button>
        </td>
      </tr>
    <?php endforeach; ?>
    <?php if (count($grades) === 0): ?>
      <tr><td colspan="6" class="empty">还没有年级，请先新增</td></tr>
    <?php endif; ?>
    </tbody>
  </table>
</section>

<section class="panel">
  <div class="panel-head">
    <h2>班级</h2>
    <div class="panel-tools">
      <form method="get" class="inline-form">
        <select name="grade_id" onchange="this.form.submit()">
          <option value="0">全部年级</option>
          <?php foreach ($grades as $g): ?>
            <option value="<?php echo (int) $g['id']; ?>" <?php echo $filterGrade === (int) $g['id'] ? 'selected' : ''; ?>><?php echo e($g['name']); ?></option>
          <?php endforeach; ?>
        </select>
      </form>
      <button type="button" class="a-btn a-primary" id="btnAddClass">+ 新增班级</button>
    </div>
  </div>
  <table class="admin-table">
    <thead>
      <tr><th style="width:90px">ID</th><th>所属年级</th><th>班级名称</th><th style="width:120px">代码</th><th style="width:110px">学生数</th><th style="width:190px">操作</th></tr>
    </thead>
    <tbody>
    <?php foreach ($classes as $c): ?>
      <tr>
        <td class="muted"><?php echo (int) $c['id']; ?></td>
        <td><?php echo e($c['grade_name']); ?></td>
        <td><b><?php echo e($c['name']); ?></b></td>
        <td class="num"><?php echo sprintf('%02d', (int) $c['code']); ?></td>
        <td class="num"><?php echo (int) $c['student_count']; ?></td>
        <td class="ops">
          <button type="button" class="a-btn a-mini btn-class-edit"
                  data-id="<?php echo (int) $c['id']; ?>" data-name="<?php echo e($c['name']); ?>"
                  data-code="<?php echo (int) $c['code']; ?>" data-grade="<?php echo (int) $c['grade_id']; ?>">编辑</button>
          <button type="button" class="a-btn a-mini a-danger btn-class-del"
                  data-id="<?php echo (int) $c['id']; ?>" data-name="<?php echo e($c['grade_name'] . $c['name']); ?>"
                  data-count="<?php echo (int) $c['student_count']; ?>">删除</button>
        </td>
      </tr>
    <?php endforeach; ?>
    <?php if (count($classes) === 0): ?>
      <tr><td colspan="6" class="empty">还没有班级</td></tr>
    <?php endif; ?>
    </tbody>
  </table>
</section>

<script>
(function () {
  var gradeOptions = <?php echo json_encode($gradeOptions, JSON_UNESCAPED_UNICODE); ?>;
  var classOptions = <?php echo json_encode($classOptions, JSON_UNESCAPED_UNICODE); ?>;

  function refresh() { setTimeout(function () { location.reload(); }, 350); }

  document.getElementById('btnAddGrade').addEventListener('click', function () {
    Admin.form({
      title: '新增年级',
      fields: [
        { name: 'name', label: '年级名称', value: '', placeholder: '如 四年级', required: true },
        { name: 'code', label: '年级代码（学号前两位）', type: 'number', value: 4, required: true, hint: '如四年级填 04 对应的数字 4' }
      ],
      onSubmit: function (v) {
        return Admin.api('grade_save', v).then(function (res) {
          if (!res.ok) { throw new Error(res.msg); }
          Admin.toast(res.msg); refresh(); Admin.close();
        });
      }
    });
  });

  document.querySelectorAll('.btn-grade-edit').forEach(function (b) {
    b.addEventListener('click', function () {
      Admin.form({
        title: '编辑年级',
        fields: [
          { name: 'id', type: 'static', label: 'ID', value: b.getAttribute('data-id') },
          { name: 'name', label: '年级名称', value: b.getAttribute('data-name'), required: true },
          { name: 'code', label: '年级代码', type: 'number', value: b.getAttribute('data-code'), required: true, hint: '修改代码只影响新生学号，已生成学号不变' }
        ],
        onSubmit: function (v) {
          return Admin.api('grade_save', v).then(function (res) {
            if (!res.ok) { throw new Error(res.msg); }
            Admin.toast(res.msg); refresh(); Admin.close();
          });
        }
      });
    });
  });

  document.querySelectorAll('.btn-grade-del').forEach(function (b) {
    b.addEventListener('click', function () {
      Admin.confirm({
        title: '删除年级',
        text: '确定删除「' + b.getAttribute('data-name') + '」吗？<br>年级下还有班级或学生时无法删除。',
        okText: '删除',
        onOk: function () {
          return Admin.api('grade_delete', { id: b.getAttribute('data-id') }).then(function (res) {
            if (!res.ok) { throw new Error(res.msg); }
            Admin.toast(res.msg); refresh();
          });
        }
      });
    });
  });

  document.getElementById('btnAddClass').addEventListener('click', function () {
    Admin.form({
      title: '新增班级',
      fields: [
        { name: 'grade_id', label: '所属年级', type: 'select', options: gradeOptions, required: true },
        { name: 'name', label: '班级名称', value: '', placeholder: '如 五班', required: true },
        { name: 'code', label: '班级代码（1-9）', type: 'number', value: 5, required: true, hint: '用于学号第3-4位，如一班填 1' }
      ],
      onSubmit: function (v) {
        return Admin.api('class_save', v).then(function (res) {
          if (!res.ok) { throw new Error(res.msg); }
          Admin.toast(res.msg); refresh(); Admin.close();
        });
      }
    });
  });

  document.querySelectorAll('.btn-class-edit').forEach(function (b) {
    b.addEventListener('click', function () {
      Admin.form({
        title: '编辑班级',
        fields: [
          { name: 'id', type: 'static', label: 'ID', value: b.getAttribute('data-id') },
          { name: 'grade_id', label: '所属年级', type: 'select', options: gradeOptions, value: b.getAttribute('data-grade'), required: true },
          { name: 'name', label: '班级名称', value: b.getAttribute('data-name'), required: true },
          { name: 'code', label: '班级代码', type: 'number', value: b.getAttribute('data-code'), required: true }
        ],
        onSubmit: function (v) {
          return Admin.api('class_save', v).then(function (res) {
            if (!res.ok) { throw new Error(res.msg); }
            Admin.toast(res.msg); refresh(); Admin.close();
          });
        }
      });
    });
  });

  document.querySelectorAll('.btn-class-del').forEach(function (b) {
    b.addEventListener('click', function () {
      var cnt = parseInt(b.getAttribute('data-count'), 10);
      if (cnt > 0) {
        Admin.confirm({
          title: '无法删除',
          text: '「' + b.getAttribute('data-name') + '」下还有 <b>' + cnt + '</b> 名学生，<b>禁止删除</b>。<br>请先把学生转到其他班级。',
          okText: '知道了',
          onOk: function () {}
        });
        return;
      }
      Admin.confirm({
        title: '删除班级',
        text: '确定删除「' + b.getAttribute('data-name') + '」吗？该操作不可撤销。',
        okText: '删除',
        onOk: function () {
          return Admin.api('class_delete', { id: b.getAttribute('data-id') }).then(function (res) {
            if (!res.ok) { throw new Error(res.msg); }
            Admin.toast(res.msg); refresh();
          });
        }
      });
    });
  });
})();
</script>
<?php admin_foot(); ?>
