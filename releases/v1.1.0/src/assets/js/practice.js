/**
 * 核心打字练习引擎
 * - 逐行推进，整行打对才进入下一行
 * - 拼音提示 + 虚拟键盘高亮 / 敲错整盘变红
 * - 3 秒倒计时后开始计时
 */
(function () {
  'use strict';

  var data = window.PRACTICE_DATA || { lines: [] };
  var LINES = data.lines || [];
  if (LINES.length === 0) { return; }

  var $ = function (id) { return document.getElementById(id); };
  var input    = $('typeInput');
  var hanziRow = $('hanziRow');
  var pinyinRow = $('pinyinRow');
  var kb       = $('keyboard');
  var hint     = $('hint');
  var banner   = $('focusBanner');

  var li = 0;              // 当前行
  var offset = 0;          // 已敲过的拼音字母数（由已上屏的汉字数推算）
  var composing = '';      // 输入法正在拼写的字母
  var composingOk = true;  // 正在拼写的字母是否与拼音一致
  var composingActive = false;
  var cuFired = false;     // 本次组合是否收到过 compositionupdate
  var running = false;
  var finished = false;
  var locked = false;      // 行切换锁
  var errThisLine = 0;
  var prevLen = 0;
  var inputChars = 0;
  var okChars = 0;
  var startTs = 0;
  var timerId = null;
  var pendingDuration = 0;
  var fsAttempts = 0;

  /* ---------------- 虚拟键盘 ---------------- */
  var KB_ROWS = ['qwertyuiop', 'asdfghjkl', 'zxcvbnm'];
  (function buildKeyboard() {
    var html = '';
    KB_ROWS.forEach(function (row, ri) {
      html += '<div class="kb-row kb-row-' + ri + '">';
      for (var i = 0; i < row.length; i++) {
        html += '<span class="key" data-key="' + row.charAt(i) + '">' + row.charAt(i) + '</span>';
      }
      html += '</div>';
    });
    kb.innerHTML = html;
  })();

  /* ----------------------------------------------------------
     拼音音节切分
     教师录入的拼音是连续字母（如 zhuji），这里按汉字个数把它切成音节。
     这样即使用户的输入法不上报 compositionupdate（拼写字母），
     也能根据“已经上屏了几个汉字”准确推进高亮位置。
     ---------------------------------------------------------- */
  // 合法韵母
  var PY_FINALS = { a: 1, o: 1, e: 1, i: 1, u: 1, v: 1, ai: 1, ei: 1, ui: 1, ao: 1, ou: 1, iu: 1,
    ie: 1, ve: 1, ue: 1, er: 1, an: 1, en: 1, in: 1, un: 1, vn: 1, ang: 1, eng: 1, ing: 1, ong: 1,
    ia: 1, iao: 1, ian: 1, iang: 1, iong: 1, ua: 1, uo: 1, uai: 1, uan: 1, uang: 1, ueng: 1 };
  // 可以单独成音节的韵母（零声母）
  var PY_ZERO = { a: 1, o: 1, e: 1, ai: 1, ei: 1, ao: 1, ou: 1, an: 1, en: 1, ang: 1, eng: 1, er: 1 };
  // j/q/x 只拼 i、ü 类韵母
  var PY_JQX = { i: 1, ia: 1, ian: 1, iang: 1, iao: 1, ie: 1, in: 1, ing: 1, iong: 1, iu: 1, u: 1, uan: 1, ue: 1, un: 1 };
  // y / w 声母只拼固定韵母
  var PY_Y = { i: 1, a: 1, e: 1, ao: 1, ou: 1, an: 1, in: 1, ang: 1, ing: 1, ong: 1, u: 1, ue: 1, uan: 1, un: 1 };
  var PY_W = { u: 1, a: 1, o: 1, ai: 1, ei: 1, an: 1, en: 1, ang: 1, eng: 1 };
  var PY_INI_RE = /^(zh|ch|sh|[bpmfdtnlgkhjqxrzcsyw])([a-z]+)$/;

  /** 判断一段字母是否是合法拼音音节（不带声调） */
  function isSyllable(str) {
    if (PY_ZERO[str]) { return true; }
    var m = PY_INI_RE.exec(str);
    if (!m) { return false; }
    var ini = m[1];
    var fin = m[2];
    if (!PY_FINALS[fin]) { return false; }
    var startsI = fin.charAt(0) === 'i';
    // zhi chi shi ri zi ci si：舌尖元音，后面不能再接 ia/in/ing 等
    if (ini === 'zh' || ini === 'ch' || ini === 'sh' || ini === 'r' || ini === 'z' || ini === 'c' || ini === 's') {
      return fin === 'i' || !startsI;
    }
    // g k h 不与 i 类韵母相拼
    if (ini === 'g' || ini === 'k' || ini === 'h') { return !startsI; }
    if (ini === 'j' || ini === 'q' || ini === 'x') { return PY_JQX[fin] === 1; }
    if (ini === 'y') { return PY_Y[fin] === 1; }
    if (ini === 'w') { return PY_W[fin] === 1; }
    return true;
  }

  /** 把连续拼音切成 count 个音节，无法切分时返回 null */
  function splitPinyin(py, count) {
    if (!py || count <= 0) { return null; }
    var failed = {};
    function walk(pos, left) {
      if (left === 0) { return pos === py.length ? [] : null; }
      var restLen = py.length - pos;
      if (restLen < left) { return null; }
      var key = pos + '-' + left;
      if (failed[key]) { return null; }
      var maxLen = Math.min(6, restLen - (left - 1));
      for (var len = maxLen; len >= 1; len--) {
        var part = py.substr(pos, len);
        if (!isSyllable(part)) { continue; }
        var rest = walk(pos + len, left - 1);
        if (rest) { return [part].concat(rest); }
      }
      failed[key] = true;
      return null;
    }
    return walk(0, count);
  }

  /**
   * 兜底切分：教师录入的拼音与汉字数对不上时（例如多打了字母），
   * 从左到右尽量取最长合法音节，保证进度提示仍然可用。
   */
  function splitGreedy(py) {
    var out = [];
    var pos = 0;
    while (pos < py.length) {
      var take = 0;
      var maxLen = Math.min(6, py.length - pos);
      for (var len = maxLen; len >= 1; len--) {
        if (isSyllable(py.substr(pos, len))) { take = len; break; }
      }
      if (take === 0) { take = 1; }
      out.push(py.substr(pos, take));
      pos += take;
    }
    return out;
  }

  /* ---------------- 渲染 ---------------- */
  function chars(str) {
    return Array.from ? Array.from(str) : str.split('');
  }

  // 预处理每一行：统一小写、预切音节
  LINES.forEach(function (ln) {
    ln.content = String(ln.content === undefined || ln.content === null ? '' : ln.content);
    ln.pinyin = String(ln.pinyin === undefined || ln.pinyin === null ? '' : ln.pinyin).toLowerCase();
    ln.syl = splitPinyin(ln.pinyin, chars(ln.content).length) || splitGreedy(ln.pinyin);
    ln.contentChars = chars(ln.content);
  });

  function renderLine() {
    var line = LINES[li];
    var list = chars(line.content);
    var html = '';
    for (var i = 0; i < list.length; i++) {
      html += '<span class="hz-cell">' + list[i] + '</span>';
    }
    hanziRow.innerHTML = html;
    hanziRow.className = 'hanzi-row';
    offset = 0;
    composing = '';
    composingOk = true;
    errThisLine = 0;
    prevLen = 0;
    input.value = '';
    input.classList.remove('is-wrong');
    hint.classList.remove('show');
    $('lineInfo').textContent = '第 ' + (li + 1) + ' / ' + LINES.length + ' 行';
    renderPinyin();
    renderKeyboard();
    paintCells(0);
  }

  function renderPinyin() {
    var py = LINES[li].pinyin;
    var html = '';
    for (var i = 0; i < py.length; i++) {
      var cls = 'py-letter';
      if (i < offset) {
        cls += ' typed';
      } else if (i < offset + composing.length) {
        cls += composingOk ? ' typing' : ' typing-bad';
      } else if (i === offset + composing.length && !composing && running) {
        cls += ' next';
      }
      html += '<span class="' + cls + '">' + py.charAt(i) + '</span>';
    }
    pinyinRow.innerHTML = html;
  }

  function nextLetter() {
    var py = LINES[li].pinyin;
    return py.charAt(offset + composing.length) || '';
  }

  function renderKeyboard() {
    var isWrong = composing.length > 0 && !composingOk;
    // 敲错字母：整个键盘变红，直到退格删除后恢复
    kb.classList.toggle('kb-wrong', isWrong);
    var target = (composing.length > 0 && !composingOk) ? '' : nextLetter();
    var keys = kb.querySelectorAll('.key');
    for (var i = 0; i < keys.length; i++) {
      var letter = keys[i].getAttribute('data-key');
      var on = (letter === target && target !== '' && running && !finished);
      if (on) {
        keys[i].classList.add('next');
      } else {
        keys[i].classList.remove('next');
      }
    }
  }

  function paintCells(typedLen) {
    var target = chars(LINES[li].content);
    var val = chars(input.value);
    var cells = hanziRow.children;
    for (var i = 0; i < cells.length; i++) {
      var cls = 'hz-cell';
      if (i < typedLen) {
        cls += (val[i] === target[i]) ? ' done' : ' wrong';
      } else if (i === typedLen) {
        cls += ' active';
      }
      cells[i].className = cls;
    }
  }

  function updateStats() {
    $('statInput').textContent = inputChars;
    $('statOk').textContent = okChars;
  }

  /**
   * 根据“输入框里已经上屏了几个汉字”推算拼音进度。
   * 这是最可靠的方式：不依赖输入法是否上报组合字母。
   * 例：主机 → 上屏 1 个字（主）→ 拼音已过 zhu（3 个字母）→ 高亮 j
   */
  function syncOffsetFromValue() {
    var syl = LINES[li].syl;
    if (!syl) { return; }
    var typed = chars(input.value).length;
    if (typed > syl.length) { typed = syl.length; }
    var off = 0;
    for (var i = 0; i < typed; i++) { off += syl[i].length; }
    offset = off;
  }

  /** 重新计算“正在拼写的字母”是否与拼音一致，并刷新提示 */
  function updateComposing() {
    var py = LINES[li].pinyin;
    if (composing === '') {
      composingOk = true;
    } else {
      composingOk = (py.substr(offset, composing.length) === composing);
    }
    renderPinyin();
    renderKeyboard();
  }

  /* ---------------- 核心校验 ---------------- */
  function handleValue() {
    if (!running || locked || finished) { return; }
    // 输入法还在拼写时，输入框里是字母，不能当作错字判定
    if (/[A-Za-z]/.test(input.value)) { return; }
    syncOffsetFromValue();
    var target = chars(LINES[li].content);
    var val = chars(input.value);
    var wrongAt = -1;
    for (var i = 0; i < val.length; i++) {
      if (i >= target.length || val[i] !== target[i]) { wrongAt = i; break; }
    }

    paintCells(val.length);

    if (val.length > prevLen && wrongAt >= 0) {
      errThisLine += (val.length - prevLen);
    }
    prevLen = val.length;

    if (wrongAt >= 0) {
      hint.classList.add('show');
      input.classList.add('is-wrong');
    } else {
      hint.classList.remove('show');
      input.classList.remove('is-wrong');
    }

    if (wrongAt < 0 && target.length > 0 && val.length === target.length) {
      completeLine();
    }
  }

  function completeLine() {
    locked = true;
    var lineLen = chars(LINES[li].content).length;
    okChars += lineLen;
    inputChars += lineLen + errThisLine;
    updateStats();
    hanziRow.classList.add('line-done');

    setTimeout(function () {
      hanziRow.classList.remove('line-done');
      if (li + 1 >= LINES.length) {
        finish(true);
        return;
      }
      li++;
      renderLine();
      locked = false;
      input.focus();
    }, 240);
  }

  /* ---------------- 输入法事件 ----------------
     注意：部分输入法（搜狗/微软拼音的某些版本、兼容模式）不会触发
     compositionupdate，拿不到“正在敲的字母”。因此：
     1) 拼音进度以“已上屏汉字数”为准（syncOffsetFromValue），最可靠；
     2) 组合字母只用于“正在拼写”的过程提示，拿不到也不影响主流程。
     -------------------------------------------------- */
  input.addEventListener('compositionstart', function () {
    composing = '';
    composingOk = true;
    composingActive = true;
    cuFired = false;
    renderPinyin();
    renderKeyboard();
  });

  input.addEventListener('compositionupdate', function (ev) {
    cuFired = true;
    var d = ev.data || '';
    if (!/^[A-Za-z]*$/.test(d)) {
      // 少数输入法这里直接给的是候选汉字，忽略即可
      composing = '';
      composingOk = true;
      renderPinyin();
      renderKeyboard();
      return;
    }
    composing = d.toLowerCase();
    updateComposing();
  });

  input.addEventListener('compositionend', function (ev) {
    var typed = composing;
    var okBefore = composingOk;
    composing = '';
    composingOk = true;
    composingActive = false;
    // 拼音无法按汉字切分时，退化为按组合字母长度推进
    if (!LINES[li].syl && okBefore && typed.length > 0) {
      offset = Math.min(LINES[li].pinyin.length, offset + typed.length);
    }
    cuFired = false;
    setTimeout(function () {
      handleValue();
      renderPinyin();
      renderKeyboard();
    }, 0);
  });

  input.addEventListener('input', function (ev) {
    if (ev.isComposing) { return; }
    handleValue();
    renderPinyin();
    renderKeyboard();
  });

  input.addEventListener('keydown', function (ev) {
    if (ev.key === 'Enter') { ev.preventDefault(); return; }
    // 输入法未上报 compositionupdate 时，用按键事件自行累计字母
    if (composingActive && !cuFired && !ev.ctrlKey && !ev.altKey && !ev.metaKey) {
      if (/^[A-Za-z]$/.test(ev.key)) {
        composing += ev.key.toLowerCase();
        updateComposing();
      } else if (ev.key === 'Backspace' && composing.length > 0) {
        composing = composing.slice(0, -1);
        updateComposing();
      } else if (ev.key === 'Escape') {
        composing = '';
        updateComposing();
      }
    }
  });

  /* ---------------- 计时 / 流程 ---------------- */
  function tick() {
    $('statTime').textContent = window.fmtClock ? window.fmtClock(Date.now() - startTs) : '00:00';
  }

  function begin() {
    running = true;
    startTs = Date.now();
    timerId = setInterval(tick, 100);
    tick();
    input.disabled = false;
    renderLine();
    input.focus();
    tryFullscreen();
  }

  function finish(completed) {
    if (finished) { return; }
    finished = true;
    running = false;
    clearInterval(timerId);
    var duration = Date.now() - startTs;
    input.blur();
    input.disabled = true;
    if (document.fullscreenElement && document.exitFullscreen) {
      try { document.exitFullscreen(); } catch (e) {}
    }
    if (!completed) {
      window.location.href = baseUrl() + 'settlement.php?abort=1&course_id=' + data.courseId;
      return;
    }
    pendingDuration = duration;
    submitScore(duration);
  }

  function baseUrl() {
    var m = document.querySelector('meta[name="base"]');
    return m ? m.getAttribute('content') : '/';
  }

  function submitScore(duration) {
    inputChars = Math.max(inputChars, 0);
    window.apiPost('submit_practice', {
      course_id: data.courseId,
      duration_ms: duration,
      chars: inputChars
    }).then(function (res) {
      if (res && res.ok) {
        window.location.href = res.redirect;
        return;
      }
      $('errMsg').textContent = (res && res.msg) ? res.msg : '提交失败，请重试';
      window.openModal('errModal');
    }).catch(function () {
      $('errMsg').textContent = '网络连接失败，请检查机房网络后重试';
      window.openModal('errModal');
    });
  }

  $('btnEnd').addEventListener('click', function () {
    finish(false);
  });

  $('btnRetry').addEventListener('click', function () {
    window.closeModal('errModal');
    submitScore(pendingDuration);
  });

  $('btnBackHome').addEventListener('click', function () {
    window.location.href = baseUrl() + 'home.php';
  });

  /* ---------------- 全屏 ---------------- */
  function tryFullscreen() {
    if (fsAttempts >= 3) { return; }
    var el = document.documentElement;
    var fn = el.requestFullscreen || el.webkitRequestFullscreen || el.msRequestFullscreen;
    if (!fn) { return; }
    fsAttempts++;
    try {
      var p = fn.call(el);
      if (p && p.catch) { p.catch(function () {}); }
    } catch (e) {}
  }

  tryFullscreen();

  document.addEventListener('pointerdown', function () {
    if (running && !finished && !document.fullscreenElement) { tryFullscreen(); }
  }, true);

  document.addEventListener('fullscreenchange', function () {
    if (running && !finished && !document.fullscreenElement) {
      showBanner('已退出全屏，请点击页面任意位置恢复全屏练习');
    }
  });

  /* ---------------- 切屏警告 ---------------- */
  var hideTimer = null;
  function showBanner(text) {
    if (text) { banner.textContent = '⚠ ' + text; }
    banner.classList.add('show');
    if (hideTimer) { clearTimeout(hideTimer); }
  }

  function hideBannerSoon() {
    if (hideTimer) { clearTimeout(hideTimer); }
    hideTimer = setTimeout(function () {
      if (!document.hidden) { banner.classList.remove('show'); }
    }, 2600);
  }

  window.addEventListener('blur', function () {
    if (running && !finished) {
      showBanner('检测到你离开了练习窗口（切屏），请立即回到练习界面继续打字！');
    }
  });

  window.addEventListener('focus', function () {
    if (banner.classList.contains('show')) { hideBannerSoon(); }
  });

  document.addEventListener('visibilitychange', function () {
    if (!running || finished) { return; }
    if (document.hidden) {
      showBanner('检测到你切换了窗口或标签页，请立即回到练习界面！');
    } else {
      hideBannerSoon();
      input.focus();
    }
  });

  /* ---------------- 倒计时 ---------------- */
  renderLine();
  input.disabled = true;

  var cd = 3;
  var cdNum = $('cdNum');
  var cdMask = $('cdMask');
  var cdTimer = setInterval(function () {
    cd--;
    if (cd <= 0) {
      clearInterval(cdTimer);
      cdMask.classList.add('hidden');
      begin();
    } else {
      cdNum.textContent = String(cd);
      cdNum.classList.remove('pop');
      void cdNum.offsetWidth;
      cdNum.classList.add('pop');
    }
  }, 1000);
})();
