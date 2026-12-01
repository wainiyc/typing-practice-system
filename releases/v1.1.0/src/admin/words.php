<?php
require dirname(__DIR__) . '/includes/bootstrap.php';
require dirname(__DIR__) . '/includes/excel.php';
require __DIR__ . '/includes/layout.php';

$admin = require_admin();

$courseId = isset($_REQUEST['course_id']) ? (int) $_REQUEST['course_id'] : 0;
$course = db_one(
    "SELECT c.*, g.name AS grade_name FROM courses c LEFT JOIN grades g ON g.id = c.grade_id WHERE c.id = ? AND c.deleted_at IS NULL",
    array($courseId)
);
if (!$course) {
    admin_head('字词管理', 'courses');
    echo '<div class="panel"><p class="empty">课程不存在或已删除，<a href="' . e(url('admin/courses.php')) . '">返回课程列表</a></p></div>';
    admin_foot();
    exit;
}

$importMsg = '';
$importErr = '';

/* ---------------- 批量导入 ---------------- */
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['do_import'])) {
    if (!csrf_valid(isset($_POST['csrf']) ? $_POST['csrf'] : '')) {
        $importErr = '页面已过期，请刷新后重试';
    } elseif (!isset($_FILES['file']) || $_FILES['file']['error'] !== UPLOAD_ERR_OK) {
        $importErr = '请选择要导入的 Excel 文件（.xlsx 或 .csv）';
    } else {
        $ext = strtolower(pathinfo($_FILES['file']['name'], PATHINFO_EXTENSION));
        if (!in_array($ext, array('xlsx', 'csv'), true)) {
            $importErr = '只支持 .xlsx 或 .csv 文件，如为 .xls 请先另存为 .xlsx';
        } elseif ($_FILES['file']['size'] > 5 * 1024 * 1024) {
            $importErr = '文件过大（上限 5MB）';
        } else {
            $dest = APP_ROOT . '/uploads/import_' . date('YmdHis') . '_' . mt_rand(1000, 9999) . '.' . $ext;
            if (!@move_uploaded_file($_FILES['file']['tmp_name'], $dest)) {
                $importErr = '文件上传失败，请检查 uploads 目录权限';
            } else {
                $read = xlsx_read_rows($dest);
                @unlink($dest);
                if (isset($read['error'])) {
                    $importErr = $read['error'];
                } else {
                    $rows = $read['rows'];
                    $okCount = 0;
                    $skipCount = 0;
                    $sort = (int) db_val("SELECT COALESCE(MAX(sort),0) FROM course_lines WHERE course_id = ?", array($courseId), 0);
                    $pdo = db();
                    $pdo->beginTransaction();
                    try {
                        foreach ($rows as $idx => $row) {
                            $content = isset($row[0]) ? trim((string) $row[0]) : '';
                            $pinyin  = isset($row[1]) ? strtolower(trim((string) $row[1])) : '';
                            $content = preg_replace('/\s+/u', '', $content);
                            $pinyin  = preg_replace('/\s+/', '', $pinyin);
                            if ($idx === 0 && (mb_strpos($content, '汉字') !== false || mb_strpos($content, '字词') !== false)) {
                                continue; // 表头
                            }
                            if ($content === '' && $pinyin === '') { continue; }
                            if (!is_hanzi_only($content) || !is_pinyin_only($pinyin) || mb_strlen($content, 'UTF-8') > 20) {
                                $skipCount++;
                                continue;
                            }
                            $sort++;
                            dbq(
                                "INSERT INTO course_lines (course_id, content, pinyin, sort) VALUES (?, ?, ?, ?)",
                                array($courseId, $content, $pinyin, $sort)
                            );
                            $okCount++;
                        }
                        $pdo->commit();
                        $importMsg = '成功导入 ' . $okCount . ' 行，跳过 ' . $skipCount . ' 行';
                    } catch (Throwable $ex) {
                        if ($pdo->inTransaction()) { $pdo->rollBack(); }
                        $importErr = '导入失败，请稍后重试';
                    }
                }
            }
        }
    }
}

$lines = course_lines($courseId);

admin_head('字词管理 · ' . $course['title'], 'courses');
?>
<div class="panel">
  <div class="panel-head">
    <h2><?php echo e($course['title']); ?> <span class="badge <?php echo (int) $course['status'] === 1 ? 'ok' : ''; ?>"><?php echo (int) $course['status'] === 1 ? '已发布' : '草稿'; ?></span></h2>
    <div class="panel-tools">
      <span class="muted"><?php echo e($course['grade_name']); ?> · 共 <?php echo count($lines); ?> 行</span>
      <a class="a-btn" href="<?php echo e(url('admin/courses.php')); ?>">← 返回课程列表</a>
    </div>
  </div>

  <?php if ($importMsg !== ''): ?>
    <div class="alert ok"><?php echo e($importMsg); ?></div>
  <?php endif; ?>
  <?php if ($importErr !== ''): ?>
    <div class="alert bad"><?php echo e($importErr); ?></div>
  <?php endif; ?>

  <div class="add-line-box">
    <div class="alb-title">添加一行字词</div>
    <div class="alb-row">
      <div class="alb-field">
        <label>汉字（纯中文，无标点）</label>
        <input type="text" id="newContent" maxlength="20" placeholder="例如：键盘">
      </div>
      <div class="alb-field">
        <label>拼音（纯小写字母，无空格无声调）</label>
        <input type="text" id="newPinyin" maxlength="100" placeholder="例如：jianpan">
      </div>
      <button type="button" class="a-btn a-primary" id="btnAddLine">添加</button>
    </div>
    <div class="alb-hint">学生练习时按行推进：一行全部打对，才进入下一行。拼音请与汉字一一对应，如「显示器 → xianshiqi」。</div>
  </div>

  <form class="import-box" method="post" enctype="multipart/form-data">
    <?php echo csrf_field(); ?>
    <input type="hidden" name="do_import" value="1">
    <div class="ib-text">
      <b>批量导入</b>
      <span>模板两列：第一列汉字，第二列拼音。系统自动跳过格式错误的行。</span>
    </div>
    <div class="ib-actions">
      <a class="a-btn" href="<?php echo e(url('admin/export.php?type=template')); ?>">下载模板</a>
      <input type="file" name="file" accept=".xlsx,.csv">
      <button type="submit" class="a-btn a-primary">开始导入</button>
    </div>
  </form>

  <table class="admin-table">
    <thead>
      <tr>
        <th style="width:70px">行号</th>
        <th style="width:220px">汉字</th>
        <th style="width:240px">拼音</th>
        <th>字数</th>
        <th style="width:280px">操作</th>
      </tr>
    </thead>
    <tbody>
    <?php $i = 0; foreach ($lines as $l): $i++; ?>
      <tr>
        <td class="muted"><?php echo $i; ?></td>
        <td><span class="hz-preview"><?php echo e($l['content']); ?></span></td>
        <td class="mono"><?php echo e($l['pinyin']); ?></td>
        <td class="muted"><?php echo e(mb_strlen($l['content'], 'UTF-8')); ?> 个字</td>
        <td class="ops">
          <button type="button" class="a-btn a-mini btn-line-up" data-id="<?php echo (int) $l['id']; ?>">↑</button>
          <button type="button" class="a-btn a-mini btn-line-down" data-id="<?php echo (int) $l['id']; ?>">↓</button>
          <button type="button" class="a-btn a-mini btn-line-edit"
                  data-id="<?php echo (int) $l['id']; ?>"
                  data-content="<?php echo e($l['content']); ?>"
                  data-pinyin="<?php echo e($l['pinyin']); ?>">编辑</button>
          <button type="button" class="a-btn a-mini a-danger btn-line-del" data-id="<?php echo (int) $l['id']; ?>">删除</button>
        </td>
      </tr>
    <?php endforeach; ?>
    <?php if (count($lines) === 0): ?>
      <tr><td colspan="5" class="empty">还没有字词，请在上方添加或批量导入</td></tr>
    <?php endif; ?>
    </tbody>
  </table>
</div>

<script>
(function () {
  var courseId = <?php echo (int) $courseId; ?>;
  var contentInput = document.getElementById('newContent');
  var pinyinInput = document.getElementById('newPinyin');

  // 前端强制校验：只允许纯汉字 / 纯小写字母
  contentInput.addEventListener('input', function () {
    var v = contentInput.value.replace(/[^\u4e00-\u9fa5]/g, '');
    if (v !== contentInput.value) { contentInput.value = v; }
  });
  pinyinInput.addEventListener('input', function () {
    var v = pinyinInput.value.toLowerCase().replace(/[^a-z]/g, '');
    if (v !== pinyinInput.value) { pinyinInput.value = v; }
  });

  function refresh() { setTimeout(function () { location.reload(); }, 320); }

  document.getElementById('btnAddLine').addEventListener('click', function () {
    var c = contentInput.value.trim();
    var p = pinyinInput.value.trim();
    if (!c) { Admin.toast('请填写汉字'); return; }
    if (!p) { Admin.toast('请填写拼音'); return; }
    Admin.api('line_save', { course_id: courseId, content: c, pinyin: p }).then(function (res) {
      if (!res.ok) { Admin.toast(res.msg); return; }
      Admin.toast('已添加');
      refresh();
    });
  });

  contentInput.addEventListener('keydown', function (e) {
    if (e.key === 'Enter') { pinyinInput.focus(); }
  });
  pinyinInput.addEventListener('keydown', function (e) {
    if (e.key === 'Enter') { document.getElementById('btnAddLine').click(); }
  });

  document.querySelectorAll('.btn-line-edit').forEach(function (b) {
    b.addEventListener('click', function () {
      Admin.form({
        title: '编辑字词',
        fields: [
          { name: 'id', type: 'static', label: '行ID', value: b.getAttribute('data-id') },
          { name: 'content', label: '汉字', value: b.getAttribute('data-content'), required: true, pattern: /^[\u4e00-\u9fa5]+$/, patternMsg: '只能包含纯中文汉字' },
          { name: 'pinyin', label: '拼音', value: b.getAttribute('data-pinyin'), required: true, pattern: /^[a-z]+$/, patternMsg: '只能包含小写字母' }
        ],
        onSubmit: function (v) {
          v.course_id = courseId;
          return Admin.api('line_save', v).then(function (res) {
            if (!res.ok) { throw new Error(res.msg); }
            Admin.toast(res.msg); refresh(); Admin.close();
          });
        }
      });
    });
  });

  document.querySelectorAll('.btn-line-del').forEach(function (b) {
    b.addEventListener('click', function () {
      Admin.confirm({
        title: '删除字词',
        text: '确定删除这一行吗？（不影响学生已有成绩）',
        okText: '删除',
        onOk: function () {
          return Admin.api('line_delete', { id: b.getAttribute('data-id'), course_id: courseId }).then(function (r) {
            if (!r.ok) { throw new Error(r.msg); }
            Admin.toast(r.msg); refresh();
          });
        }
      });
    });
  });

  document.querySelectorAll('.btn-line-up, .btn-line-down').forEach(function (b) {
    b.addEventListener('click', function () {
      var dir = b.classList.contains('btn-line-up') ? 'up' : 'down';
      Admin.api('line_updown', { id: b.getAttribute('data-id'), dir: dir }).then(function (r) {
        if (!r.ok) { Admin.toast(r.msg); return; }
        location.reload();
      });
    });
  });
})();
</script>
<?php admin_foot(); ?>
