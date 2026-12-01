<?php
/**
 * 教师后台页面骨架
 */

function admin_menu()
{
    return array(
        'index'    => array('url' => url('admin/index.php'), 'text' => '数据概览', 'icon' => '▤'),
        'students' => array('url' => url('admin/students.php'), 'text' => '学生管理', 'icon' => '👦'),
        'courses'  => array('url' => url('admin/courses.php'), 'text' => '课程管理', 'icon' => '📘'),
        'grades'   => array('url' => url('admin/grades.php'), 'text' => '年级与班级', 'icon' => '🏫'),
        'recycle'  => array('url' => url('admin/recycle.php'), 'text' => '回收站', 'icon' => '🗑'),
        'export'   => array('url' => url('admin/export.php'), 'text' => '数据导出', 'icon' => '⇩'),
    );
}

function admin_head($title, $active = '')
{
    ?>
<!DOCTYPE html>
<html lang="zh-CN">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="csrf" content="<?php echo e(csrf_token()); ?>">
<meta name="api" content="<?php echo e(url('admin/api.php')); ?>">
<meta name="base" content="<?php echo e(url('')); ?>">
<title><?php echo e($title); ?> - 教师后台</title>
<link rel="icon" href="<?php echo e(url('assets/img/logo.svg')); ?>" type="image/svg+xml">
<link rel="stylesheet" href="<?php echo e(url('assets/css/admin.css')); ?>">
</head>
<body class="admin-body">
<div class="admin-shell">
  <aside class="admin-side">
    <div class="as-brand">
      <span class="as-logo">⌨</span>
      <div>
        <b>打字练习系统</b>
        <span>教师后台</span>
      </div>
    </div>
    <nav class="as-nav">
      <?php foreach (admin_menu() as $key => $item): ?>
        <a href="<?php echo e($item['url']); ?>" class="<?php echo $active === $key ? 'active' : ''; ?>">
          <i><?php echo $item['icon']; ?></i><?php echo e($item['text']); ?>
        </a>
      <?php endforeach; ?>
    </nav>
    <div class="as-foot">
      <a href="<?php echo e(url('index.php')); ?>" target="_blank">前台首页 ↗</a>
      <a href="<?php echo e(url('admin/login.php?logout=1')); ?>">退出登录</a>
    </div>
  </aside>
  <div class="admin-main">
    <header class="admin-top">
      <h1><?php echo e($title); ?></h1>
      <div class="admin-user">
        <span><?php echo e(isset($_SESSION['admin_name']) ? $_SESSION['admin_name'] : 'admin'); ?></span>
        <a href="<?php echo e(url('admin/login.php?logout=1')); ?>">退出</a>
      </div>
    </header>
    <div class="admin-content">
    <?php
}

function admin_foot()
{
    echo '<div id="statusDot" class="status-dot" title="系统状态：正常"></div>';
    echo '<script src="' . e(url('assets/js/common.js')) . '"></script>';
    echo '<script src="' . e(url('assets/js/admin.js')) . '"></script>';
    echo '</div></div></body></html>';
}

/** 分页条 */
function admin_pager($pager, $baseUrl, $extraQuery = '')
{
    if ($pager['pages'] <= 1) {
        echo '<div class="pager"><span class="muted">共 ' . (int) $pager['total'] . ' 条</span></div>';
        return;
    }
    $q = $extraQuery === '' ? '' : '&' . ltrim($extraQuery, '&');
    echo '<div class="pager">';
    echo '<span class="muted">共 ' . (int) $pager['total'] . ' 条 · 第 ' . $pager['page'] . ' / ' . $pager['pages'] . ' 页</span>';
    echo '<div class="pager-btns">';
    $prev = max(1, $pager['page'] - 1);
    $next = min($pager['pages'], $pager['page'] + 1);
    echo '<a class="pg ' . ($pager['page'] <= 1 ? 'disabled' : '') . '" href="' . e($baseUrl . '?page=' . $prev . $q) . '">上一页</a>';
    $start = max(1, $pager['page'] - 2);
    $end   = min($pager['pages'], $start + 4);
    for ($i = $start; $i <= $end; $i++) {
        echo '<a class="pg ' . ($i === $pager['page'] ? 'cur' : '') . '" href="' . e($baseUrl . '?page=' . $i . $q) . '">' . $i . '</a>';
    }
    echo '<a class="pg ' . ($pager['page'] >= $pager['pages'] ? 'disabled' : '') . '" href="' . e($baseUrl . '?page=' . $next . $q) . '">下一页</a>';
    echo '</div></div>';
}
