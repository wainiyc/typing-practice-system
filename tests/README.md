# 测试目录

本机无 PHP/MySQL 运行环境，无法执行运行时验收（安装→注册→练习→结算→后台）。

## 可复现的静态自检

```bash
python tools/selfcheck.py
```

覆盖 5 个场景：目录与入口齐全、PHP require 引用可达、SQL 9 张核心表、部署包与源码一致、版本号一致。

## 运行时验收（待确认）

需在 PHP 7.4+（含 pdo_mysql / mbstring / zip / fileinfo）+ MySQL 5.7+ 环境，按 `docs/使用说明.md` 与 `docs/系统说明与需求整理.md` 附录 B 的用例执行；本机暂不可复现，标注「待确认」。
