# 小学信息科技打字练习系统（typing-practice-system）

> 当前版本：v1.1.0。面向小学机房的纯内网打字练习系统：原生 PHP（PDO）+ MySQL + HTML/CSS/原生 JS，零第三方依赖。
> 本项目为迁移规范化版本；Web 应用整体位于 `src/`，完整交接文档见 `docs/系统说明与需求整理.md`，AI 接管入口见 `docs/AI_HANDOFF.md`。

## 一、快速开始

1. 环境：PHP 7.4+（扩展 `pdo_mysql`、`mbstring`、`zip`、`fileinfo`）、MySQL 5.7+（utf8mb4）。
2. 将 `src/` 目录下的**全部内容**部署到网站根目录（运行目录为根目录），例如 `/www/wwwroot/typing`。
3. 赋予写权限：`chmod -R 755 <目录>`，`chmod -R 777 <目录>/uploads`。
4. 浏览器访问 `http://你的域名/install.php`，填写数据库与教师管理员信息完成安装。
5. 学生端：`/index.php`；教师后台：`/admin/login.php`（默认 `admin / admin123`，请立即修改，或见需求文档）。

## 二、目录结构（迁移后七层）

```
typing-practice-system/
├── src/                    完整 Web 应用（部署时把此目录内容放到网站根目录）
│   ├── *.php               入口：index/install/api/home/practice/settlement/record/register/logout
│   ├── includes/           bootstrap/db/functions/layout/excel
│   ├── admin/              教师后台（含 admin/includes/layout.php）
│   ├── assets/             Web 静态资源 css/js/img（被 url() 引用，随应用保留）
│   ├── uploads/            导入临时目录（.htaccess + index.html）
│   └── database.sql        建表与初始数据（9 张表）
├── docs/                   使用说明、开发文档、AI 接管、版本总览、原始 README、需求整理
├── assets/                 项目级素材（当前无内容）
├── tools/                  selfcheck.py / archive.py
├── tests/                  测试说明
├── releases/               版本快照（v1.1.0/）
├── dist/                   当前部署包（打字练习系统.zip）
├── VERSION                 v1.1.0
├── CHANGELOG.md            更新日志
└── README.md               本文件
```

## 三、核心规则

- 学号：年级 2 位 + 班级 2 位 + 注册顺序 3 位（如 `0401001`），终身不变；密码为 6 位纯数字。
- 积分：课程首次通关 +1，再练只有破个人最佳才 +1；教师手动加减须填原因。
- 排行榜：时间榜按个人最佳用时升序，积分榜按总积分降序；不显示学号与密码。
- 练习：整行字词全对才推进；打错字变红；虚拟键盘高亮下一个待敲字母；禁止粘贴。
- 数据保护：课程下架/删除不扣学生积分，历史成绩保留。

## 四、自检与打包

```bash
python tools/selfcheck.py                 # 5 个静态场景（无需 PHP）
python tools/archive.py v1.1.0            # 幂等版本归档
```

运行时验收（安装→注册→练习→结算→后台→导入导出）需 PHP+MySQL 环境，详见 `docs/使用说明.md` 与 `docs/系统说明与需求整理.md` 附录 B。

## 五、迁移说明

- Web 应用源码 **字节级原样复制** 至 `src/`，未修改任何 PHP/JS/CSS/SQL；`APP_ROOT = dirname(__DIR__)` 的内部关系保持不变。
- 原 README 迁移为 `docs/README-原始.md`（内容原样保留）；`系统说明与需求整理.md` 判定为可用文档，原样迁移至 `docs/`。
- 旧目录 `D:\workbuddy\打字练习系统` 零改动，作为回退。
