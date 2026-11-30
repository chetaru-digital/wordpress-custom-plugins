"""
Build upload-ready zips for every plugin in this repo.

    py build-zips.py            -> dist/<plugin>-<version>.zip for each plugin

Each zip contains the plugin folder at its root (what WordPress "Upload Plugin" expects)
and uses forward-slash paths, so it installs correctly on Linux hosts.
"""
import re
import sys
import zipfile
from pathlib import Path

ROOT = Path(__file__).resolve().parent
DIST = ROOT / "dist"
SKIP_NAMES = {".git", ".github", ".claude", "node_modules", ".DS_Store", "Thumbs.db", ".gitignore", ".gitattributes", ".editorconfig"}
SKIP_SUFFIXES = {".zip", ".log", ".map"}


def plugin_version(main_file: Path) -> str:
    match = re.search(r"^\s*\*?\s*Version:\s*([^\s*]+)", main_file.read_text(encoding="utf-8", errors="ignore"), re.M | re.I)
    return match.group(1) if match else "0.0.0"


def build(plugin_dir: Path) -> Path:
    slug = plugin_dir.name
    version = plugin_version(plugin_dir / f"{slug}.php")
    target = DIST / f"{slug}-{version}.zip"
    files = 0
    with zipfile.ZipFile(target, "w", zipfile.ZIP_DEFLATED, compresslevel=9) as zf:
        for path in sorted(plugin_dir.rglob("*")):
            rel = path.relative_to(plugin_dir)
            if any(part in SKIP_NAMES for part in rel.parts) or path.suffix in SKIP_SUFFIXES or not path.is_file():
                continue
            zf.write(path, f"{slug}/{rel.as_posix()}")
            files += 1
    print(f"  {target.relative_to(ROOT).as_posix():45} {files:4} files  {target.stat().st_size / 1024:7.1f} KB")
    return target


def main() -> int:
    DIST.mkdir(exist_ok=True)
    plugins = [d for d in sorted(ROOT.iterdir()) if d.is_dir() and (d / f"{d.name}.php").is_file()]
    if not plugins:
        print("No plugins found.")
        return 1
    print(f"Building {len(plugins)} plugin zips into dist/")
    for plugin in plugins:
        build(plugin)
    return 0


if __name__ == "__main__":
    sys.exit(main())
