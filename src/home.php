<?php
require __DIR__ . '/includes/bootstrap.php';
require __DIR__ . '/includes/layout.php';

$stu = require_student();

$sql = "SELECT c.*,
               (SELECT COUNT(*) FROM course_lines l WHERE l.course_id = c.id) AS line_count,
               (SELECT COUNT(*) FROM practice_records r WHERE r.course_id = c.id AND r.student_id = ? AND r.is_pass = 1) AS pass_count,
               (SELECT MIN(r2.duration_ms) FROM practice_records r2 WHERE r2.course_id = c.id AND r2.student_id = ? AND r2.is_pass = 1) AS best_ms
          FROM courses c
         WHERE c.grade_id = ? AND c.status = 1 AND c.deleted_at IS NULL
         ORDER BY c.sort ASC, c.id ASC";
$courses = db_all($sql, array((int) $stu['id'], (int) $stu['id'], (int) $stu['grade_id']));

$totalPassed = 0;
foreach ($courses as $c) {
    if ((int) $c['pass_count'] > 0) { $totalPassed++; }
}

page_head('课程练习', 'page-home');
site_header($stu, 'home');
?>
<main class="wrap page-main">

  <section class="hero-card">
    <div class="hero-text">
      <h1>你好，<?php echo e($stu['name']); ?> 同学</h1>
      <p class="muted">今天是 <?php echo e(date('Y年n月j日')); ?>，<?php echo e($stu['grade_name'] . $stu['class_name']); ?> 共有 <?php echo count($courses); ?> 门练习课程。</p>
      <div class="hero-stats">
        <div class="hs"><span>已通关</span><b><?php echo $totalPassed; ?><em>/<?php echo count($courses); ?></em></b></div>
        <div class="hs"><span>总积分</span><b>⭐ <?php echo (int) $stu['points']; ?></b></div>
      </div>
    </div>
    <div class="hero-actions">
      <button type="button" class="btn-outline" id="btnOpenPointsLb">🏆 积分排行榜</button>
      <a class="btn-ghost" href="<?php echo e(url('record.php')); ?>">查看我的记录</a>
    </div>
  </section>

  <section class="section">
    <div class="section-head">
      <h2><?php echo e($stu['grade_name']); ?> 练习课程</h2>
      <span class="muted small">同一门课，用时越短排名越靠前</span>
    </div>

    <?php if (count($courses) === 0): ?>
      <div class="empty-box">
        <div class="empty-ico">📘</div>
        <p>你的年级还没有已发布的课程，请等待老师添加。</p>
      </div>
    <?php else: ?>
      <div class="course-grid">
        <?php foreach ($courses as $c): ?>
          <?php
            $passed  = ((int) $c['pass_count'] > 0);
            $bestMs  = $c['best_ms'];
            $canPlay = ((int) $c['line_count'] > 0);
          ?>
          <article class="course-card <?php echo $passed ? 'passed' : ''; ?>">
            <?php if ($passed): ?><span class="badge-pass">⭐ 已通关</span><?php endif; ?>
            <h3><?php echo e($c['title']); ?></h3>
            <p class="course-intro"><?php echo e($c['intro'] !== null && $c['intro'] !== '' ? $c['intro'] : '坚持练习，打字会越来越快。'); ?></p>
            <div class="course-meta">
              <span>共 <?php echo (int) $c['line_count']; ?> 行字词</span>
              <?php if ($bestMs !== null): ?>
                <span class="best">最佳 <?php echo e(duration_text($bestMs)); ?> 秒</span>
              <?php endif; ?>
            </div>
            <div class="course-btns">
              <?php if ($canPlay): ?>
                <a class="btn-primary" href="<?php echo e(url('practice.php?course_id=' . (int) $c['id'])); ?>"><?php echo $passed ? '再练一次' : '进入练习'; ?></a>
              <?php else: ?>
                <button type="button" class="btn-primary" disabled>暂无字词</button>
              <?php endif; ?>
              <button type="button" class="btn-outline btn-time-lb" data-course="<?php echo (int) $c['id']; ?>" data-title="<?php echo e($c['title']); ?>">时间排行榜</button>
            </div>
          </article>
        <?php endforeach; ?>
      </div>
    <?php endif; ?>
  </section>

  <section class="section">
    <div class="section-head">
      <h2>小提示</h2>
    </div>
    <div class="tips-grid">
      <div class="tip-card"><b>手指归位</b><p>左手食指放 F，右手食指放 J，两个键上有小凸起。</p></div>
      <div class="tip-card"><b>眼睛看屏幕</b><p>不要低头看键盘，拼音提示会告诉你下一个字母在哪。</p></div>
      <div class="tip-card"><b>打错就退格</b><p>打错的字会变红，按退格键删掉重打，不要硬着头皮往下打。</p></div>
    </div>
  </section>
</main>

<?php leaderboard_modal_html(); ?>
<script>
(function () {
  var state = { type: 'time', scope: 'school', courseId: 0 };

  function loadLb() {
    var body = document.getElementById('lbBody');
    body.innerHTML = '<tr><td colspan="4" class="lb-empty">正在加载…</td></tr>';
    var payload = { type: state.type, scope: state.scope };
    if (state.type === 'time') { payload.course_id = state.courseId; }
    fetchApi('leaderboard', payload).then(function (res) {
      if (!res.ok) {
        body.innerHTML = '<tr><td colspan="4" class="lb-empty">' + (res.msg || '加载失败') + '</td></tr>';
        return;
      }
      if (!res.list || res.list.length === 0) {
        body.innerHTML = '<tr><td colspan="4" class="lb-empty">还没有同学上榜，快来当第一名吧！</td></tr>';
        return;
      }
      var html = '';
      res.list.forEach(function (r) {
        var medal = r.rank === 1 ? '🥇' : (r.rank === 2 ? '🥈' : (r.rank === 3 ? '🥉' : r.rank));
        html += '<tr class="' + (r.is_me ? 'me' : '') + '">' +
          '<td class="rank">' + medal + '</td>' +
          '<td>' + r.name + (r.is_me ? ' <span class="me-tag">我</span>' : '') + '</td>' +
          '<td class="muted">' + (r.grade_name || '') + (r.class_name || '') + '</td>' +
          '<td class="val">' + r.value + '</td></tr>';
      });
      body.innerHTML = html;
      document.getElementById('lbHint').textContent = '更新时间：' + new Date().toLocaleTimeString('zh-CN', { hour12: false });
    }).catch(function () {
      body.innerHTML = '<tr><td colspan="4" class="lb-empty">网络异常，请稍后重试</td></tr>';
    });
  }

  function openLb(type, courseId, courseTitle) {
    state.type = type;
    state.courseId = courseId || 0;
    state.scope = 'school';
    document.querySelectorAll('.lb-tab').forEach(function (t) {
      t.classList.toggle('active', t.getAttribute('data-scope') === 'school');
    });
    document.getElementById('lbTitle').textContent = type === 'points'
      ? '积分排行榜'
      : ('《' + courseTitle + '》时间排行榜');
    document.getElementById('lbHint').textContent = '';
    openModal('lbModal');
    loadLb();
  }

  document.querySelectorAll('.btn-time-lb').forEach(function (b) {
    b.addEventListener('click', function () {
      openLb('time', parseInt(b.getAttribute('data-course'), 10), b.getAttribute('data-title'));
    });
  });

  document.getElementById('btnOpenPointsLb').addEventListener('click', function () {
    openLb('points', 0, '');
  });

  document.querySelectorAll('.lb-tab').forEach(function (t) {
    t.addEventListener('click', function () {
      state.scope = t.getAttribute('data-scope');
      document.querySelectorAll('.lb-tab').forEach(function (x) { x.classList.remove('active'); });
      t.classList.add('active');
      loadLb();
    });
  });

  document.getElementById('lbRefresh').addEventListener('click', function () {
    loadLb();
  });
})();
</script>
<?php page_foot(); ?>
