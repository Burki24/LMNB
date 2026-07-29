#!/usr/bin/env python3
from __future__ import annotations

import json
import subprocess
import sys
import tempfile
from pathlib import Path

ROOT = Path(__file__).resolve().parents[1]
SCRIPT = ROOT / '.github' / 'scripts' / 'update_library_metadata.py'
SOURCE_SHA = '1234567890abcdef1234567890abcdef12345678'


def run_update(file_path: Path, *, base_version: str, increment: int) -> dict[str, object]:
    subprocess.run(
        [
            sys.executable,
            str(SCRIPT),
            '--file',
            str(file_path),
            '--sha',
            SOURCE_SHA,
            '--date',
            '1784785429',
            '--increment',
            str(increment),
            '--base-version',
            base_version,
        ],
        check=True,
    )
    return json.loads(file_path.read_text(encoding='utf-8'))


def main() -> None:
    with tempfile.TemporaryDirectory() as temporary_directory:
        library_file = Path(temporary_directory) / 'library.json'
        library_file.write_text(
            json.dumps(
                {
                    'id': '{1E7A03DC-E40A-4646-8D28-FBC9E73007C5}',
                    'version': '1.13',
                    'build': 0,
                    'date': 0,
                }
            ),
            encoding='utf-8',
        )

        updated = run_update(library_file, base_version='1.14', increment=1)
        if updated['version'] != '1.15':
            raise SystemExit(
                'Expected base version 1.14 to advance to 1.15 even when the '
                'working-tree file was reset to 1.13.'
            )

        updated = run_update(library_file, base_version='1.15', increment=2)
        if updated['version'] != '1.17':
            raise SystemExit('Expected two source commits to advance 1.15 to 1.17.')

        library_file.write_text(
            json.dumps({**updated, 'version': '2.0'}),
            encoding='utf-8',
        )
        updated = run_update(library_file, base_version='1.17', increment=1)
        if updated['version'] != '2.0':
            raise SystemExit(
                'Expected an explicit version jump from 1.17 to 2.0 to be preserved.'
            )

        updated = run_update(library_file, base_version='2.0', increment=1)
        if updated['version'] != '2.1':
            raise SystemExit('Expected the next source commit after 2.0 to advance to 2.1.')

    print('Metadata updater regression tests passed')


if __name__ == '__main__':
    main()
