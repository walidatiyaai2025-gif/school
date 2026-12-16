"""Exercise real authenticated admin screens through the fixed-root entrypoint in CI."""
import base64
import json
import os
from pathlib import Path
import secrets
import shutil
import subprocess
import tempfile
import time
from urllib.request import Request, urlopen

from admin_asset_smoke import ROOT, free_port, local_server

def run():
    out = ROOT / "i18n-evidence"
    out.mkdir(exist_ok=True)
    with tempfile.TemporaryDirectory(prefix="schoolpdf-ui-ci-") as temp:
        home = Path(temp)
        app = home / "sclpdf"
        shutil.copytree(ROOT / "backend", app, ignore=shutil.ignore_patterns(".git", "node_modules", "__pycache__"))
        web = home / "public_html/sclpdf.50sols.com"
        shutil.copytree(ROOT / "setup/fixed-root-web", web)
        # The source-only fixture uses an isolated database and no live settings.
        (app / "SETUP_MANIFEST.json").write_text(json.dumps({"project": "School PDF", "kind": "fresh-install", "signed_updates": True}))
        (app / "storage/app/private").mkdir(parents=True, exist_ok=True)
        (app / "storage/app/private/install.lock").write_text(json.dumps({"installed": True, "version": "1.1.25"}))
        database = home / "ci.sqlite"
        database.touch()
        port = free_port()
        url = f"http://127.0.0.1:{port}"
        password = secrets.token_urlsafe(24)
        env = {**os.environ, "APP_ENV": "testing", "APP_DEBUG": "false", "APP_URL": url,
               "DB_CONNECTION": "sqlite", "DB_DATABASE": str(database), "SESSION_DRIVER": "file",
               "CACHE_STORE": "file", "QUEUE_CONNECTION": "sync", "CI_ADMIN_PASSWORD": password}
        for key in ["DB_URL", "SESSION_DOMAIN", "ASSET_URL"]:
            env.pop(key, None)
        subprocess.run(["php", "artisan", "optimize:clear"], cwd=app, env=env, check=True, capture_output=True)
        subprocess.run(["php", "artisan", "migrate", "--force"], cwd=app, env=env, check=True, capture_output=True)
        seed = r'''
require "vendor/autoload.php";
$app=require "bootstrap/app.php";
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
\App\Models\User::create(["name"=>"CI administrator","email"=>"ui-admin@example.invalid","password"=>\Illuminate\Support\Facades\Hash::make(getenv("CI_ADMIN_PASSWORD")),"role"=>"super_admin","is_active"=>true]);
$db=\Illuminate\Support\Facades\DB::class;
$t=$db::table("public_practice_topics")->insertGetId(["path_hash"=>hash("sha256","browser-ci"),"country"=>"Kuwait","certificate"=>"British","grade"=>"7","term"=>"1","subject"=>"Science","topic"=>"Energy","published"=>true,"created_at"=>now(),"updated_at"=>now()]);
for($i=1;$i<=27;$i++)$db::table("public_practice_questions")->insert(["topic_id"=>$t,"category"=>"Energy","tags"=>"[]","type"=>"mcq","body"=>sprintf("CI question %02d",$i),"options"=>"[\"A\",\"B\"]","correct_index"=>1,"points"=>1,"published"=>true,"created_at"=>now(),"updated_at"=>now()]);
'''
        subprocess.run(["php", "-r", seed], cwd=app, env=env, check=True, capture_output=True)
        chrome = shutil.which("google-chrome") or shutil.which("chromium")
        driver = shutil.which("chromedriver")
        if not driver and os.environ.get("CHROMEWEBDRIVER"):
            driver = str(Path(os.environ["CHROMEWEBDRIVER"]) / "chromedriver")
        assert chrome and driver and Path(driver).is_file(), "Chrome/ChromeDriver unavailable"
        driver_port = free_port()
        driver_url = f"http://127.0.0.1:{driver_port}"
        def wd(method, path, payload=None):
            req = Request(driver_url + path, data=json.dumps(payload).encode() if payload is not None else None,
                          method=method, headers={"Content-Type": "application/json"})
            with urlopen(req, timeout=45) as response:
                return json.load(response)["value"]
        with local_server(["php", "-S", f"127.0.0.1:{port}", "-t", str(web), str(web / "index.php")], url, env=env, cwd=web):
            with local_server([driver, f"--port={driver_port}"], driver_url + "/status"):
                session = wd("POST", "/session", {"capabilities":{"alwaysMatch":{"browserName":"chrome",
                    "goog:chromeOptions":{"binary":chrome,"args":["--headless=new","--no-sandbox","--disable-dev-shm-usage","--window-size=1600,900"]}}}})
                sid = "/session/" + session["sessionId"]
                def js(script, args=None):
                    return wd("POST", sid+"/execute/sync", {"script":script,"args":args or []})
                def visit(path):
                    wd("POST", sid+"/url", {"url":url+path})
                def wait(script, message):
                    for _ in range(50):
                        if js(script):
                            return
                        time.sleep(.2)
                    raise AssertionError(message)
                def screenshot(name):
                    (out / name).write_bytes(base64.b64decode(wd("GET",sid+"/screenshot")))
                try:
                    visit("/admin/login?lang=ar")
                    wait("return !!document.querySelector('input[name=email]')", "login unavailable")
                    js("document.querySelector('input[name=email]').value=arguments[0];document.querySelector('input[name=password]').value=arguments[1];document.querySelector('main form button').click();", ["ui-admin@example.invalid", password])
                    wait("return location.pathname==='/admin' && !!document.querySelector('.admin-frame')", "authenticated dashboard unavailable")
                    wait("return !!document.querySelector('.admin-panel-tabs') && Array.from(document.styleSheets).some(s=>s.href&&s.href.includes('admin-workspace.css')&&s.cssRules.length>0)", "workspace assets or tabs missing")
                    assert js("const main=document.querySelector('main');const frame=document.querySelector('.admin-frame');return main.clientWidth>1000&&getComputedStyle(frame).display==='grid'&&document.documentElement.dir==='rtl'&&document.documentElement.scrollWidth<=innerWidth+2;"), "desktop workspace not full width"
                    assert js("return Array.from(document.styleSheets).some(s=>s.href&&s.href.includes('bootstrap.rtl.min.css')&&s.cssRules.length>100)"), "RTL Bootstrap not loaded"
                    screenshot("admin-overview-rtl.png")
                    visit("/admin/practice?panel=questions&lang=ar")
                    wait("return !!document.querySelector('#practice-question-grid[data-grid-ready]')", "question grid did not initialize")
                    assert js("const t=document.querySelector('#practice-question-grid');return t.querySelectorAll('input[data-select-question]').length===10&&t.classList.contains('table-striped')&&!t.closest('[data-admin-panel]').hidden;"), "question grid or page size incorrect"
                    js("document.querySelector('#practice-question-grid [data-select-all]').click();const a=document.querySelector('#bulk-action');a.value='publish';a.dispatchEvent(new Event('change',{bubbles:true}));")
                    assert js("return Array.from(document.querySelectorAll('input[data-select-question]')).every(x=>x.checked)&&!document.querySelector('#practice-bulk-form button[type=submit]').disabled;"), "bulk selection not working"
                    screenshot("admin-question-bank-rtl.png")
                    js("const p=document.querySelector('[data-admin-panel=topics]');document.querySelector('[aria-controls=\"'+p.id+'\"]').click();")
                    assert js("return !document.querySelector('[data-admin-panel=topics]').hidden&&document.querySelector('[data-admin-panel=questions]').hidden"), "topic tab not functional"
                    js("document.querySelector('[data-site-languages] [data-lang=en]').click()")
                    wait("return document.documentElement.dir==='ltr'&&Array.from(document.styleSheets).some(s=>s.href&&s.href.includes('/bootstrap.min.css')&&s.cssRules.length>100)", "LTR Bootstrap not loaded")
                    screenshot("admin-topics-ltr.png")
                    wd("POST",sid+"/window/rect",{"width":390,"height":844})
                    wait("return getComputedStyle(document.querySelector('[data-sidebar-toggle]')).display!=='none'","responsive menu missing")
                    js("document.querySelector('[data-sidebar-toggle]').click()")
                    assert js("return document.querySelector('#admin-sidebar').classList.contains('is-open')"), "mobile navigation not opening"
                    screenshot("admin-mobile-menu.png")
                    js("document.querySelector('[data-sidebar-toggle]').click()")
                    assert js("return document.documentElement.scrollWidth<=innerWidth+2"), "mobile horizontal overflow"
                    screenshot("admin-mobile-content.png")
                    print("PASS authenticated fixed-root browser: Bootstrap RTL/LTR, full-width, tabs, 10-row grid, multi-select and mobile navigation")
                finally:
                    wd("DELETE", sid)
if __name__ == "__main__":
    run()
