# v1.1.0 功能说明

首个规范化迁移版本。功能说明：

- 迁移原 v1.0 + v1.1 修复的 PHP Web 应用到七层结构：`src/`（完整 Web 应用）、`docs/`、`assets/`、`tools/`、`tests/`、`releases/`、`dist/`。
- 源码字节级原样复制，PHP 内部路径关系（`APP_ROOT=dirname(__DIR__)`、`url()`）不变，可直接部署。
- 保留能力：学号生成、6 位数字密码、练习引擎、排行榜与积分、教师后台、Excel 导入导出、静默状态灯、防作弊、一键安装与安全锁。
- 迁移现有文档：原始 README（`docs/README-原始.md`）、系统说明与需求整理（`docs/系统说明与需求整理.md`，判定可用）。
- 新增 `tools/selfcheck.py`（5 个静态场景，无需 PHP）、`tools/archive.py`（幂等归档）、`docs/AI_HANDOFF.md` 及使用/开发/版本文档。
- 仓库以私有方式托管，仓库描述为中文。运行时验收需 PHP+MySQL 环境，标注「待确认」。

快照含源码、文档、脚本与校验和；大产物不进快照，见 ARTIFACTS.sha256。
