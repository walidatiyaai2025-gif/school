#!/usr/bin/env python3
"""CI check: every bundled language has all required extracted UI phrases."""
import json
from pathlib import Path
from translate_catalogs import CODES, DEST, keys

required = set(keys())
assert len(required) >= 180, f"Expected at least 180 localized source strings, got {len(required)}"
for code in CODES:
    path = DEST / f"{code}.json"
    assert path.is_file(), f"Locale asset missing: {path}"
    raw = json.loads(path.read_text(encoding="utf-8"))
    assert isinstance(raw, dict)
    missing = required - raw.keys()
    empty = [key for key in required if not isinstance(raw.get(key), str) or not raw[key].strip()]
    assert not missing and not empty, f"{code}: missing={list(missing)[:8]} empty={empty[:8]}"
    print(f"{code}: {len(required)} entries, present and nonempty")
print("PASS: 12 offline catalogs cover every extractable English UI phrase.")
