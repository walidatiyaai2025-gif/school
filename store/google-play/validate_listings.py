#!/usr/bin/env python3
"""Check all 14 Google Play listing translations and field limits."""
import json
from pathlib import Path

root=Path(__file__).resolve().parent
expected={"en-US":"en","ar":"ar","id":"id","hi-IN":"hi","pt-BR":"pt-BR",
          "es-419":"es-419","vi":"vi","bn-BD":"bn","tr-TR":"tr",
          "ur":"ur","th":"th","fr-FR":"fr","de-DE":"de","fil":"fil"}
master=json.loads((root/"listings-all.json").read_text(encoding="utf-8"))
assert master["applicationId"]=="com.fiftysols.schoolpdf"
assert set(master["playListings"])==set(expected)
assert {p.stem for p in (root/"listings").glob("*.json")}==set(expected)
for locale,app_locale in expected.items():
    item=json.loads((root/"listings"/(locale+".json")).read_text(encoding="utf-8"))
    assert item==master["playListings"][locale],f"mismatch: {locale}"
    assert item["locale"]==locale and item["appLocale"]==app_locale
    for key,limit in (("appName",30),("shortDescription",80),("fullDescription",4000)):
        assert isinstance(item[key],str) and item[key].strip(),f"{locale}: empty {key}"
        assert len(item[key])<=limit,f"{locale}: {key}={len(item[key])}>{limit}"
    assert item["appName"].startswith("School PDF:")
    assert "PDF" in item["shortDescription"]
    print(f"{locale}: name {len(item['appName'])}, short {len(item['shortDescription'])}, full {len(item['fullDescription'])} OK")
print("PASS: 14 Google Play locale listings")
