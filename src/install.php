<?php
/**
 * 小学信息科技打字练习系统 —— 一键安装向导
 * 安装完成后自动生成 config.php 与 install.lock
 */
error_reporting(E_ALL);
ini_set('display_errors', '1');

define('APP_ROOT', __DIR__);
$lockFile = APP_ROOT . '/install.lock';
$cfgFile  = APP_ROOT . '/config.php';

/* ---------------- 已安装拦截 ---------------- */
if (is_file($lockFile)) {
    install_page_head('系统已安装');
    echo '<div class="card center">';
    echo '<div class="big-ico">🔒</div>';
    echo '<h2>系统已安装</h2>';
    echo '<p class="muted">检测到 <code>install.lock</code> 文件，安装向导已锁定，禁止重复执行安装程序。</p>';
    echo '<p class="muted">如需重新安装，请先手动删除服务器上的 <code>install.lock</code>（以及 <code>config.php</code>），并清空数据库后再访问本页面。</p>';
    echo '<p><a class="btn primary" href="./index.php">进入系统首页</a></p>';
    echo '</div>';
    install_page_foot();
    exit;
}

/* ---------------- 环境自检 ---------------- */
$checks = array(
    'PHP 版本 >= 7.0'      => version_compare(PHP_VERSION, '7.0.0', '>='),
    'PDO 扩展'             => extension_loaded('pdo'),
    'PDO_MySQL 扩展'       => extension_loaded('pdo_mysql'),
    'mbstring 扩展'        => extension_loaded('mbstring'),
    'ZipArchive（导入导出 Excel）' => class_exists('ZipArchive'),
    '根目录可写'            => is_writable(APP_ROOT),
);
$envOk = true;
foreach ($checks as $ok) {
    if (!$ok) { $envOk = false; }
}

/* ---------------- 表单处理 ---------------- */
$error   = '';
$success = false;
$post    = array(
    'db_host' => '127.0.0.1',
    'db_port' => '3306',
    'db_name' => 'typing_school',
    'db_user' => 'root',
    'db_pass' => '',
    'admin_user' => 'admin',
    'admin_pass' => 'admin123',
    'site_name' => '信息科技打字练习系统',
);
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    foreach ($post as $k => $v) {
        if (isset($_POST[$k])) {
            $post[$k] = trim((string) $_POST[$k]);
            if ($k === 'db_pass' || $k === 'admin_pass') {
                $post[$k] = (string) $_POST[$k];
            }
        }
    }
    if ($post['db_host'] === '') { $error = '请填写数据库地址'; }
    elseif ($post['db_port'] === '' || !ctype_digit($post['db_port'])) { $error = '数据库端口必须是数字'; }
    elseif (!preg_match('/^[A-Za-z0-9_]+$/', $post['db_name'])) { $error = '数据库名只能包含字母、数字和下划线'; }
    elseif ($post['db_user'] === '') { $error = '请填写数据库账号'; }
    elseif (!preg_match('/^[A-Za-z0-9_]{3,40}$/', $post['admin_user'])) { $error = '管理员账号需为 3-40 位字母、数字或下划线'; }
    elseif (strlen($post['admin_pass']) < 6) { $error = '管理员密码至少 6 位'; }
    elseif (!$envOk) { $error = '服务器环境未满足运行要求，请先解决上方标红项'; }
    elseif (!is_writable(APP_ROOT)) { $error = '项目根目录不可写，无法生成 config.php'; }

    if ($error === '') {
        try {
            $dsn = 'mysql:host=' . $post['db_host'] . ';port=' . $post['db_port'] . ';charset=utf8mb4';
            $pdo = new PDO($dsn, $post['db_user'], $post['db_pass'], array(
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            ));
            $pdo->exec("CREATE DATABASE IF NOT EXISTS `" . $post['db_name'] . "` DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci");
            $pdo->exec("USE `" . $post['db_name'] . "`");

            $sqlFile = APP_ROOT . '/database.sql';
            if (!is_file($sqlFile)) {
                throw new Exception('缺少 database.sql 文件，请重新上传完整程序');
            }
            $raw = file_get_contents($sqlFile);
            $raw = str_replace("\r\n", "\n", (string) $raw);
            $raw = preg_replace('/^\xEF\xBB\xBF/', '', $raw);
            $stmts = explode(';', $raw);
            $tableCount = 0;
            foreach ($stmts as $stmt) {
                $stmt = trim($stmt);
                if ($stmt === '') { continue; }
                if (preg_match('/^INSERT\s+INTO\s+`?([A-Za-z0-9_]+)`?/i', $stmt, $m)) {
                    $tbl = $m[1];
                    $cnt = (int) $pdo->query("SELECT COUNT(*) FROM `" . $tbl . "`")->fetchColumn();
                    if ($cnt > 0) { continue; }
                }
                $pdo->exec($stmt);
                if (stripos($stmt, 'CREATE TABLE') === 0) { $tableCount++; }
            }

            // 管理员账号
            $exists = (int) $pdo->query("SELECT COUNT(*) FROM `admins`")->fetchColumn();
            if ($exists === 0) {
                $st = $pdo->prepare("INSERT INTO `admins` (`username`, `password`, `created_at`) VALUES (?, ?, ?)");
                $st->execute(array($post['admin_user'], password_hash($post['admin_pass'], PASSWORD_DEFAULT), date('Y-m-d H:i:s')));
            } else {
                $st = $pdo->prepare("SELECT `id` FROM `admins` WHERE `username` = ?");
                $st->execute(array($post['admin_user']));
                if (!$st->fetch()) {
                    $st = $pdo->prepare("INSERT INTO `admins` (`username`, `password`, `created_at`) VALUES (?, ?, ?)");
                    $st->execute(array($post['admin_user'], password_hash($post['admin_pass'], PASSWORD_DEFAULT), date('Y-m-d H:i:s')));
                }
            }

            // 站点名称
            $st = $pdo->prepare("INSERT INTO `settings` (`skey`, `svalue`) VALUES ('site_name', ?) ON DUPLICATE KEY UPDATE `svalue` = VALUES(`svalue`)");
            $st->execute(array($post['site_name']));

            // 计算安装目录（兼容 Windows 路径分隔符）
            $script = str_replace('\\', '/', $_SERVER['SCRIPT_NAME']);
            $base = str_replace('\\', '/', dirname($script));
            $base = rtrim($base, '/');
            if ($base === '.' || $base === '/') { $base = ''; }

            $cfg = "<?php\n"
                 . "/* 本文件由 install.php 自动生成，修改数据库信息请直接编辑此处 */\n"
                 . "define('DB_HOST', " . var_export($post['db_host'], true) . ");\n"
                 . "define('DB_PORT', " . var_export($post['db_port'], true) . ");\n"
                 . "define('DB_NAME', " . var_export($post['db_name'], true) . ");\n"
                 . "define('DB_USER', " . var_export($post['db_user'], true) . ");\n"
                 . "define('DB_PASS', " . var_export($post['db_pass'], true) . ");\n"
                 . "define('DB_CHARSET', 'utf8mb4');\n"
                 . "define('APP_BASE', " . var_export($base, true) . ");\n"
                 . "define('APP_NAME', " . var_export($post['site_name'], true) . ");\n"
                 . "define('APP_INSTALLED', true);\n"
                 . "define('APP_DEBUG', false);\n";
            if (file_put_contents($cfgFile, $cfg) === false) {
                throw new Exception('config.php 写入失败，请检查目录权限');
            }
            if (file_put_contents($lockFile, '安装时间：' . date('Y-m-d H:i:s') . "\n请勿删除本文件，否则安装向导可被重复执行。\n") === false) {
                throw new Exception('install.lock 写入失败，请检查目录权限');
            }
            $success = true;
        } catch (Exception $e) {
            $error = '安装失败：' . $e->getMessage();
        } catch (Error $e) {
            $error = '安装失败：' . $e->getMessage();
        }
    }
}

$baseUrl = '';
$script = str_replace('\\', '/', isset($_SERVER['SCRIPT_NAME']) ? $_SERVER['SCRIPT_NAME'] : '/install.php');
$b = rtrim(str_replace('\\', '/', dirname($script)), '/');
if ($b !== '.' && $b !== '/') { $baseUrl = $b; }

install_page_head('安装向导');
?>
<?php if ($success): ?>
  <div class="card center">
    <div class="big-ico">🎉</div>
    <h2>安装成功</h2>
    <p class="muted">数据库 <code><?php echo htmlspecialchars($post['db_name'], ENT_QUOTES, 'UTF-8'); ?></code> 已创建，数据表与初始数据已写入。</p>
    <div class="info-box">
      <div><span>学生端首页</span><a href="<?php echo htmlspecialchars($baseUrl, ENT_QUOTES, 'UTF-8'); ?>/index.php"><?php echo htmlspecialchars($baseUrl, ENT_QUOTES, 'UTF-8'); ?>/index.php</a></div>
      <div><span>教师后台</span><a href="<?php echo htmlspecialchars($baseUrl, ENT_QUOTES, 'UTF-8'); ?>/admin/login.php"><?php echo htmlspecialchars($baseUrl, ENT_QUOTES, 'UTF-8'); ?>/admin/login.php</a></div>
      <div><span>后台账号</span><b><?php echo htmlspecialchars($post['admin_user'], ENT_QUOTES, 'UTF-8'); ?></b></div>
      <div><span>后台密码</span><b><?php echo htmlspecialchars($post['admin_pass'], ENT_QUOTES, 'UTF-8'); ?></b></div>
    </div>
    <p class="warn">安全提示：<code>install.lock</code> 已生成，再次访问 install.php 将被拒绝。请立即登录后台修改默认密码，并删除或改名 <code>install.php</code>。</p>
    <p>
      <a class="btn primary" href="<?php echo htmlspecialchars($baseUrl, ENT_QUOTES, 'UTF-8'); ?>/index.php">进入学生端</a>
      <a class="btn" href="<?php echo htmlspecialchars($baseUrl, ENT_QUOTES, 'UTF-8'); ?>/admin/login.php">进入教师后台</a>
    </p>
  </div>
<?php else: ?>
  <div class="card">
    <h1>信息科技打字练习系统 <span class="tag">安装向导</span></h1>
    <p class="muted">面向小学机房的打字练习系统 · 原生 PHP + MySQL · 安装共 3 步，约 1 分钟完成。</p>

    <h3>① 环境自检</h3>
    <ul class="checks">
      <?php foreach ($checks as $name => $ok): ?>
        <li><span class="<?php echo $ok ? 'ok' : 'bad'; ?>"><?php echo $ok ? '✓' : '✕'; ?></span><?php echo htmlspecialchars($name, ENT_QUOTES, 'UTF-8'); ?></li>
      <?php endforeach; ?>
    </ul>

    <?php if ($error !== ''): ?>
      <div class="alert-error"><?php echo htmlspecialchars($error, ENT_QUOTES, 'UTF-8'); ?></div>
    <?php endif; ?>

    <form method="post" autocomplete="off">
      <h3>② 数据库连接</h3>
      <div class="grid2">
        <label>数据库地址<input type="text" name="db_host" value="<?php echo htmlspecialchars($post['db_host'], ENT_QUOTES, 'UTF-8'); ?>" required></label>
        <label>端口<input type="text" name="db_port" value="<?php echo htmlspecialchars($post['db_port'], ENT_QUOTES, 'UTF-8'); ?>" required></label>
        <label>数据库名（不存在会自动创建）<input type="text" name="db_name" value="<?php echo htmlspecialchars($post['db_name'], ENT_QUOTES, 'UTF-8'); ?>" required></label>
        <label>数据库账号<input type="text" name="db_user" value="<?php echo htmlspecialchars($post['db_user'], ENT_QUOTES, 'UTF-8'); ?>" required></label>
        <label>数据库密码<input type="text" name="db_pass" value="<?php echo htmlspecialchars($post['db_pass'], ENT_QUOTES, 'UTF-8'); ?>"></label>
        <label>站点名称<input type="text" name="site_name" value="<?php echo htmlspecialchars($post['site_name'], ENT_QUOTES, 'UTF-8'); ?>"></label>
      </div>

      <h3>③ 教师管理员账号</h3>
      <div class="grid2">
        <label>管理员账号<input type="text" name="admin_user" value="<?php echo htmlspecialchars($post['admin_user'], ENT_QUOTES, 'UTF-8'); ?>" required></label>
        <label>管理员密码（至少6位）<input type="text" name="admin_pass" value="<?php echo htmlspecialchars($post['admin_pass'], ENT_QUOTES, 'UTF-8'); ?>" required></label>
      </div>

      <p class="muted small">安装过程将自动执行 database.sql 建表，并写入 6 个年级、每个年级 4 个班级以及 10 门示例课程。</p>
      <button class="btn primary big" type="submit" <?php echo $envOk ? '' : 'disabled'; ?>>开始安装</button>
    </form>
  </div>
<?php endif; ?>
<?php
install_page_foot();

function install_page_head($title)
{
    echo '<!DOCTYPE html><html lang="zh-CN"><head><meta charset="utf-8">';
    echo '<meta name="viewport" content="width=device-width, initial-scale=1">';
    echo '<title>' . htmlspecialchars($title, ENT_QUOTES, 'UTF-8') . ' - 打字练习系统</title>';
    echo '<link rel="icon" href="assets/img/logo.svg" type="image/svg+xml">';
    echo '<style>
    *{box-sizing:border-box}
    body{margin:0;padding:40px 16px;background:linear-gradient(160deg,#eef4ff,#f7fbff 40%,#eefaf5);font-family:"Microsoft YaHei","PingFang SC",system-ui,sans-serif;color:#22303f}
    .card{max-width:820px;margin:0 auto;background:#fff;border-radius:18px;padding:34px 38px;box-shadow:0 18px 50px rgba(40,80,140,.12)}
    .card.center{text-align:center}
    h1{font-size:24px;margin:0 0 10px}
    h2{font-size:22px;margin:6px 0 10px}
    h3{font-size:15px;margin:26px 0 12px;color:#1b64d1}
    p{line-height:1.8;margin:8px 0}
    .muted{color:#6b7c8f}
    .small{font-size:13px}
    .tag{font-size:12px;background:#e8f1ff;color:#1b64d1;border-radius:20px;padding:3px 10px;vertical-align:middle;font-weight:400}
    .checks{list-style:none;padding:0;margin:0;display:grid;grid-template-columns:1fr 1fr;gap:8px 16px;font-size:14px}
    .checks li{display:flex;align-items:center;gap:8px}
    .checks .ok{color:#0f9d58;font-weight:700}
    .checks .bad{color:#d93025;font-weight:700}
    .grid2{display:grid;grid-template-columns:1fr 1fr;gap:14px 18px}
    label{display:block;font-size:13px;color:#40546b}
    input[type=text]{width:100%;margin-top:6px;padding:10px 12px;border:1px solid #d5e0ec;border-radius:10px;font-size:14px;outline:none}
    input[type=text]:focus{border-color:#1b64d1;box-shadow:0 0 0 3px rgba(27,100,209,.12)}
    .btn{display:inline-block;padding:11px 22px;border-radius:10px;border:1px solid #d5e0ec;background:#fff;color:#22303f;font-size:14px;text-decoration:none;cursor:pointer;margin:6px 6px 0 0}
    .btn.primary{background:#1b64d1;border-color:#1b64d1;color:#fff}
    .btn.big{padding:13px 34px;font-size:16px;margin-top:20px}
    .btn:disabled{opacity:.5;cursor:not-allowed}
    .alert-error{margin:14px 0;padding:12px 14px;border-radius:10px;background:#fdecea;color:#b3261e;border:1px solid #f5c6c2;font-size:14px}
    .warn{margin-top:16px;padding:12px 14px;border-radius:10px;background:#fff8e6;color:#8a6100;font-size:13px;text-align:left}
    .info-box{margin:18px auto;max-width:480px;text-align:left;background:#f6faff;border:1px solid #e0ecf9;border-radius:12px;padding:14px 18px;font-size:14px}
    .info-box div{display:flex;justify-content:space-between;padding:5px 0}
    .info-box span{color:#6b7c8f}
    .big-ico{font-size:46px;line-height:1}
    code{background:#f1f5fa;padding:1px 6px;border-radius:5px;font-size:.92em}
    a{color:#1b64d1}
    @media(max-width:680px){.grid2,.checks{grid-template-columns:1fr}.card{padding:24px 20px}}
    </style></head><body>';
}

function install_page_foot()
{
    echo '</body></html>';
}
