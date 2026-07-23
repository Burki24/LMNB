#!/usr/bin/env python3
from __future__ import annotations

import json
import re
import sys
from pathlib import Path

ROOT = Path(__file__).resolve().parents[1]
ALLOWED_DIRECTORIES = {'actions', 'docs', 'imgs', 'libs', 'tests'}
GUID_PATTERN = re.compile(r'^\{[0-9A-Fa-f]{8}(?:-[0-9A-Fa-f]{4}){3}-[0-9A-Fa-f]{12}\}$')


def fail(message: str) -> None:
    print(f'ERROR: {message}', file=sys.stderr)
    raise SystemExit(1)


def load_json(path: Path) -> dict[str, object]:
    try:
        data = json.loads(path.read_text(encoding='utf-8'))
    except FileNotFoundError:
        fail(f'Missing file: {path.relative_to(ROOT)}')
    except json.JSONDecodeError as exc:
        fail(f'Invalid JSON in {path.relative_to(ROOT)}: {exc}')
    if not isinstance(data, dict):
        fail(f'{path.relative_to(ROOT)} must contain a JSON object')
    return data


def main() -> None:
    library = load_json(ROOT / 'library.json')
    library_id = library.get('id')
    if not isinstance(library_id, str) or GUID_PATTERN.fullmatch(library_id) is None:
        fail('library.json contains no valid id')

    forbidden_root_files = ['module.php', 'module.json', 'form.json', 'locale.json']
    for filename in forbidden_root_files:
        if (ROOT / filename).exists():
            fail(f'Obsolete module file in library root: {filename}')

    module_ids: dict[str, str] = {}
    module_count = 0

    for directory in sorted(path for path in ROOT.iterdir() if path.is_dir()):
        if directory.name.startswith('.') or directory.name in ALLOWED_DIRECTORIES:
            continue

        module_json = directory / 'module.json'
        module_php = directory / 'module.php'
        if not module_json.is_file():
            fail(f'Module directory {directory.name!r} has no module.json')
        if not module_php.is_file():
            fail(f'Module directory {directory.name!r} has no module.php')

        module = load_json(module_json)
        module_id = module.get('id')
        module_name = module.get('name')
        if not isinstance(module_id, str) or GUID_PATTERN.fullmatch(module_id) is None:
            fail(f'{directory.name}/module.json contains no valid id')
        if not isinstance(module_name, str) or not module_name.strip():
            fail(f'{directory.name}/module.json contains no valid name')
        if module_id in module_ids:
            fail(f'Duplicate module id {module_id}: {module_ids[module_id]} and {directory.name}')

        module_ids[module_id] = directory.name
        module_count += 1

    if module_count == 0:
        fail('No module directories found')

    print(f'Validated library {library_id}: {module_count} unique modules')


if __name__ == '__main__':
    main()
