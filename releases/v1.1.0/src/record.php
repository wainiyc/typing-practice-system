<?php
require __DIR__ . '/includes/bootstrap.php';
require __DIR__ . '/includes/layout.php';

$stu = require_student();

$records = db_all(
    "SELECT * FROM practice_records WHERE student_id = ? AND is_pass = 1 ORDER BY id DESC LIMIT 200",
    array((int) $stu['id'])
);

// 各课程前十门槛，用于判断“是否上榜”
$thresholds = array();
$courseIds = array();
foreach ($records as $r) {
    $courseIds[(int) $r['course_id']] = true;
}
foreach (array_keys($courseIds) as $cid) {
    $ranks = course_ranks($cid);
    $thresholds[$cid] = array(
        'limit' => isset($ranks[9]) ? (int) $ranks[9]['ms'] : null,
        'count' => count($ranks),
    );
}

$totalTimes   = count($records);
$passedCourse = count($courseIds);
$onBoard      = 0;
foreach ($records as $r) {
    $cid = (int) $r['course_id'];
    $t = isset($thresholds[$cid]) ? $thresholds[$cid] : array('limit' => null, 'count' => 0);
    if ($t['limit'] === null || (int) $r['duration_ms'] <= $t['limit']) { $onBoard++; }
}

// 个人最佳次数
$bestMap = array();
foreach ($records as $r) {
    $cid = (int) $r['course_id'];
    if (!isset($bestMap[$cid]) || (int) $r['duration_ms'] < $bestMap[$cid]) {
        $bestMap[$cid] = (int) $r['duration_ms'];
    }
}

page_head('我的记录', 'page-record');
site_header($stu, 'record');
?>
<main class="wrap page-main">
  <section class="section">
    <div class="section-head">
      <h2>我的记录</h2>
      <span class="muted small">只统计完整通关的练习，中途退出不计入</span>
    </div>

    <div class="stat-cards">
      <div class="stat-card">
        <span>累计总积分</span>
        <b>⭐ <?php echo (int) $stu['points']; ?></b>
      </div>
      <div class="stat-card">
        <span>通关课程</span>
        <b><?php echo $passedCourse; ?> 门</b>
      </div>
      <div class="stat-card">
        <span>练习次数</span>
        <b><?php echo $totalTimes; ?> 次</b>
      </div>
      <div class="stat-card">
        <span>上榜记录</span>
        <b><?php echo $onBoard; ?> 条</b>
      </div>
    </div>
  </section>

  <section class="section">
    <div class="section-head">
      <h2>历史练习</h2>
      <span class="muted small">最多显示最近 200 条</span>
    </div>

    <?php if ($totalTimes === 0): ?>
      <div class="empty-box">
        <div class="empty-ico">⌨</div>
        <p>还没有练习记录，去选一门课程开始吧。</p>
        <a class="btn-primary" href="<?php echo e(url('home.php')); ?>">去练习</a>
      </div>
    <?php else: ?>
      <div class="table-card">
        <table class="data-table">
          <thead>
            <tr>
              <th style="width:70px">序号</th>
              <th>课程名称</th>
              <th style="width:130px">用时</th>
              <th style="width:110px">正确字数</th>
              <th style="width:120px">是否上榜</th>
              <th style="width:170px">完成时间</th>
            </tr>
          </thead>
          <tbody>
          <?php $i = 0; foreach ($records as $r): $i++; ?>
            <?php
              $cid = (int) $r['course_id'];
              $t = isset($thresholds[$cid]) ? $thresholds[$cid] : array('limit' => null, 'count' => 0);
              $isTop = ($t['limit'] === null || (int) $r['duration_ms'] <= $t['limit']);
              $isBest = (isset($bestMap[$cid]) && $bestMap[$cid] === (int) $r['duration_ms']);
            ?>
            <tr>
              <td class="muted"><?php echo $i; ?></td>
              <td>
                <b><?php echo e($r['course_title']); ?></b>
                <?php if ($isBest): ?><span class="tag-best">个人最佳</span><?php endif; ?>
              </td>
              <td><b class="num"><?php echo e(duration_text($r['duration_ms'])); ?></b> 秒</td>
              <td class="num"><?php echo (int) $r['correct_chars']; ?></td>
              <td>
                <?php if ($isTop): ?>
                  <span class="tag-top">🏅 已上榜</span>
                <?php else: ?>
                  <span class="muted">未上榜</span>
                <?php endif; ?>
              </td>
              <td class="muted"><?php echo e(date('Y-m-d H:i', strtotime($r['created_at']))); ?></td>
            </tr>
          <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    <?php endif; ?>
  </section>
</main>
<?php page_foot(); ?>
