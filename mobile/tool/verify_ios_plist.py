#!/usr/bin/env python3
"""Verify generated iOS plist/Podfile/AppDelegate release invariants.

Never prints the Meta client token.
"""
from pathlib import Path
import os
import plistlib
import sys

root = Path(__file__).resolve().parent.parent
info = root / 'ios/Runner/Info.plist'
podfile = root / 'ios/Podfile'
delegate = root / 'ios/Runner/AppDelegate.swift'
for path in (info, podfile, delegate):
    if not path.is_file():
        raise SystemExit(f'Missing generated iOS file: {path}')

with info.open('rb') as f:
    plist = plistlib.load(f)

errors = []
if plist.get('GADApplicationIdentifier') != 'ca-app-pub-3218037275900725~3605936884':
    errors.append('GADApplicationIdentifier is not the real School PDF iOS AdMob App ID')
if plist.get('FacebookAppID') != '1891359038946523':
    errors.append('FacebookAppID mismatch')
for key in ('FacebookAutoInitEnabled', 'FacebookAutoLogAppEventsEnabled',
            'FacebookAdvertiserIDCollectionEnabled', 'FBSDKAutoLogMetaDataEnabled',
            'FBSDKAutoLogProductImprovementEnabled'):
    if plist.get(key) is not False:
        errors.append(f'{key} must be false')
if not plist.get('NSUserTrackingUsageDescription'):
    errors.append('NSUserTrackingUsageDescription missing')
if plist.get('ITSAppUsesNonExemptEncryption') is not False:
    errors.append('ITSAppUsesNonExemptEncryption must be false')
skan = {item.get('SKAdNetworkIdentifier') for item in plist.get('SKAdNetworkItems', [])
        if isinstance(item, dict)}
for required in ('cstr6suwn9.skadnetwork', 'v9wttpbfk9.skadnetwork',
                 'n38lu8286q.skadnetwork'):
    if required not in skan:
        errors.append(f'SKAdNetworkItems missing {required}')
schemes = [scheme for item in plist.get('CFBundleURLTypes', [])
           for scheme in item.get('CFBundleURLSchemes', [])]
if 'fb1891359038946523' not in schemes:
    errors.append('Facebook URL scheme missing')
if os.environ.get('SCHOOLPDF_RELEASE_BUILD') == '1' and not plist.get('FacebookClientToken'):
    errors.append('FacebookClientToken missing in release build')

pod = podfile.read_text()
if 'facebook-ios-sdk/v19.1.0/FBSDKCoreKit.podspec' not in pod:
    errors.append('FBSDKCoreKit 19.1.0 podspec missing')
swift = delegate.read_text()
for needle in ('import FBSDKCoreKit', 'com.fiftysols.schoolpdf/meta_attribution',
               'ApplicationDelegate.shared.initializeSDK()',
               'AppEvents.shared.activateApp()', 'AppEvents.shared.logEvent(', 'ATTrackingManager.requestTrackingAuthorization',
               'Settings.shared.isAdvertiserTrackingEnabled = authorized'):
    if needle not in swift:
        errors.append(f'AppDelegate missing {needle}')

if errors:
    print('iOS plist verification FAILED:', file=sys.stderr)
    for error in errors:
        print(f'- {error}', file=sys.stderr)
    raise SystemExit(1)
print('iOS plist verification PASS')
