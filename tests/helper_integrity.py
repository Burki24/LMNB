#!/usr/bin/env python3
"""Verify vendored helper files, dependencies and assets against the local manifest."""

from __future__ import annotations

import hashlib
import json
import re
from pathlib import Path

ROOT = Path(__file__).resolve().parents[1]
CONFIG = json.loads((ROOT / ".helper-sync.json").read_text(encoding="utf-8"))
MANIFEST = json.loads((ROOT / "libs/helper/manifest.json").read_text(encoding="utf-8"))
VERSION_PATTERN = re.compile(r"@version\s+([0-9]+\.[0-9]+\.[0-9]+)")

subscriptions = CONFIG.get("helpers", {})
entries = MANIFEST.get("helpers", {})
if set(subscriptions) != set(entries):
    raise SystemExit(
        f"Helper subscription/manifest mismatch: subscriptions={sorted(subscriptions)}, manifest={sorted(entries)}"
    )


def verify_file(path_value: str, expected_sha: str, label: str) -> Path:
    path = ROOT / path_value
    if not path.is_file():
        raise SystemExit(f"Missing vendored {label}: {path_value}")
    digest = hashlib.sha256(path.read_bytes()).hexdigest()
    if digest != expected_sha:
        raise SystemExit(f"SHA-256 mismatch for {label}: source={digest}, manifest={expected_sha}")
    return path


for name, subscription in sorted(subscriptions.items()):
    meta = entries[name]
    target = str(subscription["target"])
    if meta.get("path") != target:
        raise SystemExit(f"Manifest path mismatch for {name}: {meta.get('path')} != {target}")
    path = verify_file(target, str(meta.get("sha256", "")), f"helper {name}")
    source = path.read_text(encoding="utf-8")
    match = VERSION_PATTERN.search(source)
    if match is None or match.group(1) != meta.get("version"):
        raise SystemExit(
            f"Version mismatch for {name}: source={match.group(1) if match else None}, manifest={meta.get('version')}"
        )

    for dependency in meta.get("dependencies", []):
        if not isinstance(dependency, dict):
            raise SystemExit(f"Invalid dependency entry for {name}")
        dependency_name = str(dependency.get("name", ""))
        dependency_path = str(dependency.get("path", ""))
        dependency_file = verify_file(
            dependency_path,
            str(dependency.get("sha256", "")),
            f"dependency {dependency_name} of {name}",
        )
        dependency_source = dependency_file.read_text(encoding="utf-8")
        dependency_match = VERSION_PATTERN.search(dependency_source)
        if dependency_match is None or dependency_match.group(1) != dependency.get("version"):
            raise SystemExit(
                f"Version mismatch for dependency {dependency_name}: "
                f"source={dependency_match.group(1) if dependency_match else None}, manifest={dependency.get('version')}"
            )

    for asset in meta.get("assets", []):
        if not isinstance(asset, dict):
            raise SystemExit(f"Invalid asset entry for {name}")
        verify_file(
            str(asset.get("path", "")),
            str(asset.get("sha256", "")),
            f"asset of {name}",
        )

print(f"Vendored helper integrity verified ({len(entries)} helpers).")
