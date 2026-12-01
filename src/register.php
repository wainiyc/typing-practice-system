<?php
require __DIR__ . '/includes/bootstrap.php';
require __DIR__ . '/includes/layout.php';

if (current_student()) {
    redirect(url('home.php'));
}

$grades  = grade_list();
$classes = class_list();

page_head('注册新账号', 'page-register');
?>
<div class="reg-wrap">
  <div class="reg-head">
    <a class="brand" href="<?php echo e(url('index.php')); ?>"><span class="brand-logo">⌨</span><span class="brand-text"><?php echo e(APP_NAME); ?></span></a>
    <a class="btn-ghost" href="<?php echo e(url('index.php')); ?>">返回登录</a>
  </div>

  <div class="reg-card" id="regCard">
    <h2>注册新账号</h2>
    <p class="muted">选择自己的年级和班级，填写姓名，设置一个 6 位数字密码。学号由系统自动生成。</p>

    <form id="regForm" autocomplete="off" onsubmit="return false;">
      <div class="field">
        <label>年级 / 班级</label>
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

      <div class="field">
        <label>姓名</label>
        <input type="text" id="studentName" maxlength="15" placeholder="请输入真实姓名，方便老师统计" autocomplete="off">
      </div>

      <div class="field">
        <label>设置密码（6位数字）</label>
        <input type="password" id="password" maxlength="6" inputmode="numeric" placeholder="只能输入数字，共6位" autocomplete="off">
        <div class="tip">请牢记密码，忘记后可以请老师重置。</div>
      </div>

      <div class="field">
        <label>确认密码</label>
        <input type="password" id="password2" maxlength="6" inputmode="numeric" placeholder="再输入一次密码" autocomplete="off">
      </div>

      <div class="form-msg" id="regMsg"></div>
      <button type="button" class="btn-primary btn-block" id="btnReg">注 册</button>
      <p class="muted small center">已有账号？<a href="<?php echo e(url('index.php')); ?>">直接登录</a></p>
    </form>
  </div>

  <div class="reg-card reg-done hidden" id="regDone">
    <div class="done-ico">✅</div>
    <h2>注册成功，请记录你的学号</h2>
    <div class="no-box">
      <div class="no-row"><span>你的学号是</span><b id="doneNo">—</b></div>
      <div class="no-row"><span>你的密码是</span><b id="donePwd">—</b></div>
    </div>
    <p class="warn-line">请把学号和密码抄写在课本封面或记事本上，下次登录要用到。<br>学号终身不变，即使以后转班、升年级也不会改变。</p>
    <button type="button" class="btn-primary btn-block" id="btnGoHome">我已记下，进入主页</button>
  </div>
</div>

<div class="modal" id="confirmReg" aria-hidden="true">
  <div class="modal-mask"></div>
  <div class="modal-box small-box">
    <div class="modal-head"><h3>请确认你的信息</h3></div>
    <div class="modal-body">
      <div class="confirm-info" id="confirmInfo"></div>
      <p class="muted small">确认无误后点击“确定注册”，学号将自动生成且不可更改。</p>
    </div>
    <div class="modal-foot right">
      <button type="button" class="btn-ghost" id="cancelReg">再检查一下</button>
      <button type="button" class="btn-primary" id="okReg">确定注册</button>
    </div>
  </div>
</div>

<script>
(function () {
  var classes = <?php echo json_encode(array_map(function ($c) {
      return array('id' => (int) $c['id'], 'grade_id' => (int) $c['grade_id'], 'name' => $c['name']);
  }, $classes), JSON_UNESCAPED_UNICODE); ?>;

  var gradeSelect = document.getElementById('gradeSelect');
  var classSelect = document.getElementById('classSelect');
  var msg = document.getElementById('regMsg');
  var btn = document.getElementById('btnReg');
  var submitted = false;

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

  function collect() {
    var gText = gradeSelect.options[gradeSelect.selectedIndex] ? gradeSelect.options[gradeSelect.selectedIndex].text : '';
    var cText = classSelect.options[classSelect.selectedIndex] ? classSelect.options[classSelect.selectedIndex].text : '';
    return {
      grade_id: gradeSelect.value,
      class_id: classSelect.value,
      grade_text: gText,
      class_text: cText,
      name: document.getElementById('studentName').value.trim(),
      password: document.getElementById('password').value.trim(),
      password2: document.getElementById('password2').value.trim()
    };
  }

  function validate(d) {
    if (!d.grade_id || !d.class_id) { return '请选择年级和班级'; }
    if (!d.name) { return '请输入姓名'; }
    if (!/^[\u4e00-\u9fa5A-Za-z·]{1,15}$/.test(d.name)) { return '姓名只能包含汉字或字母'; }
    if (!/^\d{6}$/.test(d.password)) { return '密码必须是6位纯数字'; }
    if (d.password !== d.password2) { return '两次输入的密码不一致'; }
    return '';
  }

  btn.addEventListener('click', function () {
    if (submitted) { return; }
    var d = collect();
    var err = validate(d);
    if (err) { showMsg(err); return; }
    showMsg('');
    document.getElementById('confirmInfo').innerHTML =
      '<div><span>年级班级</span><b>' + d.grade_text + ' ' + d.class_text + '</b></div>' +
      '<div><span>姓名</span><b>' + d.name + '</b></div>' +
      '<div><span>密码</span><b>' + d.password + '</b></div>';
    openModal('confirmReg');
  });

  document.getElementById('cancelReg').addEventListener('click', function () {
    closeModal('confirmReg');
  });

  document.getElementById('okReg').addEventListener('click', function () {
    if (submitted) { return; }
    var d = collect();
    submitted = true;
    btn.disabled = true;
    btn.textContent = '注册中…';
    document.getElementById('okReg').disabled = true;
    closeModal('confirmReg');

    apiPost('register', {
      grade_id: d.grade_id,
      class_id: d.class_id,
      name: d.name,
      password: d.password
    }).then(function (res) {
      if (res.ok) {
        document.getElementById('regCard').classList.add('hidden');
        document.getElementById('regDone').classList.remove('hidden');
        document.getElementById('doneNo').textContent = res.student_no;
        document.getElementById('donePwd').textContent = res.password;
        window.scrollTo(0, 0);
        return;
      }
      showMsg(res.msg || '注册失败');
      submitted = false;
      btn.disabled = false;
      btn.textContent = '注 册';
      document.getElementById('okReg').disabled = false;
    }).catch(function () {
      showMsg('网络连接失败，请稍后重试');
      submitted = false;
      btn.disabled = false;
      btn.textContent = '注 册';
      document.getElementById('okReg').disabled = false;
    });
  });

  document.getElementById('btnGoHome').addEventListener('click', function () {
    window.location.href = '<?php echo e(url('home.php')); ?>';
  });
})();
</script>
<?php page_foot(); ?>
