"""HTTP regression for the installed fixed-root bridge, on disposable local files."""
from contextlib import contextmanager
import os
from pathlib import Path
import socket
import subprocess
import tempfile
import time
from urllib.request import urlopen, Request
from urllib.error import HTTPError

ROOT = Path(__file__).resolve().parents[2]
ASSETS = {
    "vendor/bootstrap/bootstrap.rtl.min.css": "text/css",
    "vendor/bootstrap/bootstrap.min.css": "text/css",
    "css/admin-workspace.css": "text/css",
    "js/admin-workspace.js": "text/javascript",
    "js/site-i18n.js": "text/javascript",
}

def free_port():
    with socket.socket() as s:
        s.bind(("127.0.0.1", 0))
        return s.getsockname()[1]

@contextmanager
def local_server(command, url, env=None, cwd=None):
    with tempfile.TemporaryFile() as log:
        p = subprocess.Popen(command, env=env, cwd=cwd, stdout=log, stderr=log)
        try:
            for _ in range(100):
                try:
                    with urlopen(url, timeout=2):
                        break
                except HTTPError:
                    break
                except OSError:
                    if p.poll() is not None:
                        raise AssertionError("Local test server exited")
                    time.sleep(.1)
            else:
                raise AssertionError("Local test server not ready")
            yield
        finally:
            p.terminate()
            try:
                p.wait(timeout=5)
            except subprocess.TimeoutExpired:
                p.kill()
                p.wait()

def assert_fixed_root_assets(app: Path, php="php"):
    app = app.resolve()
    with tempfile.TemporaryDirectory() as temp:
        temp = Path(temp)
        bridge = ROOT / "setup/fixed-root-web/.schoolpdf-bridge.php"
        router = temp / "router.php"
        router.write_text(
            '<?php require getenv("CI_BRIDGE");'
            'if(!schoolpdfServePublicAsset(getenv("CI_PRIVATE_APP"))){'
            'http_response_code(404);echo "Not an asset";}'
        )
        port = free_port()
        url = f"http://127.0.0.1:{port}"
        env = {**os.environ, "CI_BRIDGE": str(bridge), "CI_PRIVATE_APP": str(app)}
        with local_server([php, "-S", f"127.0.0.1:{port}", str(router)], url, env=env, cwd=temp):
            for path, mime in ASSETS.items():
                file = app / "public/assets/schoolpdf" / path
                assert file.is_file(), f"Missing deployed asset: {path}"
                link = url + "/assets/schoolpdf/" + path + "?v=1.1.25"
                with urlopen(link, timeout=10) as response:
                    assert response.status == 200, path
                    assert response.headers.get_content_type() == mime, path
                    assert response.headers["X-Content-Type-Options"] == "nosniff", path
                    assert response.read() == file.read_bytes(), path
                with urlopen(Request(link, method="HEAD"), timeout=10) as response:
                    assert response.status == 200 and response.read() == b"", path
                    assert response.headers.get_content_type() == mime, path
                print("PASS fixed-root GET/HEAD:", path, mime)
            try:
                urlopen(url + "/assets/schoolpdf/not-present.css", timeout=10)
                raise AssertionError("Missing asset returned success")
            except HTTPError as e:
                assert e.code == 404
    print("PASS: all deployed workspace files are accessible through the existing cPanel bridge.")

if __name__ == "__main__":
    assert_fixed_root_assets(ROOT / "backend")
