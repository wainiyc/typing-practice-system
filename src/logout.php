<?php
/**
 * 学生退出登录：仅销毁会话，不保留任何长效 Cookie
 */
require __DIR__ . '/includes/bootstrap.php';

unset($_SESSION['sid']);
session_regenerate_id(true);

redirect(url('index.php'));
