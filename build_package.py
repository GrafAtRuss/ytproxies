#!/usr/bin/env python3
"""Собирает установочный пакет pkg_ytproxies и подставляет SHA-256 в update.xml."""

import hashlib
import os
import zipfile
from pathlib import Path

ROOT = Path(__file__).resolve().parent
DIST = ROOT / "dist"
PKG_NAME = "pkg_ytproxies-1.0.6.zip"


def zip_dir(src: Path, dest: Path, include_zip: bool = False) -> None:
    if dest.exists():
        dest.unlink()
    with zipfile.ZipFile(dest, "w", compression=zipfile.ZIP_DEFLATED) as archive:
        for dirpath, dirnames, filenames in os.walk(src):
            dirnames.sort()
            for name in sorted(filenames):
                full = Path(dirpath) / name
                rel = full.relative_to(src).as_posix()
                if rel.endswith(".DS_Store"):
                    continue
                if rel.endswith(".zip") and not include_zip:
                    continue
                archive.write(full, rel)


def main() -> None:
    DIST.mkdir(exist_ok=True)
    component = DIST / "com_ytproxies.zip"
    plugin = DIST / "plg_webservices_ytproxies.zip"
    zip_dir(ROOT / "com_ytproxies", component)
    zip_dir(ROOT / "plg_webservices_ytproxies", plugin)

    pkg_dir = ROOT / "pkg_ytproxies"
    (pkg_dir / "com_ytproxies.zip").write_bytes(component.read_bytes())
    (pkg_dir / "plg_webservices_ytproxies.zip").write_bytes(plugin.read_bytes())

    package = DIST / PKG_NAME
    zip_dir(pkg_dir, package, include_zip=True)
    digest = hashlib.sha256(package.read_bytes()).hexdigest()

    update = ROOT / "update.xml"
    raw = update.read_text(encoding="utf-8")
    if "PLACEHOLDER_SHA256" in raw:
        raw = raw.replace("PLACEHOLDER_SHA256", digest)
    else:
        import re
        raw, count = re.subn(r"<sha256>[0-9a-f]{64}</sha256>", f"<sha256>{digest}</sha256>", raw)
        if count != 2:
            raise SystemExit(f"expected 2 sha256 tags, updated {count}")
    update.write_text(raw, encoding="utf-8")
    print(package)
    print(digest)


if __name__ == "__main__":
    main()
