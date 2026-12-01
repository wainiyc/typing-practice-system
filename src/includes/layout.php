<?php
/**
 * 学生端页面骨架
 */

function page_head($title, $bodyClass = '')
{
    $siteName = APP_NAME;
    echo '<!DOCTYPE html>';
    echo '<html lang="zh-CN">';
    echo '<head>';
    echo '<meta charset="utf-8">';
    echo '<meta name="viewport" content="width=device-width, initial-scale=1">';
    echo '<meta name="csrf" content="' . e(csrf_token()) . '">';
    echo '<meta name="api" content="' . e(url('api.php')) . '">';
    echo '<meta name="base" content="' . e(url('')) . '">';
    echo '<title>' . e($title) . ' - ' . e($siteName) . '</title>';
    echo '<link rel="icon" href="' . e(url('assets/img/logo.svg')) . '" type="image/svg+xml">';
    echo '<link rel="stylesheet" href="' . e(url('assets/css/style.css')) . '">';
    echo '</head>';
    echo '<body class="' . e($bodyClass) . '">';
}

/** 顶部导航 */
function site_header($stu, $active = '')
{
    $navs = array(
        'home'   => array('url' => url('home.php'), 'text' => '课程练习'),
        'record' => array('url' => url('record.php'), 'text' => '我的记录'),
    );
    echo '<header class="topbar"><div class="wrap topbar-inner">';
    echo '<a class="brand" href="' . e(url('home.php')) . '"><span class="brand-logo">⌨</span><span class="brand-text">' . e(APP_NAME) . '</span></a>';
    echo '<nav class="mainnav">';
    foreach ($navs as $key => $n) {
        echo '<a href="' . e($n['url']) . '" class="' . ($active === $key ? 'active' : '') . '">' . e($n['text']) . '</a>';
    }
    echo '</nav>';
    echo '<div class="userbox">';
    if ($stu) {
        echo '<span class="uclass">' . e($stu['grade_name'] . $stu['class_name']) . '</span>';
        echo '<span class="uname">' . e($stu['name']) . '</span>';
        echo '<span class="upoints" title="总积分">⭐ <b id="myPoints">' . (int) $stu['points'] . '</b></span>';
        echo '<button type="button" class="btn-ghost" id="btnLogout">退出登录</button>';
    }
    echo '</div>';
    echo '</div></header>';
}

/** 通用页脚 + 状态指示灯 + 脚本 */
function page_foot($withCommon = true)
{
    echo '<div id="statusDot" class="status-dot" title="系统状态：正常"></div>';
    if ($withCommon) {
        echo '<script src="' . e(url('assets/js/common.js')) . '"></script>';
    }
    echo '</body></html>';
}

/** 排行榜弹窗外壳 */
function leaderboard_modal_html()
{
    ?>
    <div class="modal" id="lbModal" aria-hidden="true">
      <div class="modal-mask" data-close="1"></div>
      <div class="modal-box lb-box">
        <div class="modal-head">
          <h3 id="lbTitle">排行榜</h3>
          <button type="button" class="modal-x" data-close="1">×</button>
        </div>
        <div class="lb-tabs">
          <button type="button" class="lb-tab active" data-scope="school">全校总榜 <span class="muted">(前10名)</span></button>
          <button type="button" class="lb-tab" data-scope="class">班级榜</button>
          <button type="button" class="btn-refresh" id="lbRefresh" title="刷新榜单">↻ 刷新</button>
        </div>
        <div class="lb-body">
          <table class="lb-table">
            <thead><tr><th style="width:64px">名次</th><th>姓名</th><th>年级班级</th><th style="width:110px">成绩</th></tr></thead>
            <tbody id="lbBody"><tr><td colspan="4" class="lb-empty">正在加载…</td></tr></tbody>
          </table>
        </div>
        <div class="modal-foot"><span class="muted small" id="lbHint"></span></div>
      </div>
    </div>
    <?php
}

/** 通用确认弹窗 */
function confirm_modal_html()
{
    ?>
    <div class="modal" id="confirmModal" aria-hidden="true">
      <div class="modal-mask" data-close="1"></div>
      <div class="modal-box small-box">
        <div class="modal-head"><h3 id="confirmTitle">提示</h3><button type="button" class="modal-x" data-close="1">×</button></div>
        <div class="modal-body" id="confirmBody"></div>
        <div class="modal-foot right">
          <button type="button" class="btn-ghost" data-close="1">取消</button>
          <button type="button" class="btn-primary" id="confirmOk">确定</button>
        </div>
      </div>
    </div>
    <?php
}
