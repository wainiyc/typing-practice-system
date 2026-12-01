<?php
require __DIR__ . '/includes/bootstrap.php';
require __DIR__ . '/includes/layout.php';

if (current_student()) {
    redirect(url('home.php'));
}

$grades  = grade_list();
$classes = class_list();

page_head('登录', 'page-login');
?>
<div class="login-wrap">
  <div class="login-left">
    <div class="login-left-inner">
      <div class="brand-big"><span class="brand-logo">⌨</span> <?php echo e(APP_NAME); ?></div>
      <h1>手指放好，<br>开始今天的打字练习</h1>
      <p class="lead">看屏幕、不看键盘，一行一行把词语打对。<br>打对一行，就前进一步。</p>
      <div class="keycap-demo" aria-hidden="true">
        <div class="kc-row"><span>q</span><span>w</span><span>e</span><span>r</span><span>t</span><span>y</span><span>u</span><span>i</span><span>o</span><span>p</span></div>
        <div class="kc-row"><span>a</span><span>s</span><span>d</span><span>f</span><span>g</span><span>h</span><span>j</span><span>k</span><span>l</span></div>
        <div class="kc-row"><span>z</span><span>x</span><span>c</span><span>v</span><span>b</span><span>n</span><span>m</span></div>
      </div>
      <ul class="login-points">
        <li>· 每门课程首次通关 +1 积分</li>
        <li>· 打破自己的纪录还能再 +1 积分</li>
        <li>· 全校榜、班级榜随时查看</li>
      </ul>
    </div>
  </div>

  <div class="login-right">
    <div class="login-card">
      <h2>学生登录</h2>
      <div class="tabs" id="loginTabs">
        <button type="button" class="tab active" data-mode="no">学号登录</button>
        <button type="button" class="tab" data-mode="name">姓名登录</button>
      </div>

      <form id="loginForm" autocomplete="off" onsubmit="return false;">
        <div class="field" id="fieldGrade">
          <label>年级 / 班级 <span class="muted small" id="gradeHint">（用学号登录时可跳过）</span></label>
          <div class="two-col">
            <select id="gradeSelect">
              <option value="">选择年级</option>
              <?php foreach ($grades as $g): ?>
                <option value="<?php echo (int) $g['id']; ?>"><?php echo e($g['name']); ?></option>
              <?php endforeach; ?>
            </select>
            <select id="classSelect">
              <option value="">选择班级</option>
            </select>
          </div>
        </div>

        <div class="field" id="fieldNo">
          <label>学号</label>
          <input type="text" id="studentNo" maxlength="7" inputmode="numeric" placeholder="7位数字，如 0401001" autocomplete="off">
          <div class="tip">学号在注册成功后会显示，请抄写在课本上。学号已包含年级班级信息。</div>
        </div>

        <div class="field hidden" id="fieldName">
          <label>姓名</label>
          <input type="text" id="studentName" maxlength="15" placeholder="输入你的姓名" autocomplete="off">
        </div>

        <div class="field">
          <label>密码（6位数字）</label>
          <input type="password" id="password" maxlength="6" inputmode="numeric" placeholder="请输入6位数字密码" autocomplete="off">
          <div class="tip">默认不记住登录状态，关闭浏览器即退出。</div>
        </div>

        <div class="form-msg" id="loginMsg"></div>

        <button type="button" class="btn-primary btn-block" id="btnLogin">登 录</button>
      </form>

      <div class="login-links">
        <a href="<?php echo e(url('register.php')); ?>">还没有账号？去注册</a>
        <a href="<?php echo e(url('admin/login.php')); ?>" class="muted">教师后台</a>
      </div>
    </div>
  </div>
</div>

<!-- 重名选择弹窗 -->
<div class="modal" id="dupModal" aria-hidden="true">
  <div class="modal-mask"></div>
  <div class="modal-box small-box">
    <div class="modal-head"><h3>选择你的学号</h3></div>
    <div class="modal-body">
      <p class="muted small">班里有同名的同学，请选择你学号的<b>后三位</b>（若显示为完整学号，说明有同学后三位相同，请核对后选择）：</p>
      <div class="dup-list" id="dupList"></div>
    </div>
    <div class="modal-foot right"><button type="button" class="btn-ghost" data-close="1">取消</button></div>
  </div>
</div>

<script>
(function () {
  var mode = 'no';
  var classes = <?php echo json_encode(array_map(function ($c) {
      return array('id' => (int) $c['id'], 'grade_id' => (int) $c['grade_id'], 'name' => $c['name']);
  }, $classes), JSON_UNESCAPED_UNICODE); ?>;

  var tabs = document.querySelectorAll('#loginTabs .tab');
  var fieldNo = document.getElementById('fieldNo');
  var fieldGrade = document.getElementById('fieldGrade');
  var fieldName = document.getElementById('fieldName');
  var gradeSelect = document.getElementById('gradeSelect');
  var classSelect = document.getElementById('classSelect');
  var msg = document.getElementById('loginMsg');
  var btn = document.getElementById('btnLogin');

  tabs.forEach(function (t) {
    t.addEventListener('click', function () {
      mode = t.getAttribute('data-mode');
      tabs.forEach(function (x) { x.classList.remove('active'); });
      t.classList.add('active');
      var isNo = (mode === 'no');
      fieldNo.classList.toggle('hidden', !isNo);
      fieldName.classList.toggle('hidden', isNo);
      document.getElementById('gradeHint').textContent = isNo ? '（用学号登录时可跳过）' : '（必选）';
      msg.textContent = '';
      msg.className = 'form-msg';
    });
  });

  gradeSelect.addEventListener('change', function () {
    var gid = parseInt(gradeSelect.value || '0', 10);
    classSelect.innerHTML = '<option value="">选择班级</option>';
    classes.forEach(function (c) {
      if (c.grade_id === gid) {
        var op = document.createElement('option');
        op.value = c.id;
        op.textContent = c.name;
        classSelect.appendChild(op);
      }
    });
  });

  function showMsg(text, type) {
    msg.textContent = text;
    msg.className = 'form-msg ' + (type || 'error');
  }

  function submit() {
    var pwd = document.getElementById('password').value.trim();
    if (!/^\d{6}$/.test(pwd)) { showMsg('密码必须是6位纯数字'); return; }
    var payload = { mode: mode, password: pwd };
    if (mode === 'no') {
      var no = document.getElementById('studentNo').value.trim();
      if (!/^\d{7}$/.test(no)) { showMsg('学号应为7位数字，如 0401001'); return; }
      payload.student_no = no;
    } else {
      var gid = gradeSelect.value;
      var cid = classSelect.value;
      var nm = document.getElementById('studentName').value.trim();
      if (!gid || !cid) { showMsg('请选择年级和班级'); return; }
      if (!nm) { showMsg('请输入姓名'); return; }
      payload.grade_id = gid;
      payload.class_id = cid;
      payload.name = nm;
    }
    btn.disabled = true;
    btn.textContent = '登录中…';
    apiPost('login', payload).then(function (res) {
      if (res.ok) {
        window.location.href = res.redirect;
        return;
      }
      if (res.need_choose) {
        showDup(res.options);
      } else {
        showMsg(res.msg || '登录失败');
      }
      btn.disabled = false;
      btn.textContent = '登 录';
    }).catch(function () {
      showMsg('网络连接失败，请检查机房网络');
      btn.disabled = false;
      btn.textContent = '登 录';
    });
  }

  function showDup(options) {
    var box = document.getElementById('dupList');
    box.innerHTML = '';
    options.forEach(function (o) {
      var b = document.createElement('button');
      b.type = 'button';
      b.className = 'dup-btn';
      b.textContent = o.tail;
      b.addEventListener('click', function () {
        closeModal('dupModal');
        btn.disabled = true;
        btn.textContent = '登录中…';
        apiPost('login', {
          mode: 'choose',
          password: document.getElementById('password').value.trim(),
          grade_id: gradeSelect.value,
          class_id: classSelect.value,
          name: document.getElementById('studentName').value.trim(),
          student_id: o.id
        }).then(function (res) {
          if (res.ok) { window.location.href = res.redirect; return; }
          showMsg(res.msg || '登录失败');
          btn.disabled = false;
          btn.textContent = '登 录';
        }).catch(function () {
          showMsg('网络连接失败');
          btn.disabled = false;
          btn.textContent = '登 录';
        });
      });
      box.appendChild(b);
    });
    openModal('dupModal');
  }

  btn.addEventListener('click', submit);
  document.getElementById('password').addEventListener('keydown', function (ev) {
    if (ev.key === 'Enter') { submit(); }
  });
  document.getElementById('studentNo').addEventListener('keydown', function (ev) {
    if (ev.key === 'Enter') { submit(); }
  });
  document.getElementById('studentName').addEventListener('keydown', function (ev) {
    if (ev.key === 'Enter') { submit(); }
  });
})();
</script>
<?php page_foot(); ?>
