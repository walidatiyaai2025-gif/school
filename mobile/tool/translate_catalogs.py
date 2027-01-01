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


def translate_batch(code: str, phrases: list[str]) -> dict[str, str]:
    """Translate several UI strings in a single request and preserve ordering.

    Google's /translate_a/t dictionary-client endpoint accepts repeated
    q parameters, unlike the /single endpoint. This reduces requests and
    lets the process fail fast on any incomplete/misaligned batch.
    """
    language = TARGET.get(code, code)
    to_request = [s for s in phrases if s not in ("School PDF", "PDF", "ICT", "English")]
    output = {s: s for s in phrases if s not in to_request}
    if not to_request:
        return output
    params = [("client", "dict-chrome-ex"), ("sl", "en"), ("tl", language)]
    params.extend(("q", s) for s in to_request)
    url = "https://translate.googleapis.com/translate_a/t?" + urllib.parse.urlencode(params)
    last = None
    for attempt in range(4):
        try:
            req = urllib.request.Request(url, headers={
                "User-Agent": "Mozilla/5.0 SchoolPDF-l10n-ci/1.0"
            })
            with urllib.request.urlopen(req, timeout=24) as response:
                result = json.load(response)
            if not isinstance(result, list) or len(result) != len(to_request):
                raise ValueError(f"Expected {len(to_request)} translations; got {str(result)[:160]}")
            for original, translation in zip(to_request, result):
                if isinstance(translation, list):
                    translation = translation[0] if translation else ""
                if not isinstance(translation, str) or not translation.strip():
                    raise ValueError("Empty or invalid translation from service")
                output[original] = translation.strip()
            return output
        except Exception as exc:
            last = exc
            time.sleep(min(2 ** attempt, 8))
    raise RuntimeError(f"{code} batch failed ({to_request[:2]!r}): {last}")


def chunks(phrases: list[str]):
    """Keep encoded URLs short and batches small to prevent rate limits."""
    chunk = []
    length = 0
    for phrase in phrases:
        encoded_size = len(urllib.parse.quote_plus(phrase)) + 3
        if chunk and (len(chunk) >= 25 or length + encoded_size > 3500):
            yield chunk
            chunk = []
            length = 0
        chunk.append(phrase)
        length += encoded_size
    if chunk:
        yield chunk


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
        for batch in chunks(missing):
            previous.update(translate_batch(code, batch))
            time.sleep(.25)
        # Retain hand-authored entries used by dynamic keys the extractor cannot see.
        final = {**previous, **{key:previous[key] for key in keys_to_translate}}
        if any(not isinstance(v,str) or not v.strip() for v in final.values()):
            raise RuntimeError(f"Missing/invalid translations: {code}")
        path.write_text(json.dumps(final,ensure_ascii=False,indent=2,sort_keys=True)+"\n", encoding="utf-8")
        print(f"[{code}] {len(final)} translations committed to asset",flush=True)
    print(f"Generated {len(CODES)} x {len(keys_to_translate)} offline entries")


if __name__ == "__main__":
    main()
