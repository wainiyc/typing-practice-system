<?php
require __DIR__ . '/includes/bootstrap.php';

$stu = require_student();

$courseId = isset($_GET['course_id']) ? (int) $_GET['course_id'] : 0;
$course = db_one("SELECT * FROM courses WHERE id = ? AND deleted_at IS NULL AND status = 1", array($courseId));
if (!$course) {
    redirect(url('home.php'));
}
if ((int) $course['grade_id'] !== (int) $stu['grade_id']) {
    redirect(url('home.php'));
}
$lines = course_lines($courseId);
if (count($lines) === 0) {
    redirect(url('home.php'));
}

$payload = array();
foreach ($lines as $l) {
    $payload[] = array('content' => $l['content'], 'pinyin' => $l['pinyin']);
}
?>
<!DOCTYPE html>
<html lang="zh-CN">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="csrf" content="<?php echo e(csrf_token()); ?>">
<meta name="api" content="<?php echo e(url('api.php')); ?>">
<meta name="base" content="<?php echo e(url('')); ?>">
<title>正在练习：<?php echo e($course['title']); ?></title>
<link rel="icon" href="<?php echo e(url('assets/img/logo.svg')); ?>" type="image/svg+xml">
<link rel="stylesheet" href="<?php echo e(url('assets/css/style.css')); ?>">
</head>
<body class="page-practice">
<div class="practice-root" id="practiceRoot">

  <div class="focus-banner" id="focusBanner">
    ⚠ 检测到你离开了练习窗口（切屏），请立即回到练习界面继续打字！
  </div>

  <header class="prac-top">
    <div class="prac-title">
      <span class="prac-course">《<?php echo e($course['title']); ?>》</span>
      <span class="prac-line" id="lineInfo">第 1 / <?php echo count($lines); ?> 行</span>
    </div>
    <div class="prac-stats">
      <div class="stat"><span>用时</span><b id="statTime">00:00</b></div>
      <div class="stat"><span>已输入字数</span><b id="statInput">0</b></div>
      <div class="stat"><span>正确字数</span><b id="statOk">0</b></div>
    </div>
    <button type="button" class="btn-end" id="btnEnd">结束练习</button>
  </header>

  <main class="prac-main">
    <div class="prac-stage">
      <div class="pinyin-row" id="pinyinRow"></div>
      <div class="hanzi-row" id="hanziRow"></div>
    </div>

    <div class="input-wrap">
      <div class="input-label">在这里用中文输入法打字</div>
      <input type="text" id="typeInput" class="type-input" autocomplete="off" autocorrect="off"
             autocapitalize="off" spellcheck="false" placeholder="…">
      <div class="hint" id="hint">按退格键删掉</div>
    </div>

    <div class="kb-title">键盘提示<span class="muted small">（只提示拼音字母位置，实际输入用中文输入法）</span></div>
    <div class="keyboard" id="keyboard"></div>
  </main>

  <div class="countdown-mask" id="cdMask">
    <div class="cd-num" id="cdNum">3</div>
    <div class="cd-text">准备开始</div>
    <div class="cd-sub">手指放到 F 和 J 键上，眼睛看屏幕</div>
  </div>

  <div class="modal" id="errModal" aria-hidden="true">
    <div class="modal-mask"></div>
    <div class="modal-box small-box">
      <div class="modal-head"><h3>成绩提交失败</h3></div>
      <div class="modal-body"><p id="errMsg" class="muted">网络异常，请稍后重试。</p></div>
      <div class="modal-foot right">
        <button type="button" class="btn-ghost" id="btnBackHome">返回主页</button>
        <button type="button" class="btn-primary" id="btnRetry">重新提交</button>
      </div>
    </div>
  </div>
  <div id="statusDot" class="status-dot" title="系统状态：正常"></div>
</div>

<script>
window.PRACTICE_DATA = <?php echo json_encode(array(
    'courseId' => (int) $course['id'],
    'title'    => $course['title'],
    'lines'    => $payload,
), JSON_UNESCAPED_UNICODE); ?>;
</script>
<script src="<?php echo e(url('assets/js/common.js')); ?>"></script>
<script src="<?php echo e(url('assets/js/practice.js?v=2')); ?>"></script>
</body>
</html>
