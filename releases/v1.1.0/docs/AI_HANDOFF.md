# AI 接管文档（typing-practice-system v1.1.0）

> 基于对旧项目 `D:\workbuddy\打字练习系统` 的实际勘察生成。零上下文 AI 应在 30 分钟内定位入口、构建/部署、运行、验收。不确定项标注「待确认」。

## 一、30 秒速览

- **目标**：面向小学机房的纯内网打字练习系统。学生按年级/班级注册（自动终身学号）、逐行练习汉字+拼音、记录用时、生成排行榜并发放积分；教师后台管理年级班级/学生/课程字词并导出成绩。
- **技术栈**：原生 PHP 7.x（PDO）+ MySQL 5.7+、HTML5/CSS3/原生 JS，零第三方依赖（无 Composer/npm）。
- **入口**：`src/index.php`（学生登录）、`src/install.php`（安装向导）、`src/admin/login.php`（教师后台）、`src/api.php`（学生端接口）。
- **部署**：把 `src/` 全部内容作为网站根目录上传 → 访问 `/install.php` 完成安装；本机无 PHP/MySQL，运行时验收**待确认**。
- **自检**：`python tools/selfcheck.py`（5 静态场景）；归档 `python tools/archive.py v1.1.0`。
- **当前版本**：v1.1.0（源自旧项目 v1.0 + v1.1 修复）。
- **仓库**：GitHub 私有 `wainiyc/typing-practice-system`。

## 二、业务硬约束（甲方需求，不可擅改）

1. 运行环境 Ubuntu + 宝塔面板，纯内网；PHP 7.4 推荐 + MySQL 5.7+；全程 PDO 预处理防注入。
2. 前端 HTML5/CSS3/原生 JS，**禁止 Vue/React 等需 Node 编译框架**；仅适配 PC 机房横屏。
3. 一键安装 `install.php`：输入库地址/账号/密码/库名 → 自动建库建表（`database.sql`）→ 生成 `config.php` → 生成 `install.lock` 安全锁（存在则拒绝重装）。
4. 学号：年级2位+班级2位+注册顺序3位，**终身不变**，转班/升学只改显示班级，学号不复用。
5. 密码：学生 6 位纯数字，后台可查看/重置且立即生效。
6. 积分：课程首次通关 +1；再次练习仅破个人最佳 +1；教师手动加减必须填原因。
7. 排行榜：时间榜按个人最佳用时升序、积分榜按总积分降序，同成绩先达成者在前；不显示学号与密码。
8. 练习：整行全对才推进；打错变红并提示退格；虚拟键盘高亮下一个字母；禁止粘贴；切屏出现红色警告横幅。
9. 静默状态灯（绿/黄/红），**绝对禁止弹窗打扰**；不用长效 Cookie，关闭浏览器即退出。
10. 课程下架/删除不扣积分，历史成绩全部保留。

## 三、代码地图（详见需求文档第 5.1/5.4/5.5 节）

```
src/（部署根）
├── install.php          安装向导（环境自检/连接/建表/生成 config 与 lock）
├── index.php            学生登录（学号/姓名）
├── register.php         注册（自动生成学号）
├── home.php             选课 + 排行榜
├── practice.php         练习界面（全屏/倒计时/虚拟键盘，引用 practice.js?v=2）
├── settlement.php       结算（用时/排名/积分）
├── record.php           我的记录
├── api.php              学生端 AJAX 接口
├── logout.php           退出
├── database.sql         9 张表：grades/classes/students/courses/course_lines/
│                        practice_records/point_logs/admins/settings
├── includes/
│   ├── bootstrap.php    APP_ROOT=dirname(__DIR__)，加载 config/db/functions、会话
│   ├── db.php           PDO 连接封装
│   ├── functions.php    url()/e()/csrf/学号与排行榜与积分函数
│   ├── layout.php       学生端页面骨架
│   └── excel.php        极简 xlsx 读写
├── admin/               教师后台 10 个 PHP（login/index/students/courses/words/
│                        grades/recycle/export/api + includes/layout.php）
└── assets/              css(style/admin) js(common/practice/admin) img/logo.svg
docs/                    使用说明/开发文档/AI_HANDOFF/版本总览/原始README/需求整理(610行)
tools/                   selfcheck.py（5 静态场景）/ archive.py（幂等归档）
tests/                   测试说明（运行时验收待确认）
assets/                  项目级素材（当前无内容）
releases/v1.1.0/         版本快照
dist/打字练习系统.zip     当前部署包（与 src 文件集合一致，42 项）
```

## 四、构建/运行/自检命令与预期结果

```bash
# 1. 静态自检（无需 PHP）——预期：5 场景全部 OK
python tools/selfcheck.py

# 2. 部署（在 PHP+MySQL 环境）：把 src/ 全部内容放到网站根目录，访问 /install.php
#    预期：安装向导完成 → 生成 config.php 与 install.lock → 学生端/后台可用

# 3. 版本归档——预期：releases/v1.1.0/ 生成；再次执行报错退出
python tools/archive.py v1.1.0
```

**运行时验收状态：待确认**（本机无 PHP / MySQL）。需在具备环境的机器按 `docs/系统说明与需求整理.md` 附录 B 的已实测用例执行。

## 五、决策记录

| 决策 | 依据 | 默认值 | 风险 |
|---|---|---|---|
| 项目名/仓库名 `typing-practice-system` | 旧目录为中文，按语义转英文小写连字符 | 同名 | 仅容器名变化 |
| 七层结构；Web 应用整体放 `src/` | `APP_ROOT=dirname(__DIR__)` 与 `url()` 依赖同级目录关系 | 源码字节级复制，零适配 | 顶层 assets/ 与 src/assets/ 语义需区分（已文档化） |
| 版本 `v1.1.0` | 旧项目最高为 v1.1（v1.0+v1.1 修复） | 以最高版本起步 | 旧版无独立快照，标历史 |
| 文档处理 | README 部分可用；需求整理 610 行含需求/实现/雷区/验收/交接词，判定可用 | 需求整理原样迁移并在本文引用，不重复造 | README 迁移为 `docs/README-原始.md` |
| 运行时验收 | 本机无 PHP/MySQL | 静态自检 5 场景 + 标注待确认 | 需外部环境复跑 |
| 部署包 | 旧项目有 `打字练习系统.zip`（88KB，42 项） | 作为 dist/ 当前产物，不进快照只记 SHA-256 | 与 src 一致已校验 |
| 仓库私有 + 中文描述 | 用户硬性约束 | private + 中文描述 | 回读核对 |
| 提交身份 | 本机 git `wainicyc <2392901134@qq.com>` | 沿用 | 与 GitHub 登录名不一致，不影响提交 |
| 旧目录处理 | 零改动原则 | 原样保留 | 无 |

## 六、已知坑

- `src/config.php` 含数据库密码、`install.lock` 为安装锁，均由安装器生成，**不得入库**。
- 拼音须与汉字个数对应；改前端 JS 必须加版本号（`practice.js?v=2`）防机房缓存。
- 排行榜无数据：课程须发布且有字词，学生须完整通关（中途「结束练习」不计）。
- 默认后台账号 `admin/admin123` 安装后必须修改。
- 代理环境下 git 默认 schannel TLS 握手失败，用 `git -c http.sslBackend=openssl -c http.version=HTTP/1.1 push`。
- 顶层 `assets/` 与 `src/assets/` 用途不同，勿混淆。

## 七、常见任务 recipe

- **改业务逻辑**：改 `src/api.php` 或 `src/includes/functions.php` → 按需求文档第 5.6 节雷区核对 → 运行时验收。
- **改练习引擎**：改 `src/assets/js/practice.js` → 提升 `practice.php` 中的 `?v=` 版本号 → 实机验证各输入法。
- **改后台**：改 `src/admin/*.php` → 保持 `require dirname(__DIR__).'/includes/bootstrap.php'` 与 `admin/includes/layout.php` 关系。
- **加验收用例**：在 `docs/系统说明与需求整理.md` 附录 B 追加，并同步本文件引用。
- **发版**：见 `docs/开发文档.md` 第 4 节；版本号同步 7 处；归档幂等。

## 八、验收清单（可复现）

- [x] 新项目文件夹在 `D:\Project\typing-practice-system` 新建，未动父目录其他内容
- [x] 结构与七层约定一致
- [x] 现有文档盘点：README 部分可用；需求整理可用（原样迁移并引用）
- [x] 本文档基于实际勘察，不确定项标待确认
- [x] `python tools/selfcheck.py` 5 场景全通过（命令与输出见执行报告）
- [x] 源码字节级一致、部署包与源码集合一致
- [x] 每版本有快照与功能说明，归档脚本幂等
- [x] 版本号 7 处一致
- [x] GitHub 私有仓库创建，中文描述回读一致
- [x] 旧项目完好（36 文件/475K）
- [ ] 运行时验收（需 PHP+MySQL 环境）——待确认
- [x] 决策留痕于本文第 5 节

## 九、交接清单（接手 AI 先读）

1. 读 `docs/AI_HANDOFF.md` 本文 §2 硬约束；再读 `docs/系统说明与需求整理.md` 第 0 章指引。
2. 需要原始需求读第 2 章；改代码读第 4/5 章，尤其 5.6 雷区；验收读附录 B；交给下一个 AI 的开场提示词见附录 E。
3. 运行 `python tools/selfcheck.py` 确认静态健康。
4. 有 PHP+MySQL 环境时按 `docs/使用说明.md` 部署并跑运行时验收。
5. 变更走 `docs/开发文档.md` 发布流程；版本号同步 7 处；禁止覆盖已有版本归档。

## 十、现有文档盘点与差异说明（来源）

- **来源 1**：旧项目 `README.md`（6,610 字节）→ 判定「部分可用」：有目标、环境、安装、目录结构、核心规则、常见问题、安全建议；缺版本策略、决策记录、集中雷区、AI 交接。已原样迁移为 `docs/README-原始.md`，并在新 `README.md` 中补齐路径与版本说明。
- **来源 2**：旧项目 `系统说明与需求整理.md`（47,517 字节 / 610 行）→ 判定「可用」：含原始需求、需求→实现对照、功能详解、技术实现（目录/请求/数据库/接口/算法/雷区）、已修复问题、已知限制、升级方向、附录（初始数据/验收用例/部署步骤/术语/交接提示词）。原样迁移至 `docs/系统说明与需求整理.md`，本文档引用而不重复造。
- **差异**：旧项目为扁平 Web 根目录，新项目 Web 应用整体位于 `src/`（字节级不变，部署时把 `src/` 内容作为网站根目录）；新增七层外层结构与工具脚本；版本由 v1.0/v1.1 归并为迁移基线 v1.1.0。
