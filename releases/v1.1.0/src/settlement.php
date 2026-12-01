<?php
require __DIR__ . '/includes/bootstrap.php';
require __DIR__ . '/includes/layout.php';

$stu = require_student();

$abort    = isset($_GET['abort']) && $_GET['abort'] === '1';
$courseId = isset($_GET['course_id']) ? (int) $_GET['course_id'] : 0;
$record   = null;

if (!$abort) {
    $rid = isset($_GET['rid']) ? (int) $_GET['rid'] : 0;
    $record = db_one("SELECT * FROM practice_records WHERE id = ? AND student_id = ?", array($rid, (int) $stu['id']));
    if (!$record) {
        redirect(url('record.php'));
    }
    $courseId = (int) $record['course_id'];
}

$course = db_one("SELECT * FROM courses WHERE id = ?", array($courseId));

$view = array(
    'firstPass'   => false,
    'isNewRecord' => false,
    'pointsGain'  => 0,
    'myRank'      => 0,
    'bestMs'      => 0,
    'gap'         => null,
    'top'         => array(),
    'ranked'      => 0,
);

if ($record) {
    $earlier = db_val(
        "SELECT MIN(duration_ms) FROM practice_records WHERE student_id = ? AND course_id = ? AND id <> ? AND is_pass = 1",
        array((int) $stu['id'], $courseId, (int) $record['id']),
        null
    );
    $view['firstPass']   = ($earlier === null);
    $view['isNewRecord'] = ($earlier !== null && (int) $record['duration_ms'] < (int) $earlier);
    $view['pointsGain']  = ($view['firstPass'] || $view['isNewRecord']) ? 1 : 0;

    $ranks = course_ranks($courseId);
    $view['ranked'] = count($ranks);
    foreach ($ranks as $r) {
        if ((int) $r['student_id'] === (int) $stu['id']) {
            $view['myRank'] = (int) $r['rank'];
            $view['bestMs'] = (int) $r['ms'];
        }
        if (count($view['top']) < 10) {
            $view['top'][] = $r;
        }
    }
    if ($view['myRank'] === 0) {
        $view['myRank'] = count($ranks) + 1;
        $view['bestMs'] = (int) $record['duration_ms'];
    }
    if ($view['myRank'] > 10 && isset($ranks[9])) {
        $view['gap'] = max(0, (int) $ranks[9]['ms'] - $view['bestMs']);
    }
}

page_head($abort ? '练习结束' : '练习结算', 'page-settle');
?>
<main class="wrap settle-main">
<?php if ($abort): ?>
  <section class="settle-card">
    <div class="settle-ico">🚪</div>
    <h1>本次练习已结束</h1>
    <p class="settle-sub">你中途结束了练习，本次成绩<strong>不记录</strong>，也不影响已有成绩与积分。</p>
    <div class="settle-meta">
      <div><span>课程</span><b><?php echo e($course ? $course['title'] : '—'); ?></b></div>
      <div><span>当前总积分</span><b>⭐ <?php echo (int) $stu['points']; ?></b></div>
    </div>
    <div class="settle-btns">
      <a class="btn-primary" href="<?php echo e(url('home.php')); ?>">返回课程主页</a>
      <a class="btn-ghost" href="<?php echo e(url('practice.php?course_id=' . $courseId)); ?>">重新开始练习</a>
    </div>
  </section>
<?php else: ?>
  <section class="settle-card">
    <div class="settle-ico"><?php echo $view['firstPass'] ? '🎉' : '⏱'; ?></div>
    <h1 id="settleTitle">
      <?php if ($view['firstPass']): ?>
        首次通关！本次用时 <em><?php echo e(duration_text($record['duration_ms'])); ?></em> 秒，当前排名第 <em><?php echo $view['myRank']; ?></em> 名
      <?php else: ?>
        本次用时 <em><?php echo e(duration_text($record['duration_ms'])); ?></em> 秒，历史最佳排名第 <em><?php echo $view['myRank']; ?></em> 名
      <?php endif; ?>
    </h1>
    <p class="settle-sub">
      《<?php echo e($course ? $course['title'] : $record['course_title']); ?>》 ·
      <?php if ($view['gap'] !== null): ?>
        距离第十名仅差 <b><?php echo e(duration_text($view['gap'])); ?></b> 秒，再快一点点就上榜啦！
      <?php elseif ($view['myRank'] <= 10): ?>
        你已进入本课程前十名，太棒了！
      <?php else: ?>
        继续练习，你会越来越快。
      <?php endif; ?>
    </p>

    <div class="settle-meta">
      <div><span>本次用时</span><b><?php echo e(duration_text($record['duration_ms'])); ?> 秒</b></div>
      <div><span>已输入字数</span><b><?php echo (int) $record['chars']; ?></b></div>
      <div><span>正确字数</span><b><?php echo (int) $record['correct_chars']; ?></b></div>
      <div><span>本次积分</span><b class="<?php echo $view['pointsGain'] > 0 ? 'up' : ''; ?>"><?php echo $view['pointsGain'] > 0 ? '+1' : '0'; ?></b></div>
      <div><span>当前总积分</span><b>⭐ <?php echo (int) $stu['points']; ?></b></div>
    </div>

    <div class="settle-lb">
      <div class="settle-lb-head">
        <h2>本课程前十名</h2>
        <span class="muted small">共 <?php echo $view['ranked']; ?> 位同学完成过本课程</span>
      </div>
      <?php if (count($view['top']) === 0): ?>
        <p class="muted">暂时还没有排行数据。</p>
      <?php else: ?>
        <table class="lb-table">
          <thead><tr><th style="width:64px">名次</th><th>姓名</th><th>年级班级</th><th style="width:110px">用时</th></tr></thead>
          <tbody>
          <?php foreach ($view['top'] as $r): ?>
            <?php
              $medal = $r['rank'] === 1 ? '🥇' : ($r['rank'] === 2 ? '🥈' : ($r['rank'] === 3 ? '🥉' : $r['rank']));
              $isMe  = ((int) $r['student_id'] === (int) $stu['id']);
            ?>
            <tr class="<?php echo $isMe ? 'me' : ''; ?>">
              <td class="rank"><?php echo $medal; ?></td>
              <td><?php echo e($r['name']); ?><?php echo $isMe ? ' <span class="me-tag">我</span>' : ''; ?></td>
              <td class="muted"><?php echo e($r['grade_name'] . $r['class_name']); ?></td>
              <td class="val"><?php echo e(duration_text($r['ms'])); ?> 秒</td>
            </tr>
          <?php endforeach; ?>
          </tbody>
        </table>
      <?php endif; ?>
    </div>

    <div class="settle-btns">
      <a class="btn-primary" href="<?php echo e(url('home.php')); ?>">返回课程主页</a>
      <a class="btn-ghost" href="<?php echo e(url('practice.php?course_id=' . $courseId)); ?>">再练一次</a>
      <a class="btn-ghost" href="<?php echo e(url('record.php')); ?>">我的记录</a>
    </div>
  </section>
<?php endif; ?>
</main>

<div class="modal" id="recordModal" aria-hidden="true">
  <div class="modal-mask" data-close="1"></div>
  <div class="modal-box small-box">
    <div class="modal-head"><h3 id="rmTitle">新纪录！</h3><button type="button" class="modal-x" data-close="1">×</button></div>
    <div class="modal-body">
      <p class="rm-big">+1 积分</p>
      <p class="muted" id="rmText">你打破了这门课程的个人纪录，继续加油！</p>
    </div>
    <div class="modal-foot right"><button type="button" class="btn-primary" data-close="1">知道啦</button></div>
  </div>
</div>

<div class="modal" id="noticeModal" aria-hidden="true">
  <div class="modal-mask" data-close="1"></div>
  <div class="modal-box small-box">
    <div class="modal-head"><h3>老师给你调整了积分</h3><button type="button" class="modal-x" data-close="1">×</button></div>
    <div class="modal-body" id="noticeBody"></div>
    <div class="modal-foot right"><button type="button" class="btn-primary" data-close="1">知道了</button></div>
  </div>
</div>

<?php if ($record && $view['isNewRecord']): ?>
<script>
window.__NEW_RECORD__ = true;
</script>
<?php endif; ?>
<script>
(function () {
  if (window.__NEW_RECORD__) {
    setTimeout(function () { window.openModal('recordModal'); }, 450);
  }
  function loadNotice() {
  // 老师调整积分的提醒
  window.apiPost('point_notice', {}).then(function (res) {
    if (!res || !res.ok || !res.logs || res.logs.length === 0) { return; }
    var html = '<ul class="notice-list">';
    res.logs.forEach(function (l) {
      var sign = l.delta > 0 ? '+' + l.delta : String(l.delta);
      html += '<li><b class="' + (l.delta > 0 ? 'up' : 'down') + '">' + sign + '</b> ' +
              '<span>' + l.reason + '</span>' +
              '<em>' + l.created_at + '</em></li>';
    });
    html += '</ul>';
    document.getElementById('noticeBody').innerHTML = html;
    window.openModal('noticeModal');
  }).catch(function () {});
  }
  if (document.readyState === 'complete') { loadNotice(); }
  else { window.addEventListener('load', loadNotice); }
})();
</script>
<?php page_foot(); ?>
