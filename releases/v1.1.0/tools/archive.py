# -*- coding: utf-8 -*-
"""幂等版本归档：把源码 + 文档 + 脚本快照到 releases/<version>/。

用法：python tools/archive.py v1.1.0
规则：版本只增不改；目标目录已存在时拒绝覆盖并报错退出；
      大体积产物（dist/*.zip）不进快照，只记 SHA-256 到 ARTIFACTS.sha256。
"""
import argparse
import hashlib
import os
import re
import shutil
import sys

ROOT = os.path.dirname(os.path.dirname(os.path.abspath(__file__)))
RELEASES = os.path.join(ROOT, "releases")
SNAPSHOT_DIRS = ("src", "docs", "tools", "tests")
SNAPSHOT_FILES = ("README.md", "CHANGELOG.md", "VERSION", ".gitignore", ".gitattributes")


def sha256(path):
    h = hashlib.sha256()
    with open(path, "rb") as f:
        for chunk in iter(lambda: f.read(1024 * 1024), b""):
            h.update(chunk)
    return h.hexdigest()


def main():
    parser = argparse.ArgumentParser(description="幂等生成版本快照")
    parser.add_argument("version", help="版本号，例如 v1.1.0")
    args = parser.parse_args()
    version = args.version.strip()
    if not version.startswith("v"):
        print("错误：版本号需以 v 开头", file=sys.stderr)
        return 2
    target = os.path.join(RELEASES, version)
    if os.path.exists(target):
        print(f"错误：目标版本目录已存在，拒绝覆盖：{target}", file=sys.stderr)
        return 3

    os.makedirs(target)
    copied = []
    for d in SNAPSHOT_DIRS:
        s = os.path.join(ROOT, d)
        if os.path.isdir(s):
            shutil.copytree(s, os.path.join(target, d))
            for base, _dirs, files in os.walk(os.path.join(target, d)):
                for name in files:
                    copied.append(os.path.join(base, name))
    for name in SNAPSHOT_FILES:
        s = os.path.join(ROOT, name)
        if os.path.isfile(s):
            dst = os.path.join(target, name)
            shutil.copy2(s, dst)
            copied.append(dst)

    artifacts = []
    dist_dir = os.path.join(ROOT, "dist")
    if os.path.isdir(dist_dir):
        for name in sorted(os.listdir(dist_dir)):
            p = os.path.join(dist_dir, name)
            if os.path.isfile(p):
                artifacts.append((name, os.path.getsize(p), sha256(p)))
    with open(os.path.join(target, "ARTIFACTS.sha256"), "w", encoding="utf-8", newline="\n") as f:
        f.write("# 大体积产物校验和（不进快照，仅记录）\n")
        if artifacts:
            for name, size, digest in artifacts:
                f.write(f"{digest}  dist/{name}  ({size} bytes)\n")
        else:
            f.write("# dist/ 为空\n")

    changelog = os.path.join(ROOT, "CHANGELOG.md")
    section = ""
    if os.path.isfile(changelog):
        text = open(changelog, encoding="utf-8").read()
        m = re.search(rf"^##\s+{re.escape(version)}\b[^\n]*\n(.*?)(?=^##\s|\Z)", text, re.M | re.S)
        if m:
            section = m.group(1).strip()
    notes = os.path.join(target, "RELEASE_NOTES.md")
    with open(notes, "w", encoding="utf-8", newline="\n") as f:
        f.write(f"# {version} 功能说明\n\n")
        f.write(section if section else "（CHANGELOG 未找到该版本条目，待确认）")
        f.write("\n\n快照含源码、文档、脚本与校验和；大产物不进快照，见 ARTIFACTS.sha256。\n")
    copied.append(notes)

    with open(os.path.join(target, "SHA256SUMS.txt"), "w", encoding="utf-8", newline="\n") as f:
        for p in sorted(copied):
            rel = os.path.relpath(p, target).replace(os.sep, "/")
            f.write(f"{sha256(p)}  {rel}\n")
    print(f"归档完成：{target}")
    print(f"快照文件数：{len(copied)}；产物记录数：{len(artifacts)}")
    return 0


if __name__ == "__main__":
    sys.exit(main())
