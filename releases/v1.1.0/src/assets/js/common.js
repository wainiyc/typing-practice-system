/**
 * 公共脚本：接口封装、弹窗、状态指示灯、粘贴拦截
 */
(function () {
  'use strict';

  function meta(name) {
    var el = document.querySelector('meta[name="' + name + '"]');
    return el ? el.getAttribute('content') : '';
  }

  function apiUrl() {
    return meta('api') || 'api.php';
  }

  function csrf() {
    return meta('csrf') || '';
  }

  /** POST 到指定接口 */
  window.requestAPI = function (endpoint, action, data) {
    var body = new URLSearchParams();
    body.append('action', action);
    body.append('csrf', csrf());
    if (data) {
      Object.keys(data).forEach(function (k) {
        if (data[k] !== null && data[k] !== undefined) {
          body.append(k, data[k]);
        }
      });
    }
    return fetch(endpoint, {
      method: 'POST',
      credentials: 'same-origin',
      cache: 'no-store',
      headers: { 'X-Requested-With': 'XMLHttpRequest' },
      body: body
    }).then(function (r) {
      if (!r.ok) { throw new Error('HTTP ' + r.status); }
      return r.json();
    });
  };

  /** 学生端接口 */
  window.apiPost = function (action, data) {
    return window.requestAPI(apiUrl(), action, data);
  };

  window.fetchApi = window.apiPost;

  /* ---------------- 弹窗 ---------------- */
  window.openModal = function (id) {
    var m = document.getElementById(id);
    if (!m) { return; }
    m.classList.add('show');
    m.setAttribute('aria-hidden', 'false');
  };

  window.closeModal = function (id) {
    var m = document.getElementById(id);
    if (!m) { return; }
    m.classList.remove('show');
    m.setAttribute('aria-hidden', 'true');
  };

  document.addEventListener('click', function (ev) {
    var t = ev.target.closest ? ev.target.closest('[data-close]') : null;
    if (t) {
      var modal = t.closest('.modal');
      if (modal) {
        modal.classList.remove('show');
        modal.setAttribute('aria-hidden', 'true');
      }
    }
  });

  /* ---------------- 轻提示 ---------------- */
  window.toast = function (text, type) {
    var box = document.getElementById('toastBox');
    if (!box) {
      box = document.createElement('div');
      box.id = 'toastBox';
      box.className = 'toast-box';
      document.body.appendChild(box);
    }
    var item = document.createElement('div');
    item.className = 'toast-item ' + (type || '');
    item.textContent = text;
    box.appendChild(item);
    setTimeout(function () {
      item.classList.add('out');
      setTimeout(function () { item.remove(); }, 320);
    }, 2400);
  };

  /* ---------------- 粘贴拦截 ---------------- */
  function isField(el) {
    return el && (el.tagName === 'INPUT' || el.tagName === 'TEXTAREA');
  }

  document.addEventListener('paste', function (ev) {
    if (isField(ev.target)) {
      ev.preventDefault();
      window.toast('练习与登录输入框不允许粘贴，请手动输入');
    }
  }, true);

  document.addEventListener('contextmenu', function (ev) {
    if (isField(ev.target)) { ev.preventDefault(); }
  }, true);

  document.addEventListener('keydown', function (ev) {
    if ((ev.ctrlKey || ev.metaKey) && (ev.key === 'v' || ev.key === 'V')) {
      if (isField(ev.target)) {
        ev.preventDefault();
        window.toast('不允许粘贴，请手动输入');
      }
    }
  }, true);

  /* ---------------- 数字输入限制 ---------------- */
  document.addEventListener('input', function (ev) {
    var el = ev.target;
    if (!isField(el)) { return; }
    if (el.getAttribute('inputmode') === 'numeric') {
      var v = el.value.replace(/\D+/g, '');
      if (v !== el.value) { el.value = v; }
    }
  }, true);

  /* ---------------- 退出登录 ---------------- */
  var logoutBtn = document.getElementById('btnLogout');
  if (logoutBtn) {
    logoutBtn.addEventListener('click', function () {
      logoutBtn.disabled = true;
      window.apiPost('logout', {}).then(function (res) {
        window.location.href = (res && res.redirect) ? res.redirect : 'index.php';
      }).catch(function () {
        window.location.href = 'index.php';
      });
    });
  }

  /* ---------------- 静默状态指示灯 ---------------- */
  var dot = document.getElementById('statusDot');
  if (dot) {
    var setState = function (state) {
      dot.className = 'status-dot dot-' + state;
      dot.title = state === 'ok' ? '系统状态：正常' : (state === 'db' ? '系统状态：数据库连接异常' : '系统状态：服务器无法连接');
    };
    var ping = function () {
      var ctrl = null;
      var timer = null;
      var opts = { method: 'GET', credentials: 'same-origin', cache: 'no-store' };
      if (window.AbortController) {
        ctrl = new AbortController();
        opts.signal = ctrl.signal;
        timer = setTimeout(function () { ctrl.abort(); }, 6000);
      }
      var url = meta('api') || 'api.php';
      fetch(url + (url.indexOf('?') >= 0 ? '&' : '?') + 'action=ping&_=' + Date.now(), opts)
        .then(function (r) { return r.json(); })
        .then(function (res) {
          if (timer) { clearTimeout(timer); }
          setState(res && res.db ? 'ok' : 'db');
        })
        .catch(function () {
          if (timer) { clearTimeout(timer); }
          setState('net');
        });
    };
    setState('ok');
    ping();
    setInterval(ping, 15000);
  }

  /* ---------------- 时间格式化 ---------------- */
  window.fmtClock = function (ms) {
    var total = Math.floor(ms / 1000);
    var m = Math.floor(total / 60);
    var s = total % 60;
    return (m < 10 ? '0' + m : m) + ':' + (s < 10 ? '0' + s : s);
  };
})();
