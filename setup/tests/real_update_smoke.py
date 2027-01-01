#!/usr/bin/env python3
"""Test the EXACT signed update ZIP against the extracted prior verified Setup ZIP.

Runs only on disposable CI MariaDB databases; never contacts production.
"""
from __future__ import annotations
import base64
import hashlib
import json
import os
from pathlib import Path
import subprocess
import zipfile


def run_real_update_smoke(app: Path, env: dict, php: str) -> None:
    archive = Path(os.environ["SCHOOLPDF_REAL_UPDATE_ARCHIVE"]).resolve()
    target = os.environ["SCHOOLPDF_REAL_UPDATE_TARGET_VERSION"]
    assert archive.is_file(), "exact Update ZIP missing"
    current = json.loads((app / "storage/app/private/install.lock").read_text())["version"]
    # The verified prior Setup archive and the signed manifest determine the
    # supported base version; a stale hard-coded list must not block new releases.
    # The exact version match with the signed manifest is asserted below.
    def semver(value: str) -> tuple[int, int, int]:
        parts = value.split(".")
        assert len(parts) == 3 and all(part.isdigit() and
            (part == "0" or not part.startswith("0")) for part in parts), (
            f"invalid semantic version in real ZIP upgrade: {value}")
        return tuple(int(part) for part in parts)
    assert semver(current) < semver(target), (
        f"real ZIP upgrade must increase the installed version: {current} -> {target}")
    with zipfile.ZipFile(archive) as z:
        assert z.testzip() is None
        manifest_raw = z.read("manifest.json")
        manifest = json.loads(manifest_raw)
        assert manifest["kind"] == "schoolpdf-update"
        assert manifest["target_version"] == target
        assert manifest["supported_base_versions"] == [current]
        assert manifest["git_sha"] == os.environ["GITHUB_SHA"]
        assert "public/app-ads.txt" not in [f["path"] for f in manifest["files"]]
        assert "public/ads.txt" not in [f["path"] for f in manifest["files"]]
        assert not any("storage/" in f["path"] or f["path"] == ".env" for f in manifest["files"])
        assert "resources/views/legal/data-deletion.blade.php" in [f["path"] for f in manifest["files"]]
        assert "vendor/autoload.php" in [f["path"] for f in manifest["files"]]
        detached = base64.b64decode(z.read("signature.ed25519"), validate=True)
        assert len(detached) == 64
    expected_public = Path(os.environ["SCHOOLPDF_UPDATE_PUBLIC_FILE"]).read_text().strip()
    e = env.copy()
    e.pop("SCHOOLPDF_FORM", None)
    e["SCHOOLPDF_SMOKE_TARGET_VERSION"] = target
    e["SCHOOLPDF_SMOKE_EXPECTED_PUBLIC"] = expected_public
    installed_env = (app / ".env").read_bytes()
    if os.environ.get("SCHOOLPDF_REQUIRE_KEY_MATCH") == "1":
        assert ('SCHOOLPDF_ED25519_UPDATE_PUBLIC_KEY="' + expected_public + '"').encode() in installed_env, (
            "previous verified Setup has a different trusted release signer")
    public_validation = subprocess.run(
        [php, "-r",
         '$p=base64_decode(getenv("SCHOOLPDF_SMOKE_EXPECTED_PUBLIC"),true);'
         '$s=base64_decode(getenv("SCHOOLPDF_SMOKE_SIGNATURE"),true);'
         'exit(is_string($p)&&is_string($s)&&sodium_crypto_sign_verify_detached($s,'
         'stream_get_contents(STDIN),$p)?0:4);'],
        input=manifest_raw, env={**e, "SCHOOLPDF_SMOKE_SIGNATURE":base64.b64encode(detached).decode()},
        capture_output=True, timeout=15)
    assert public_validation.returncode == 0, "actual update signature invalid"

    # These are test records in an isolated disposable database only.
    files = app / "storage/app/private"
    files.mkdir(parents=True, exist_ok=True)
    upload = files / "schoolpdf-ci-user-upload.bin"
    upload.write_bytes(b"keep original file bytes across release upgrade\n")
    original_ads = b"google.com, pub-ci-live-edited, DIRECT, ci-fixture\n"
    ads_file = app / "public/app-ads.txt"
    ads_file.write_bytes(original_ads)
    web_ads_file=app / "public/ads.txt"
    original_web_ads=b"google.com, pub-1234567890123456, DIRECT, f08c47fec0942fa0\n"
    web_ads_file.write_bytes(original_web_ads)

    def run_php(source: str, package: Path) -> subprocess.CompletedProcess:
        base = (
            'require $argv[1]."/vendor/autoload.php";'
            '$app=require $argv[1]."/bootstrap/app.php";'
            r'$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();'
            # CI PR runs use a disposable signer; a main release must match the
            # public key installed from the original production Setup archive.
            '$k=getenv("SCHOOLPDF_SMOKE_EXPECTED_PUBLIC");'
            '$app["config"]->set("schoolpdf.update_public_key",$k);'
        )
        return subprocess.run([php, "-r", base + source, str(app), str(package)],
                              env=e, capture_output=True, text=True, timeout=220)

    # Real historical production lineage. The immutable 1.1.2 Setup ZIP is
    # installed, then the exact previously released signed 1.1.3 and 1.1.4
    # updates are applied. Never fake install.lock or skip intermediate schema.
    def apply_prior(env_name: str, target_version: str) -> None:
        package = Path(os.environ[env_name]).resolve()
        assert package.is_file(), f"actual prior {target_version} signed update missing"
        script = (
            'require $argv[1]."/vendor/autoload.php";'
            '$app=require $argv[1]."/bootstrap/app.php";'
            r'$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();'
            '$m=$app->make(App\Services\SystemUpdateManager::class);'
            '$s=$m->stage($argv[2]);$r=$m->install($s["id"]);'
            'if (($r["version"]??"")!==getenv("SCHOOLPDF_EXPECTED_PRIOR_VERSION")) exit(11);'
            'echo "ACTUAL_PRIOR_UPGRADE_OK";'
        )
        prior_run = subprocess.run(
            [php, "-r", script, str(app), str(package)],
            env={**e, "SCHOOLPDF_EXPECTED_PRIOR_VERSION": target_version},
            capture_output=True, text=True, timeout=220)
        assert prior_run.returncode == 0 and "ACTUAL_PRIOR_UPGRADE_OK" in prior_run.stdout, (
            f"actual prior {target_version} signed update failed: " + prior_run.stderr[-1000:])
        assert json.loads((app / "storage/app/private/install.lock").read_text())["version"] == target_version

    if current == "1.1.2":
        apply_prior("SCHOOLPDF_PRIOR_UPDATE_ARCHIVE", "1.1.3")
        current = "1.1.3"
    if current == "1.1.3":
        apply_prior("SCHOOLPDF_MIDDLE_UPDATE_ARCHIVE", "1.1.4")
    if current == "1.1.4":
        apply_prior("SCHOOLPDF_LATEST_PRIOR_UPDATE_ARCHIVE", "1.1.5")
    if current == "1.1.5":
        apply_prior("SCHOOLPDF_PRIOR_1_1_6_UPDATE_ARCHIVE", "1.1.6")
    if current == "1.1.6":
        apply_prior("SCHOOLPDF_PRIOR_1_1_7_UPDATE_ARCHIVE", "1.1.7")
    assert json.loads((app / "storage/app/private/install.lock").read_text())["version"] == manifest["supported_base_versions"][0]

    before = run_php(r'''
use Illuminate\Support\Facades\DB;
DB::table("device_registrations")->insert([
  "installation_id"=>"aaaaaaaa-aaaa-4aaa-8aaa-aaaaaaaaaaaa",
  "token_hash"=>str_repeat("a",64),"platform"=>"android",
  "app_version"=>"1.1.7","locale"=>"en",
  "notifications_enabled"=>0,"push_opt_in"=>0,"analytics_consent"=>1,
  "last_seen_at"=>now(),"created_at"=>now(),"updated_at"=>now()
]);
if (DB::table("users")->where("email","ci-preview@example.invalid")->count()!==1) exit(2);
echo "DISPOSABLE_BASE_READY";''', archive)
    assert before.returncode == 0 and "DISPOSABLE_BASE_READY" in before.stdout, (
        "CI base data fixture failed: " + before.stderr[-600:])

    # A checksum-tampered package with the original valid signature must fail.
    corrupted = app.parent / "tampered-update.zip"
    with zipfile.ZipFile(archive) as original, zipfile.ZipFile(corrupted,"w",zipfile.ZIP_DEFLATED) as bad:
        corrupted_one = False
        for entry in original.infolist():
            value = original.read(entry.filename)
            if entry.filename.startswith("payload/") and not corrupted_one:
                value += b"\nTAMPERED\n"
                corrupted_one = True
            bad.writestr(entry.filename, value)
    bad_result = run_php(r'''
$m=$app->make(App\Services\SystemUpdateManager::class);
try {$m->inspect($argv[2]);exit(5);}
catch (RuntimeException $e) {echo "TAMPER_BLOCKED";}''', corrupted)
    assert bad_result.returncode == 0 and "TAMPER_BLOCKED" in bad_result.stdout, (
        "tampered update accepted " + bad_result.stderr[-450:])
    assert (app / "storage/app/private/install.lock").is_file()

    upgraded = run_php(r'''
$m=$app->make(App\Services\SystemUpdateManager::class);
$s=$m->stage($argv[2]);
$r=$m->install($s["id"]);
if (($r["version"]??"")!==getenv("SCHOOLPDF_SMOKE_TARGET_VERSION")) exit(6);
$b=$app->make(App\Services\SystemBackupManager::class);
$b->verify($r["backup"]);
echo "REAL_ZIP_UPGRADE_OK";''', archive)
    assert upgraded.returncode == 0 and "REAL_ZIP_UPGRADE_OK" in upgraded.stdout, (
        "actual signed release upgrade failed: " + upgraded.stderr[-1100:] +
        " stdout: " + upgraded.stdout[-700:])
    assert (app / ".env").read_bytes() == installed_env, ".env changed"
    assert upload.read_bytes() == b"keep original file bytes across release upgrade\n", "upload changed"
    assert ads_file.read_bytes() == original_ads, "live app-ads.txt overwritten"
    assert web_ads_file.read_bytes() == original_web_ads, "live web ads.txt overwritten"
    assert json.loads((app / "storage/app/private/install.lock").read_text())["version"] == target
    assert (app / "resources/views/legal/data-deletion.blade.php").is_file()
    assert (app / "app/Models/AdApproval.php").is_file(), "new ad policy model missing"
    assert not (app / "storage/framework/down").exists()

    post = run_php(r'''
use Illuminate\Support\Facades\DB;
if (DB::table("users")->where("email","ci-preview@example.invalid")->count()!==1) exit(7);
if (DB::table("device_registrations")->where("installation_id","aaaaaaaa-aaaa-4aaa-8aaa-aaaaaaaaaaaa")->count()!==1) exit(8);
if (DB::table("migrations")->count()<1) exit(9);
if (DB::table("daily_facts")->where("enabled",true)->count()!==14) exit(11);
if ((int)DB::table("daily_fact_settings")->where("id",1)->value("archive_days")!==30) exit(12);
echo "LIVE_DB_ROWS_PRESERVED";''', archive)
    assert post.returncode == 0 and "LIVE_DB_ROWS_PRESERVED" in post.stdout, (
        "DB records not preserved " + post.stderr[-600:])

    replay = run_php(r'''
$m=$app->make(App\Services\SystemUpdateManager::class);
try {$m->inspect($argv[2]);exit(10);}
catch (RuntimeException $e) {echo "REPLAY_BLOCKED";}''',archive)
    assert replay.returncode == 0 and "REPLAY_BLOCKED" in replay.stdout
    if semver(target) >= (1, 1, 25):
        from admin_asset_smoke import assert_fixed_root_assets
        assert_fixed_root_assets(app, php)
    print(f"PASS: exact signed ZIP upgraded actual verified base Setup {current}→{target}.")
    print("PASS: manifest signature, tamper/replay rejection, backup verified,")
    print("admin/device database records, .env, uploads, live app-ads.txt preserved.")
