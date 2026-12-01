#!/usr/bin/env python3
"""Generate bundled, offline School PDF translations.

Run only in CI during development. No translation service is called by the app.
The unofficial Google Translate public endpoint is best-effort and not a
production SLA; fail hard rather than shipping partially populated languages.
"""
from __future__ import annotations
import ast
import json
import os
import re
import sys
import time
import urllib.parse
import urllib.request
from concurrent.futures import ThreadPoolExecutor, as_completed
from pathlib import Path

ROOT = Path(__file__).resolve().parents[1]
DEST = ROOT / "assets" / "translations"
CODES = ("id", "hi", "pt-BR", "es-419", "vi", "bn", "tr", "ur", "th", "fr", "de", "fil")
TARGET = {"pt-BR": "pt", "es-419": "es"}


def quoted_args(source: str) -> set[str]:
    # Extract English copy from the existing S.t(ar, en) calls. Dart supports
    # adjacent literal concatenation; also harvest literal tr(ar,en) helpers.
    result: set[str] = set()
    rex = re.compile(
        r"(?<![A-Za-z_])(?:t|tr|_t)\s*\(\s*"
        r"(?P<ar>'(?:\\.|[^'\\])*'|\"(?:\\.|[^\"\\])*\")"
        r"\s*,\s*(?P<en>'(?:\\.|[^'\\])*'|\"(?:\\.|[^\"\\])*\")",
        re.DOTALL,
    )
    for match in rex.finditer(source):
        raw = match.group("en")
        try:
            # ast.literal_eval for simple Dart strings with Python-compatible
            # escapes. Interpolated expressions are intentionally excluded.
            value = ast.literal_eval(raw)
        except (SyntaxError, ValueError):
            continue
        if isinstance(value, str) and value.strip() and '$' not in value:
            result.add(value)
    return result


def keys() -> list[str]:
    values: set[str] = set()
    for f in sorted((ROOT / "lib").rglob("*.dart")):
        values.update(quoted_args(f.read_text(encoding="utf-8")))
    # Core subjects are data, not .t() calls; translation requests must include them.
    values.update((
        "Mathematics", "Arabic Language", "English", "Science",
        "Social Studies", "ICT", "Religious Education", "Physics", "Chemistry",
        "Biology", "History", "Geography", "Statistics", "Accounting",
        "Computer Science", "Economics", "Choose language",
    ))
    return sorted(values)


def translate_one(code: str, phrase: str) -> str:
    language = TARGET.get(code, code)
    # Don't translate the trademark or short product acronyms.
    if phrase in ("School PDF", "PDF", "ICT", "English"):
        return phrase
    query = urllib.parse.urlencode({
        "client": "gtx", "sl": "en", "tl": language, "dt": "t", "q": phrase,
    })
    url = "https://translate.googleapis.com/translate_a/single?" + query
    last = None
    for attempt in range(5):
        try:
            req = urllib.request.Request(url, headers={
                "User-Agent": "Mozilla/5.0 SchoolPDF-l10n-ci/1.0"
            })
            with urllib.request.urlopen(req, timeout=22) as response:
                data = json.load(response)
            translated = ''.join(part[0] for part in data[0] if part and part[0])
            if not translated.strip():
                raise ValueError("Empty translation")
            return translated.strip()
        except Exception as exc:
            last = exc
            time.sleep(min(2**attempt, 12))
    raise RuntimeError(f"{code} translation failed for {phrase[:70]!r}: {last}")


def main() -> None:
    keys_to_translate = keys()
    if len(keys_to_translate) < 180:
        raise RuntimeError(f"Unexpectedly low source-copy coverage: {len(keys_to_translate)}")
    DEST.mkdir(parents=True, exist_ok=True)
    for code in CODES:
        path = DEST / f"{code}.json"
        previous = json.loads(path.read_text(encoding="utf-8")) if path.exists() else {}
        missing = [key for key in keys_to_translate if not previous.get(key)]
        print(f"[{code}] translating {len(missing)} missing phrases", flush=True)
        with ThreadPoolExecutor(max_workers=6) as executor:
            futures = {executor.submit(translate_one, code, k):k for k in missing}
            for future in as_completed(futures):
                key = futures[future]
                previous[key] = future.result()
        final = {key:previous[key] for key in keys_to_translate}
        if any(not isinstance(v,str) or not v.strip() for v in final.values()):
            raise RuntimeError(f"Missing/invalid translations: {code}")
        path.write_text(json.dumps(final,ensure_ascii=False,indent=2,sort_keys=True)+"\n", encoding="utf-8")
        print(f"[{code}] {len(final)} translations committed to asset",flush=True)
    print(f"Generated {len(CODES)} x {len(keys_to_translate)} offline entries")


if __name__ == "__main__":
    main()
