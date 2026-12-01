# -*- coding: utf-8 -*-
"""静态自检脚本（无需 PHP/MySQL）：验证结构、引用、SQL、部署包、版本一致性。

用法：
    python tools/selfcheck.py

本机无 PHP 运行环境，运行时行为（安装→注册→练习→结算）标注「待确认」，
需在具备 PHP 7.4+/pdo_mysql/zip + MySQL 5.7+ 的环境按 docs/使用说明.md 验收。
退出码：0 全通过；非 0 表示有失败项。
"""
import os
import re
import sys
import zipfile

ROOT = os.path.dirname(os.path.dirname(os.path.abspath(__file__)))
SRC = os.path.join(ROOT, "src")


def read(path):
    with open(path, "r", encoding="utf-8") as f:
        return f.read()


def scenario_1_structure():
    """场景1：七层目录与入口文件齐全"""
    errors = []
    for d in ("src", "docs", "assets", "tools", "tests", "releases", "dist"):
        if not os.path.isdir(os.path.join(ROOT, d)):
            errors.append(f"缺失目录 {d}/")
    for f in ("index.php", "install.php", "api.php", "database.sql",
              "includes/bootstrap.php", "admin/login.php", "assets/js/practice.js"):
        if not os.path.isfile(os.path.join(SRC, f)):
            errors.append(f"缺失入口/关键文件 src/{f}")
    return errors


def scenario_2_php_refs():
    """场景2：PHP require/include 的本地文件引用可达"""
    errors = []
    count = 0
    for base, _dirs, files in os.walk(SRC):
        for name in files:
            if not name.endswith(".php"):
                continue
            path = os.path.join(base, name)
            text = read(path)
            for m in re.finditer(r"(?:require|include)(?:_once)?\s*(?:\(| )\s*([^;]+)", text):
                expr = m.group(1).strip()
                if not ("__DIR__" in expr or "dirname(" in expr):
                    continue
                count += 1
                # 只解析以 __DIR__ / dirname(__DIR__) 开头的静态拼接路径
                if "APP_ROOT" in expr or "config.php" in expr:
                    continue
                try:
                    if expr.startswith("__DIR__"):
                        rel = expr[len("__DIR__"):].strip().lstrip(".")
                        rel = rel.lstrip("/").split("'")[0].split('"')[0]
                        target = os.path.join(base, rel)
                    elif expr.startswith("dirname(__DIR__)"):
                        rel = expr[len("dirname(__DIR__)"):].strip().lstrip(".")
                        rel = rel.lstrip("/").split("'")[0].split('"')[0]
                        target = os.path.join(os.path.dirname(base), rel)
                    else:
                        continue
                    if not os.path.exists(target):
                        errors.append(f"{os.path.relpath(path, ROOT)}: 引用不可达 {rel}")
                except Exception:
                    continue
    return errors, count


def scenario_3_sql():
    """场景3：database.sql 含 9 张核心表"""
    text = read(os.path.join(SRC, "database.sql"))
    tables = re.findall(r"CREATE TABLE IF NOT EXISTS `(\w+)`", text, re.I)
    expected = {"grades", "classes", "students", "courses", "course_lines",
                "practice_records", "point_logs", "admins", "settings"}
    missing = expected - set(tables)
    return ([f"SQL 缺表: {t}" for t in sorted(missing)], tables)


def scenario_4_zip():
    """场景4：部署包与 src 文件集合一致"""
    zp = os.path.join(ROOT, "dist", "打字练习系统.zip")
    if not os.path.isfile(zp):
        return ["缺失 dist/打字练习系统.zip"], 0
    with zipfile.ZipFile(zp) as z:
        names = set(n for n in z.namelist() if not n.endswith("/"))
    disk = set()
    for root, _dirs, files in os.walk(SRC):
        for f in files:
            disk.add(os.path.relpath(os.path.join(root, f), SRC).replace(os.sep, "/"))
    # 已知合理差异：部署包含 README.md（面向部署者的说明），
    # src/ 为 Web 运行主体，README 已迁移到项目根与 docs/。
    allowed_extra = {"README.md"}
    extra = names - disk - allowed_extra
    missing = disk - names
    errors = []
    if extra:
        errors.append(f"部署包多出未预期文件: {sorted(extra)}")
    if missing:
        errors.append(f"部署包缺少源码文件: {sorted(missing)}")
    return errors, len(names)


def scenario_5_version():
    """场景5：版本号一致且归档说明存在"""
    version = read(os.path.join(ROOT, "VERSION")).strip()
    errors = []
    for rel in ("README.md", "CHANGELOG.md", "docs/AI_HANDOFF.md",
                "docs/版本总览.md", "docs/开发文档.md", "docs/使用说明.md"):
        p = os.path.join(ROOT, rel)
        if not os.path.isfile(p):
            errors.append(f"缺失文档 {rel}")
        elif version not in read(p):
            errors.append(f"{rel} 未标注版本 {version}")
    rel_dir = os.path.join(ROOT, "releases", version)
    if not os.path.isfile(os.path.join(rel_dir, "RELEASE_NOTES.md")):
        errors.append(f"{version} 缺功能说明")
    return errors, version


def main():
    checks = [
        ("场景1 目录与入口", scenario_1_structure),
        ("场景2 PHP 引用可达", scenario_2_php_refs),
        ("场景3 SQL 核心表", scenario_3_sql),
        ("场景4 部署包一致性", scenario_4_zip),
        ("场景5 版本一致性", scenario_5_version),
    ]
    all_ok = True
    print("== 静态自检（5 场景）==")
    for name, fn in checks:
        result = fn()
        if isinstance(result, tuple):
            errors, detail = result
        else:
            errors, detail = result, ""
        ok = not errors
        all_ok &= ok
        print(f"  {'OK' if ok else 'FAIL'}: {name}" + (f" ({detail})" if detail else ""))
        for e in errors:
            print("    -", e)
    print("\n自检结果：" + ("全部通过 ✓" if all_ok else "存在失败项 ✗"))
    print("注：运行时行为（安装/注册/练习/结算/后台）需 PHP+MySQL 环境验收，本机待确认。")
    return 0 if all_ok else 1


if __name__ == "__main__":
    sys.exit(main())
