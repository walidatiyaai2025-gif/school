"""Fail the release if Android merges an automatic Meta initializer or unsafe flags."""
import sys
import xml.etree.ElementTree as ET

ns = '{http://schemas.android.com/apk/res/android}'
root = ET.parse(sys.argv[1]).getroot()
app = root.find('application')
assert app is not None
metadata = {e.get(ns+'name'): e.get(ns+'value') for e in app.findall('meta-data')}
for flag in ('AutoInitEnabled', 'AutoLogAppEventsEnabled',
             'AdvertiserIDCollectionEnabled', 'AutoLogMetaDataEnabled',
             'AutoLogProductImprovementEnabled'):
    assert metadata.get('com.facebook.sdk.'+flag) == 'false', flag
assert not any(p.get(ns+'name') == 'com.facebook.internal.FacebookInitProvider'
               for p in app.findall('provider')), 'Meta startup provider merged'
assert metadata.get('com.facebook.sdk.ApplicationId'), 'Meta App ID missing'
assert metadata.get('com.facebook.sdk.ClientToken'), 'Meta client token metadata missing'
assert any(a.get(ns+'name', '').endswith('MainActivity') and
           a.get(ns+'screenOrientation') == 'portrait'
           for a in app.findall('activity')), 'Portrait lock missing'
assert any(p.get(ns+'name') == 'com.google.android.gms.permission.AD_ID'
           for p in root.findall('uses-permission')), 'AD_ID permission missing'
print('Meta native defaults and portrait manifest verified.')
