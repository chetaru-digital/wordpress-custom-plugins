"""
Build upload-ready zips for the plugins that changed, plus the update manifest.

    py build-zips.py                 -> zips only the plugins whose version differs from the latest
                                        GitHub release, + dist/updates.json for all plugins
    py build-zips.py --all           -> zip every plugin (e.g. first release, or the manifest is unreachable)
    py build-zips.py --tag v2026.12  -> download URLs of the new zips point at release tag "v2026.12"

Each zip contains the plugin folder at its root (what WordPress "Upload Plugin" expects)
and uses forward-slash paths, so it installs correctly on Linux hosts.

Dashboard updates: before zipping, shared/class-chetaru-plugin-updater.php is copied into every
plugin's includes/ folder. Sites read updates.json from the *latest* GitHub release only. Plugins whose
version is unchanged keep their entry (and download URL) from the previously published manifest, so a
release only needs updates.json + the zips that were rebuilt (the script prints the exact command).
Older zips of the same plugin are removed from dist/ so it holds one zip per plugin.
"""
import argparse
import datetime
import json
import re
import sys
import urllib.request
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


def published_manifest(repo: str) -> dict:
    """updates.json of the latest published release, or {} when there is none / it can't be fetched."""
    url = f"https://github.com/{repo}/releases/latest/download/updates.json"
    try:
        with urllib.request.urlopen(urllib.request.Request(url, headers={"User-Agent": "build-zips"}), timeout=20) as r:
            data = json.loads(r.read().decode("utf-8"))
        return data if isinstance(data, dict) else {}
    except Exception as exc:  # noqa: BLE001 - any failure means "build everything"
        print(f"  could not read the published manifest ({exc}); building every plugin")
        return {}


def prune_old_zips(slug: str, keep: Path) -> None:
    """Delete older dist/<slug>-<version>.zip files so dist/ holds one zip per plugin."""
    pattern = re.compile(re.escape(slug) + r"-\d[\w.]*\.zip")
    for old in DIST.glob(f"{slug}-*.zip"):
        if old != keep and pattern.fullmatch(old.name):
            old.unlink()
            print(f"  removed old {old.relative_to(ROOT).as_posix()}")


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
    parser.add_argument("--all", action="store_true", help="rebuild every plugin, not only the changed ones")
    args = parser.parse_args()
    if not re.fullmatch(r"[A-Za-z0-9][A-Za-z0-9._-]*", args.tag):
        sys.exit("--tag must start with a letter/digit and contain only letters, digits, '.', '_' and '-'")

    DIST.mkdir(exist_ok=True)
    plugins = [d for d in sorted(ROOT.iterdir()) if d.is_dir() and (d / f"{d.name}.php").is_file()]
    if not plugins:
        print("No plugins found.")
        return 1

    repo = updater_repo()
    published = {} if args.all else published_manifest(repo)
    manifest = {}
    assets = []
    for plugin in plugins:
        sync_updater(plugin)
        version = plugin_version(plugin / f"{plugin.name}.php")
        entry = published.get(plugin.name)
        if isinstance(entry, dict) and entry.get("version") == version and entry.get("download_url"):
            manifest[plugin.name] = entry
            print(f"  {plugin.name:45} {version:>8}  unchanged, already released")
            prune_old_zips(plugin.name, DIST / f"{plugin.name}-{version}.zip")
            continue
        zip_path = build(plugin)
        prune_old_zips(plugin.name, zip_path)
        manifest[plugin.name] = manifest_entry(plugin, zip_path, repo, args.tag)
        assets.append(zip_path)

    if not assets:
        print("\nNothing changed since the latest release (bump a plugin's Version to release it).")
        return 0

    manifest_path = DIST / "updates.json"
    manifest_path.write_text(json.dumps(manifest, indent=2) + "\n", encoding="utf-8")
    print(f"  {manifest_path.relative_to(ROOT).as_posix():45} manifest for tag {args.tag}")

    files = " ".join(p.relative_to(ROOT).as_posix() for p in [*assets, manifest_path])
    print(
        "\nPublish (sites see it within ~12h, or at once via Dashboard > Updates > Check again):\n"
        f"  gh release create {args.tag} {files} --repo {repo} --title \"{args.tag}\" --latest\n"
        f"or on https://github.com/{repo}/releases/new create tag {args.tag} and attach exactly those files.\n"
        "Unchanged plugins keep downloading from the release they were published in, so don't delete old releases.\n"
        "The release must be published (not draft / pre-release) and the repo must be public."
    )
    return 0


if __name__ == "__main__":
    sys.exit(main())
