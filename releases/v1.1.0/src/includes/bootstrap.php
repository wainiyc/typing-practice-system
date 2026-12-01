<?php
/**
 * 全局引导文件：加载配置、数据库、会话
 */

define('APP_ROOT', dirname(__DIR__));

if (!is_file(APP_ROOT . '/config.php')) {
    $dir = str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME']));
    $toInstall = (basename($dir) === 'admin') ? '../install.php' : 'install.php';
    header('Location: ' . $toInstall);
    exit;
}

require APP_ROOT . '/config.php';

date_default_timezone_set('Asia/Shanghai');
mb_internal_encoding('UTF-8');

if (!defined('APP_BASE')) { define('APP_BASE', ''); }
if (!defined('APP_NAME')) { define('APP_NAME', '信息科技打字练习系统'); }
if (!defined('APP_DEBUG')) { define('APP_DEBUG', false); }

error_reporting(E_ALL);
if (APP_DEBUG) {
    ini_set('display_errors', '1');
} else {
    ini_set('display_errors', '0');
    ini_set('log_errors', '1');
}

require_once APP_ROOT . '/includes/db.php';
require_once APP_ROOT . '/includes/functions.php';

start_session();
