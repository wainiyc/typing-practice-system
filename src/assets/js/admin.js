/**
 * 教师后台交互脚本：通用接口、动态表单弹窗、确认框
 */
(function () {
  'use strict';

  function meta(name) {
    var el = document.querySelector('meta[name="' + name + '"]');
    return el ? el.getAttribute('content') : '';
  }

  function api(action, data) {
    var body = new URLSearchParams();
    body.append('action', action);
    body.append('csrf', meta('csrf'));
    if (data) {
      Object.keys(data).forEach(function (k) {
        if (data[k] !== null && data[k] !== undefined) { body.append(k, data[k]); }
      });
    }
    return fetch(meta('api'), {
      method: 'POST',
      credentials: 'same-origin',
      cache: 'no-store',
      headers: { 'X-Requested-With': 'XMLHttpRequest' },
      body: body
    }).then(function (r) {
      if (!r.ok) { throw new Error('HTTP ' + r.status); }
      return r.json();
    });
  }

  function el(tag, cls, html) {
    var d = document.createElement(tag);
    if (cls) { d.className = cls; }
    if (html !== undefined) { d.innerHTML = html; }
    return d;
  }

  var modalRoot = null;
  function root() {
    if (modalRoot && document.body.contains(modalRoot)) { return modalRoot; }
    modalRoot = el('div', 'a-modal');
    modalRoot.innerHTML = '<div class="a-mask"></div><div class="a-box"><div class="a-head"><h3></h3>' +
      '<button type="button" class="a-x">×</button></div><div class="a-body"></div><div class="a-foot"></div></div>';
    document.body.appendChild(modalRoot);
    modalRoot.querySelector('.a-mask').addEventListener('click', close);
    modalRoot.querySelector('.a-x').addEventListener('click', close);
    return modalRoot;
  }

  function close() {
    if (modalRoot) { modalRoot.classList.remove('show'); }
  }

  function open(title, bodyHtml, footNodes) {
    var r = root();
    r.querySelector('.a-head h3').textContent = title;
    r.querySelector('.a-body').innerHTML = bodyHtml;
    var foot = r.querySelector('.a-foot');
    foot.innerHTML = '';
    footNodes.forEach(function (n) { foot.appendChild(n); });
    r.classList.add('show');
    return r;
  }

  function btn(text, cls) {
    var b = el('button', cls, text);
    b.type = 'button';
    return b;
  }

  /* ---------------- 确认框 ---------------- */
  function confirmBox(opts) {
    var okBtn = btn(opts.okText || '确定', 'a-btn a-danger');
    var cancelBtn = btn('取消', 'a-btn');
    cancelBtn.addEventListener('click', close);
    var box = open(opts.title || '请确认', '<p class="a-text">' + (opts.text || '') + '</p>', [cancelBtn, okBtn]);
    okBtn.addEventListener('click', function () {
      okBtn.disabled = true;
      var p;
      try {
        p = opts.onOk ? opts.onOk() : null;
      } catch (e) {
        okBtn.disabled = false;
        toast(e.message || '操作失败');
        return;
      }
      Promise.resolve(p).then(function () {
        close();
      }).catch(function (e) {
        okBtn.disabled = false;
        toast(e.message || '操作失败');
      });
    });
    return box;
  }

  /* ---------------- 动态表单 ---------------- */
  function esc(v) {
    return String(v === null || v === undefined ? '' : v).replace(/[&<>"']/g, function (c) {
      return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c];
    });
  }

  function form(opts) {
    var fields = opts.fields || [];
    var html = opts.desc ? '<p class="a-desc">' + opts.desc + '</p>' : '';
    fields.forEach(function (f) {
      html += '<div class="a-field" data-name="' + esc(f.name) + '"><label>' + esc(f.label) + (f.required ? ' <i>*</i>' : '') + '</label>';
      if (f.type === 'select') {
        html += '<select name="' + esc(f.name) + '">';
        (f.options || []).forEach(function (o) {
          var sel = (String(o.value) === String(f.value === undefined ? '' : f.value)) ? ' selected' : '';
          html += '<option value="' + esc(o.value) + '"' + sel + '>' + esc(o.label) + '</option>';
        });
        html += '</select>';
      } else if (f.type === 'textarea') {
        html += '<textarea name="' + esc(f.name) + '" rows="3" placeholder="' + esc(f.placeholder || '') + '">' + esc(f.value) + '</textarea>';
      } else if (f.type === 'static') {
        html += '<div class="a-static">' + esc(f.value) + '</div>';
      } else {
        html += '<input type="' + esc(f.type || 'text') + '" name="' + esc(f.name) + '" value="' + esc(f.value) + '" placeholder="' + esc(f.placeholder || '') + '">';
      }
      if (f.hint) { html += '<div class="a-hint">' + esc(f.hint) + '</div>'; }
      html += '</div>';
    });

    var okBtn = btn(opts.submitText || '保存', 'a-btn a-primary');
    var cancelBtn = btn('取消', 'a-btn');
    cancelBtn.addEventListener('click', close);
    var box = open(opts.title || '编辑', html, opts.footExtra ? [opts.footExtra, cancelBtn, okBtn] : [cancelBtn, okBtn]);
    var body = box.querySelector('.a-body');

    function collect() {
      var data = {};
      fields.forEach(function (f) {
        var input = body.querySelector('[name="' + f.name + '"]');
        if (input) {
          data[f.name] = input.value.trim();
        } else {
          data[f.name] = (f.value === undefined || f.value === null) ? '' : String(f.value);
        }
      });
      return data;
    }

    okBtn.addEventListener('click', function () {
      var values = collect();
      var err = null;
      fields.forEach(function (f) {
        if (f.required && !values[f.name]) { err = err || ('请填写「' + f.label + '」'); }
        if (f.pattern && values[f.name] && !f.pattern.test(values[f.name])) { err = err || (f.patternMsg || '格式不正确'); }
      });
      if (err) { toast(err); return; }
      okBtn.disabled = true;
      okBtn.classList.add('loading');
      var p;
      try {
        p = opts.onSubmit(values);
      } catch (e) {
        okBtn.disabled = false;
        okBtn.classList.remove('loading');
        toast(e.message || '操作失败');
        return;
      }
      Promise.resolve(p).then(function () {
        okBtn.disabled = false;
        okBtn.classList.remove('loading');
      }).catch(function (e) {
        okBtn.disabled = false;
        okBtn.classList.remove('loading');
        toast(e.message || '操作失败');
      });
    });

    return { close: close, collect: collect };
  }

  /* ---------------- 轻提示 ---------------- */
  function toast(text, type) {
    var box = document.getElementById('aToast');
    if (!box) {
      box = el('div', 'a-toast');
      box.id = 'aToast';
      document.body.appendChild(box);
    }
    var item = el('div', 'a-toast-item ' + (type || ''), text);
    box.appendChild(item);
    setTimeout(function () {
      item.style.opacity = '0';
      setTimeout(function () { item.remove(); }, 300);
    }, 2600);
  }

  window.Admin = {
    api: api,
    form: form,
    confirm: confirmBox,
    toast: toast,
    close: close,
    esc: function (s) {
      return String(s === null || s === undefined ? '' : s).replace(/[&<>"']/g, function (c) {
        return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c];
      });
    }
  };
})();
