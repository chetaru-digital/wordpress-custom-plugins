"""
Build upload-ready zips for every plugin in this repo, plus the update manifest.

    py build-zips.py                 -> dist/<plugin>-<version>.zip for each plugin + dist/updates.json
    py build-zips.py --tag v2026.12  -> same, with download URLs pointing at release tag "v2026.12"

Each zip contains the plugin folder at its root (what WordPress "Upload Plugin" expects)
and uses forward-slash paths, so it installs correctly on Linux hosts.

Dashboard updates: before zipping, shared/class-chetaru-plugin-updater.php is copied into every
plugin's includes/ folder. Sites read dist/updates.json from the *latest* GitHub release, so every
release must carry updates.json and all the zips it lists (the script prints the exact command).
"""
import argparse
import datetime
import json
import re
import sys
import zipfile
from pathlib import Path

ROOT = Path(__file__).resolve().parent
DIST = ROOT / "dist"
UPDATER = ROOT / "shared" / "class-chetaru-plugin-updater.php"
SKIP_NAMES = {".git", ".github", ".claude", "node_modules", ".DS_Store", "Thumbs.db", ".gitignore", ".gitattributes", ".editorconfig"}
SKIP_SUFFIXES = {".zip", ".log", ".map"}


def header(text: str, name: str, default: str = "") -> str:
    match = re.search(r"^[\s*#@]*" + re.escape(name) + r":\s*(.+?)\s*$", text, re.M | re.I)
    return match.group(1) if match else default


def plugin_version(main_file: Path) -> str:
    return header(main_file.read_text(encoding="utf-8", errors="ignore"), "Version", "0.0.0").split()[0]


def updater_repo() -> str:
    match = re.search(r"const REPO = '([^']+)'", UPDATER.read_text(encoding="utf-8"))
    if not match:
        sys.exit(f"Could not read REPO from {UPDATER}")
    return match.group(1)


def sync_updater(plugin_dir: Path) -> None:
    """Copy the canonical updater into the plugin, so every zip ships the same code."""
    target = plugin_dir / "includes" / UPDATER.name
    source = UPDATER.read_bytes()
    if not target.is_file() or target.read_bytes() != source:
        target.parent.mkdir(exist_ok=True)
        target.write_bytes(source)
        print(f"  synced updater -> {target.relative_to(ROOT).as_posix()}")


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


def manifest_entry(plugin_dir: Path, zip_path: Path, repo: str, tag: str) -> dict:
    text = (plugin_dir / f"{plugin_dir.name}.php").read_text(encoding="utf-8", errors="ignore")
    return {
        "name": header(text, "Plugin Name", plugin_dir.name),
        "version": plugin_version(plugin_dir / f"{plugin_dir.name}.php"),
        "description": header(text, "Description"),
        "requires": header(text, "Requires at least"),
        "tested": header(text, "Tested up to"),
        "requires_php": header(text, "Requires PHP"),
        "download_url": f"https://github.com/{repo}/releases/download/{tag}/{zip_path.name}",
    }


def main() -> int:
    parser = argparse.ArgumentParser(description=__doc__, formatter_class=argparse.RawDescriptionHelpFormatter)
    parser.add_argument("--tag", default="plugins-" + datetime.datetime.now(datetime.timezone.utc).strftime("%Y.%m.%d-%H%M"),
                        help="GitHub release tag the zips will be uploaded to (default: plugins-<UTC date-time>)")
    args = parser.parse_args()
    if not re.fullmatch(r"[A-Za-z0-9][A-Za-z0-9._-]*", args.tag):
        sys.exit("--tag must start with a letter/digit and contain only letters, digits, '.', '_' and '-'")

    DIST.mkdir(exist_ok=True)
    plugins = [d for d in sorted(ROOT.iterdir()) if d.is_dir() and (d / f"{d.name}.php").is_file()]
    if not plugins:
        print("No plugins found.")
        return 1

    repo = updater_repo()
    print(f"Building {len(plugins)} plugin zips into dist/")
    manifest = {}
    assets = []
    for plugin in plugins:
        sync_updater(plugin)
        zip_path = build(plugin)
        manifest[plugin.name] = manifest_entry(plugin, zip_path, repo, args.tag)
        assets.append(zip_path)

    manifest_path = DIST / "updates.json"
    manifest_path.write_text(json.dumps(manifest, indent=2) + "\n", encoding="utf-8")
    print(f"  {manifest_path.relative_to(ROOT).as_posix():45} manifest for tag {args.tag}")

    files = " ".join(p.relative_to(ROOT).as_posix() for p in [*assets, manifest_path])
    print(
        "\nPublish (sites see it within ~12h, or at once via Dashboard > Updates > Check again):\n"
        f"  gh release create {args.tag} {files} --repo {repo} --title \"{args.tag}\" --latest\n"
        f"or on https://github.com/{repo}/releases/new create tag {args.tag} and attach exactly those files.\n"
        "The release must be published (not draft / pre-release) and the repo must be public."
    )
    return 0


if __name__ == "__main__":
    sys.exit(main())
