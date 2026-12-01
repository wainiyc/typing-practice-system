# 小学信息科技打字练习系统

面向小学机房的纯内网打字练习系统。原生 PHP（PDO）+ MySQL + HTML/CSS/原生 JS，无需 Node.js、无需 Composer，上传即用。

---

## 一、环境要求

| 项目 | 要求 |
| --- | --- |
| 服务器 | Ubuntu / CentOS（宝塔面板）或任意支持 PHP 的空间 |
| PHP | 7.4 推荐（7.0 及以上均可运行） |
| PHP 扩展 | `pdo_mysql`、`mbstring`、`zip`（导入导出 Excel 必需）、`fileinfo` |
| MySQL | 5.7 及以上（utf8mb4） |
| 浏览器 | Chrome / Edge 最新版（仅适配 PC 横屏） |

## 二、安装（约 1 分钟）

1. 把整个目录上传到网站根目录，例如 `/www/wwwroot/typing`。
2. 宝塔面板 → 网站 → 设置 → **运行目录**保持为根目录；如需伪静态，无需额外配置。
3. 给根目录写权限（用于生成 `config.php` 与 `install.lock`）：
   ```bash
   chown -R www:www /www/wwwroot/typing
   chmod -R 755 /www/wwwroot/typing
   chmod -R 777 /www/wwwroot/typing/uploads
   ```
4. 浏览器打开 `http://你的域名/install.php`，依次填写：
   - 数据库地址、端口、库名（不存在会自动创建）、账号、密码
   - 教师管理员账号与密码
5. 点击「开始安装」，系统会自动：
   - 创建数据库、执行 `database.sql` 建表
   - 写入 6 个年级、每个年级 4 个班级、10 门示例课程
   - 生成 `config.php` 与安全锁 `install.lock`
6. 安装完成后**建议删除或改名 `install.php`**（即使不删，`install.lock` 存在时也会拒绝再次安装）。

学生端：`/index.php`　教师后台：`/admin/login.php`（默认 `admin / admin123`，请立即修改）

## 三、目录结构

```
打字练习系统/
├── install.php            一键安装向导（含 install.lock 安全锁）
├── database.sql           建库建表 + 初始数据
├── config.php             安装后自动生成（数据库连接、站点名、部署路径）
├── api.php                学生端统一 AJAX 接口
├── index.php              登录页（学号登录 / 姓名登录）
├── register.php           注册页（自动生成学号）
├── home.php               选课主页 + 排行榜
├── practice.php           打字练习界面（全屏 / 倒计时 / 虚拟键盘）
├── settlement.php         结算页（用时、排名、前十榜、积分提示）
├── record.php             我的记录
├── logout.php             退出登录
├── includes/
│   ├── bootstrap.php      配置加载、会话、错误处理
│   ├── db.php             PDO 连接与查询封装
│   ├── functions.php      公共函数（学号生成、排行榜、积分）
│   ├── layout.php         学生端页面骨架
│   └── excel.php          极简 xlsx 读写（导入导出）
├── admin/
│   ├── login.php          教师登录
│   ├── index.php          数据概览
│   ├── students.php       学生管理（分页 / 改班级 / 查改密码 / 加减积分）
│   ├── courses.php        课程管理（分页 / 草稿发布 / 删除）
│   ├── words.php          字词管理（单行增删改 + Excel 批量导入）
│   ├── grades.php         年级与班级管理
│   ├── recycle.php        回收站（学生 / 课程）
│   ├── export.php         数据导出（班级成绩 / 学生名单 / 导入模板）
│   ├── api.php            后台统一接口
│   └── includes/layout.php 后台页面骨架
├── assets/
│   ├── css/style.css      学生端样式
│   ├── css/admin.css      后台样式
│   ├── js/common.js       接口封装 / 弹窗 / 状态灯 / 粘贴拦截
│   ├── js/practice.js     打字引擎
│   └── js/admin.js        后台交互
└── uploads/               导入文件临时目录
```

## 四、核心规则说明

- **学号**：年级 2 位 + 班级 2 位 + 注册顺序 3 位，例如四年级一班第 1 个注册为 `0401001`。学号终身不变，转班只改班级信息，学号不复用。
- **密码**：注册时必须 6 位纯数字；教师后台可查看、可重置（重置立即生效）。
- **积分**：课程首次通关 +1；再次练习只有打破个人最佳纪录才 +1；教师手动加减必须填写原因，学生下次结算时会收到提示。
- **排行榜**：时间榜按个人最佳用时升序；积分榜按总积分降序；成绩相同则先达成者在前。全校总榜只显示前 10，班级榜显示全班。榜单**不显示学号与密码**。
- **练习判定**：整行字词全部打对才推进到下一行，字数统计随之更新；打错的字变红并提示「按退格键删掉」；拼音提示区已打过的字母变黑，虚拟键盘高亮下一个待敲字母，敲错则整盘变红。
- **数据保护**：课程下架或删除不会扣除学生已获得的积分，历史成绩全部保留。

## 五、常见问题

**1. 安装时提示「根目录不可写」**
宝塔 → 文件 → 选中目录 → 权限，设为 755、所有者 `www`；或临时 `chmod 777` 后再改回。

**2. 导入 Excel 提示「服务器未开启 ZipArchive 扩展」**
宝塔 → 软件商店 → PHP 设置 → 安装扩展 `zip`，重载 PHP。

**3. 学生打字时虚拟键盘不变红 / 不高亮**
系统已做兼容处理：拼音进度按「输入框里已上屏的汉字数」推进，不依赖输入法是否上报组合字母，因此搜狗、微软拼音、QQ 拼音、百度拼音等均可正常高亮。若仍异常，请确认课程拼音与汉字个数对应（如「主机 → zhuji」），并在浏览器中按 Ctrl+F5 强制刷新一次（practice.js 已带版本号，正常升级不会用到旧缓存）。复制粘贴会被直接拦截。

**4. 排行榜没有数据**
课程需为「已发布」状态且已录入字词；学生必须完整通关（中途点「结束练习」不记录成绩）。

**5. 想重新安装**
删除服务器上的 `install.lock` 与 `config.php`，清空数据库后再访问 `install.php`。

## 六、安全建议

- 上线后立即修改教师后台默认密码。
- 建议删除 `install.php`，或在 Nginx 中禁止访问：`location = /install.php { deny all; }`。
- `config.php` 含有数据库密码，切勿外传；建议仅管理员可读。
- 系统不使用长效 Cookie，关闭浏览器即退出登录，适合机房多班级轮换。

---

版本 v1.0 · 原生 PHP + MySQL 实现 · 无第三方依赖
