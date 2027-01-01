"""Unit-level cryptographic and package integrity tests, never release evidence."""
import base64
import hashlib
import json
import os
from pathlib import Path
import subprocess
import sys
import tempfile
import unittest
import zipfile

from test_setup_builder import SetupBuilderTest

SCRIPT=Path(__file__).resolve().parents[1]/'build_signed_update.py'

class SignedUpdateBuilderTest(unittest.TestCase):
    def fixture(self, path):
        root = SetupBuilderTest().fixture(path)
        (root / 'setup/RELEASE_NOTES_AR.md').write_text('Release acceptance fixture', encoding='utf-8')
        (root/'backend/composer.json').write_text(json.dumps({'require':{'laravel/framework':'^12.0'}}))
        (root/'backend/database/migrations/sample.php').write_text('<?php')
        return root

    def signer(self):
        php = (
            '$p=sodium_crypto_sign_keypair();'
            'echo json_encode(['
            'base64_encode(sodium_crypto_sign_secretkey($p)),'
            'base64_encode(sodium_crypto_sign_publickey($p))]);'
        )
        result=subprocess.run(['php','-r',php],capture_output=True,text=True,check=True)
        return json.loads(result.stdout)

    def build(self, root, key=None, lock_sha=None, allow_vendor_upgrade=False):
        env=os.environ.copy()
        env.pop('SCHOOLPDF_RELEASE_ED25519_KEY_B64',None)
        if key:
            env['SCHOOLPDF_RELEASE_ED25519_KEY_B64']=key
        if lock_sha is None:
            lock_sha=hashlib.sha256((root/'backend/composer.lock').read_bytes()).hexdigest()
        return subprocess.run([sys.executable,str(SCRIPT),
            '--root',str(root),'--git-sha','a'*40,'--from-version','1.1.1',
            '--verified-base-lock-sha',lock_sha] + (['--allow-verified-vendor-upgrade'] if allow_vendor_upgrade else []),env=env,capture_output=True,text=True)

    def test_refuses_unsigned_release(self):
        with tempfile.TemporaryDirectory() as directory:
            root=self.fixture(directory)
            result=self.build(root)
            self.assertNotEqual(result.returncode,0)
            self.assertIn('protected GitHub release signing key',result.stderr)
            self.assertFalse(list((root/'setup/output').glob('*.zip')))

    def test_rejects_unknown_base_lock(self):
        with tempfile.TemporaryDirectory() as directory:
            root=self.fixture(directory)
            private,_=self.signer()
            result=self.build(root,private,'0'*64)
            self.assertNotEqual(result.returncode,0)
            self.assertIn('production dependencies changed',result.stderr)

    def test_allows_explicit_full_vendor_upgrade_candidate_with_signed_manifest(self):
        with tempfile.TemporaryDirectory() as directory:
            root = self.fixture(directory)
            private, _ = self.signer()
            base = '0'*64
            result = self.build(root, private, base, allow_vendor_upgrade=True)
            self.assertEqual(result.returncode, 0, result.stderr)
            with zipfile.ZipFile(root / 'setup/output/SchoolPDF-Update-v1.1.2.zip') as z:
                manifest = json.loads(z.read('manifest.json'))
                self.assertTrue(manifest['full_vendor_upgrade'])
                self.assertEqual(manifest['base_production_lock_sha256'],base)
                self.assertIn('payload/vendor/autoload.php', z.namelist())

    def test_accepts_ed25519_seed_and_derives_same_public_key(self):
        with tempfile.TemporaryDirectory() as directory:
            root = self.fixture(directory)
            private, public = self.signer()
            seed = base64.b64encode(base64.b64decode(private)[:32]).decode('ascii')
            result = self.build(root, seed)
            self.assertEqual(result.returncode, 0, result.stderr)
            emitted = (root / 'setup/output/SchoolPDF-Release-Public-Key.txt').read_text().strip()
            self.assertEqual(emitted, public)
            with zipfile.ZipFile(root / 'setup/output/SchoolPDF-Update-v1.1.2.zip') as archive:
                manifest = archive.read('manifest.json')
                signature = base64.b64decode(archive.read('signature.ed25519'), validate=True)
            verification = subprocess.run(
                ['php', '-r',
                 '$signature=base64_decode(getenv("SIG"),true);'
                 '$public=base64_decode(getenv("PUB"),true);'
                 'exit(sodium_crypto_sign_verify_detached($signature,'
                 'stream_get_contents(STDIN),$public)?0:1);'],
                input=manifest, capture_output=True,
                env={**os.environ, 'SIG': base64.b64encode(signature).decode(), 'PUB': public},
            )
            self.assertEqual(verification.returncode, 0)

    def test_rejects_mismatched_64_byte_secret(self):
        with tempfile.TemporaryDirectory() as directory:
            root = self.fixture(directory)
            private, _ = self.signer()
            corrupt = bytearray(base64.b64decode(private))
            corrupt[-1] ^= 1
            broken = base64.b64encode(corrupt).decode('ascii')
            result = self.build(root, broken)
            self.assertNotEqual(result.returncode, 0)
            self.assertIn('invalid protected Ed25519 signer', result.stderr)
            self.assertNotIn(broken, result.stderr)
            self.assertFalse(list((root / 'setup/output').glob('*.zip')))

    def test_rejects_malformed_base64_signer(self):
        with tempfile.TemporaryDirectory() as directory:
            root = self.fixture(directory)
            result = self.build(root, 'not-valid@base64')
            self.assertNotEqual(result.returncode, 0)
            self.assertIn('invalid protected Ed25519 signer', result.stderr)
            self.assertFalse(list((root / 'setup/output').glob('*.zip')))

    def test_signs_exact_manifest_and_excludes_live_data(self):
        with tempfile.TemporaryDirectory() as directory:
            root=self.fixture(directory)
            (root/'backend/storage/app/private').mkdir(parents=True)
            (root/'backend/storage/app/private/user-upload.pdf').write_bytes(b'user content')
            private,public=self.signer()
            result=self.build(root,private)
            self.assertEqual(result.returncode,0,result.stderr)
            archive=root/'setup/output/SchoolPDF-Update-v1.1.2.zip'
            self.assertTrue(archive.is_file())
            with zipfile.ZipFile(archive) as z:
                self.assertIsNone(z.testzip())
                names=z.namelist()
                self.assertIn('payload/vendor/autoload.php',names)
                self.assertNotIn('payload/.env.example',names)
                self.assertNotIn('payload/storage/app/private/user-upload.pdf',names)
                manifest=z.read('manifest.json')
                signature=base64.b64decode(z.read('signature.ed25519'),validate=True)
                parsed=json.loads(manifest)
                self.assertEqual(parsed['target_version'],'1.1.2')
                self.assertEqual(parsed['supported_base_versions'],['1.1.1'])
                self.assertEqual(parsed['git_sha'],'a'*40)
                self.assertEqual(parsed['dependencies'],{'laravel/framework':'^12.0'})
                self.assertEqual(parsed['migrations'],['database/migrations/sample.php'])
                self.assertEqual(len(signature),64)
                verify=subprocess.run(['php','-r',
                    '$sig=base64_decode(getenv("SIG"),true);'
                    '$key=base64_decode(getenv("PUB"),true);'
                    'exit(sodium_crypto_sign_verify_detached($sig,stream_get_contents(STDIN),$key)?0:1);'],
                    input=manifest,env={**os.environ,'SIG':base64.b64encode(signature).decode(),'PUB':public},
                    capture_output=True)
                self.assertEqual(verify.returncode,0)
            self.assertNotIn(private,archive.read_bytes().decode('latin1','ignore'))
            sha=(root/'setup/output/SchoolPDF-Update-v1.1.2.zip.sha256').read_text().split()[0]
            self.assertEqual(sha,hashlib.sha256(archive.read_bytes()).hexdigest())

if __name__=='__main__':
    unittest.main()
