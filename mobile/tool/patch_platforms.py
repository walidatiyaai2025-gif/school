#!/usr/bin/env python3
"""Idempotent platform config on host platforms created by Flutter SDK."""
from pathlib import Path
import re
import plistlib
import os
import shutil

root=Path(__file__).resolve().parent.parent
REAL_ADMOB_ANDROID_APP_ID='ca-app-pub-3218037275900725~8048418854'
REAL_ADMOB_IOS_APP_ID='ca-app-pub-3218037275900725~3605936884'
GOOGLE_TEST_PUBLISHER='ca-app-pub-3940256099942544'
def admob_app_id(env_name, real_id):
    value=os.environ.get(env_name,'').strip() or real_id
    if os.environ.get('SCHOOLPDF_RELEASE_BUILD')=='1' and value != real_id:
        raise SystemExit(f'{env_name} must be the real School PDF AdMob App ID in release builds')
    if value.startswith(GOOGLE_TEST_PUBLISHER) and os.environ.get('SCHOOLPDF_RELEASE_BUILD')=='1':
        raise SystemExit(f'{env_name} must not use a Google test App ID in release builds')
    return value
native_configs=root/'config/firebase'
android_config=native_configs/'google-services.json'
ios_config=native_configs/'GoogleService-Info.plist'
if not android_config.is_file() or not ios_config.is_file():
    raise SystemExit('Required Firebase config files missing from mobile/config/firebase/')
# Both are public client configurations, never FCM service-account private keys.
android_target=root/'android/app/google-services.json'
ios_target=root/'ios/Runner/GoogleService-Info.plist'
if (root/'android/app').exists():
    shutil.copy2(android_config,android_target)
if (root/'ios/Runner').exists():
    shutil.copy2(ios_config,ios_target)
manifest=root/'android/app/src/main/AndroidManifest.xml'
if manifest.exists():
    x=manifest.read_text()
    x=x.replace('android:label="school_pdf"','android:label="School PDF"')
    # Lock native launch orientation before Flutter initializes.
    if 'android:screenOrientation="portrait"' not in x:
        x,n=re.subn(r'(<activity\b[^>]*android:name="\.MainActivity")',r'\1 android:screenOrientation="portrait"',x,count=1)
        if not n:
            raise SystemExit('MainActivity portrait lock missing')
    if 'android.window.PROPERTY_COMPAT_ALLOW_RESTRICTED_RESIZABILITY' not in x:
        x=x.replace('</application>', '    <property android:name="android.window.PROPERTY_COMPAT_ALLOW_RESTRICTED_RESIZABILITY" android:value="true" />\n    </application>',1)
    if 'xmlns:tools=' not in x:
        x=x.replace('xmlns:android=', 'xmlns:tools="http://schemas.android.com/tools" xmlns:android=',1)
    # AdMob uses the standard Advertising ID permission for eligible 16+ users.
    if 'com.google.android.gms.permission.AD_ID' not in x:
        x=x.replace('<application',
            '<uses-permission android:name="com.google.android.gms.permission.AD_ID" />\n    <application',1)
    # Android image_picker uses the Android Photo Picker / system selector.
    # Do not request broad Photos/Videos permissions: Play requires a separate
    # high-trust declaration for broad media access that School PDF does not need.
    for permission in [
        'android.permission.READ_MEDIA_IMAGES',
        'android.permission.READ_MEDIA_VIDEO',
        'android.permission.READ_MEDIA_VISUAL_USER_SELECTED',
        'android.permission.READ_EXTERNAL_STORAGE',
    ]:
        marker = f'<uses-permission android:name="{permission}" tools:node="remove" />'
        if marker not in x:
            x = x.replace('<application', marker + '\n    <application', 1)
    before='<application'
    for permission in ['android.permission.INTERNET',
                       'android.permission.POST_NOTIFICATIONS',
                       'android.permission.RECEIVE_BOOT_COMPLETED']:
        tag=f'<uses-permission android:name="{permission}" />'
        if tag not in x: x=x.replace(before,f'{tag}\n    {before}',1)
    # Real public Android App ID can be set in CI. Ads remain OFF unless
    # the age/CMP gates in Dart are explicitly approved in a later release.
    android_app_id=admob_app_id('ADMOB_ANDROID_APP_ID',REAL_ADMOB_ANDROID_APP_ID)
    app_meta=f'''<meta-data android:name="com.google.android.gms.ads.APPLICATION_ID"
            android:value="{android_app_id}" />'''
    firebase_meta='''<meta-data android:name="com.google.firebase.messaging.default_notification_channel_id"
            android:value="schoolpdf_updates" />
        <meta-data android:name="firebase_messaging_auto_init_enabled"
            android:value="false" />'''
    if 'com.google.firebase.messaging.default_notification_channel_id' not in x:
        x=x.replace('</application>',f'    {firebase_meta}\n    </application>',1)
    if 'com.google.android.gms.ads.APPLICATION_ID' not in x:
        x=x.replace('</application>',f'    {app_meta}\n    </application>',1)
    # No SDK ContentProvider initialization: even AutoInitEnabled=false alone
    # does not prevent the provider from executing SDK startup code.
    if 'com.facebook.internal.FacebookInitProvider' not in x:
        x=x.replace('</application>', '    <provider android:name="com.facebook.internal.FacebookInitProvider" android:authorities="com.fiftysols.schoolpdf.FacebookInitProvider" tools:node="remove" />\n    </application>',1)
    for flag in ('AutoInitEnabled','AutoLogAppEventsEnabled','AdvertiserIDCollectionEnabled','AutoLogMetaDataEnabled','AutoLogProductImprovementEnabled'):
        name='com.facebook.sdk.'+flag
        if name not in x:
            x=x.replace('</application>', f'    <meta-data android:name="{name}" android:value="false" />\n    </application>',1)
    # Only the public app ID and public client token are embedded; never App Secret.
    from xml.sax.saxutils import escape as meta_escape
    token=os.environ.get('SCHOOLPDF_META_CLIENT_TOKEN','').strip()
    resources=root/'android/app/src/main/res/values/schoolpdf_meta.xml'
    resources.parent.mkdir(parents=True,exist_ok=True)
    resources.write_text('<?xml version="1.0" encoding="utf-8"?>\n<resources>\n'
        '  <string name="schoolpdf_meta_app_id" translatable="false">1891359038946523</string>\n'
        f'  <string name="schoolpdf_meta_client_token" translatable="false">{meta_escape(token)}</string>\n</resources>\n')
    if 'firebase_analytics_collection_enabled' not in x:
        x=x.replace('</application>', '    <meta-data android:name="firebase_analytics_collection_enabled" android:value="false" />\n    </application>',1)
    if 'com.facebook.sdk.ApplicationId' not in x:
        x=x.replace('</application>', '    <meta-data android:name="com.facebook.sdk.ApplicationId" android:value="@string/schoolpdf_meta_app_id" />\n    <meta-data android:name="com.facebook.sdk.ClientToken" android:value="@string/schoolpdf_meta_client_token" />\n    </application>',1)
    rcv='''<receiver android:name="com.dexterous.flutterlocalnotifications.ScheduledNotificationReceiver"
            android:exported="false" />
        <receiver android:name="com.dexterous.flutterlocalnotifications.ScheduledNotificationBootReceiver"
            android:exported="false">
            <intent-filter>
                <action android:name="android.intent.action.BOOT_COMPLETED" />
                <action android:name="android.intent.action.MY_PACKAGE_REPLACED" />
            </intent-filter>
        </receiver>'''
    if 'ScheduledNotificationReceiver' not in x:
        x=x.replace('</application>',f'    {rcv}\n    </application>',1)
    # Explicit, opt-in student app launch. Website choice never redirects.
    if 'schoolpdf.student.access' not in x:
        entry='''<intent-filter android:label="School PDF Homework">
                <action android:name="android.intent.action.VIEW" />
                <category android:name="android.intent.category.DEFAULT" />
                <category android:name="android.intent.category.BROWSABLE" />
                <data android:scheme="schoolpdf" android:host="homework" />
            </intent-filter>
            <!-- schoolpdf.student.access -->'''
        x=x.replace('</activity>',entry+'\n        </activity>',1)
    # Meta Audience Network (via AdMob mediation) caches media through a
    # loopback proxy; Android 9+ blocks cleartext by default. Allow cleartext
    # for 127.0.0.1 ONLY, per Meta's network-security-config guidance.
    nsc=root/'android/app/src/main/res/xml/network_security_config.xml'
    nsc.parent.mkdir(parents=True,exist_ok=True)
    nsc.write_text('<?xml version="1.0" encoding="utf-8"?>\n'
        '<network-security-config>\n'
        '    <domain-config cleartextTrafficPermitted="true">\n'
        '        <domain includeSubdomains="true">127.0.0.1</domain>\n'
        '    </domain-config>\n'
        '</network-security-config>\n')
    if 'android:networkSecurityConfig' not in x:
        x,n=re.subn(r'(<application\b)',r'\1 android:networkSecurityConfig="@xml/network_security_config"',x,count=1)
        if not n:
            raise SystemExit('Could not set networkSecurityConfig on <application>')
    manifest.write_text(x)

# Add the Google Services Gradle plugin to both Kotlin DSL blocks.
settings_gradle=root/'android/settings.gradle.kts'
if settings_gradle.exists():
    x=settings_gradle.read_text()
    if 'com.google.gms.google-services' not in x:
        x=re.sub(r'(plugins\s*\{)',
            r'\1\n    id("com.google.gms.google-services") version "4.6.0" apply false',x,count=1)
    settings_gradle.write_text(x)

build=root/'android/app/build.gradle.kts'
if build.exists():
    s=build.read_text()
    # Flutter generates the native Android tree in GitHub Actions. Install the
    # checked-in R8 keep rules into that ephemeral tree on every build.
    proguard_source=root/'tool/android_release_proguard_rules.pro'
    if not proguard_source.is_file():
        raise SystemExit('Missing required Room/WorkManager R8 constructor keep rules')
    shutil.copy2(proguard_source,root/'android/app/proguard-rules.pro')
    if 'proguardFiles("proguard-rules.pro")' not in s:
        release_block=re.search(r'(?m)^([ \t]*)release[ \t]*\{',s)
        if release_block is None:
            raise SystemExit('Release block missing: cannot install R8 rules')
        indentation=release_block.group(1)
        insertion='\n'+indentation+'    proguardFiles("proguard-rules.pro")'
        s=s[:release_block.end()]+insertion+s[release_block.end():]
    if 'id("com.google.gms.google-services")' not in s:
        s=re.sub(r'(plugins\s*\{)',
                 r'\1\n    id("com.google.gms.google-services")',s,count=1)
    if 'isCoreLibraryDesugaringEnabled' not in s:
        s=re.sub(r'(compileOptions\s*\{)',
                 r'\1\n        isCoreLibraryDesugaringEnabled = true',s,count=1)
    # Notification plugin 22.x targets compileSdk 36 and Java 17.
    s=re.sub(r'(targetSdk\s*=\s*)flutter.targetSdkVersion',r'\g<1>36',s)
    s=re.sub(r'(compileSdk\s*=\s*)flutter.compileSdkVersion',
             r'\g<1>36',s)
    for old in ('JavaVersion.VERSION_1_8','JavaVersion.VERSION_11'):
        s=s.replace(old,'JavaVersion.VERSION_17')
    s=s.replace('jvmTarget = "1.8"','jvmTarget = "17"')
    s=s.replace('jvmTarget = "11"','jvmTarget = "17"')
    if 'coreLibraryDesugaring(' not in s:
        s+='\n\ndependencies {\n    coreLibraryDesugaring("com.android.tools:desugar_jdk_libs:2.1.4")\n}\n'
    s=re.sub(r'(minSdk\s*=\s*)flutter.minSdkVersion',r'\g<1>24',s)
    s=re.sub(r'(applicationId\s*=\s*)\"[^\"]+\"',r'\g<1>"com.fiftysols.schoolpdf"',s)
    s=re.sub(r'(namespace\s*=\s*)\"[^\"]+\"',r'\g<1>"com.fiftysols.schoolpdf"',s)
    # Never permit Flutter's generated debug keystore as a Play release signer.
    # AAB CI sets these environment variables from protected repository secrets.
    # Missing keys yield an UNSIGNED candidate explicitly NOT FOR PLAY.
    if 'create("schoolPdfUpload")' not in s:
        match=re.search(r'(?m)^([ \t]*)buildTypes[ \t]*\{',s)
        if not match:
            raise SystemExit('Android release signing block not found')
        indent=match.group(1)
        block='''signingConfigs {
            create("schoolPdfUpload") {
                val keyPath = System.getenv("SCHOOLPDF_UPLOAD_KEYSTORE_FILE")
                if (!keyPath.isNullOrBlank()) {
                    storeFile = file(keyPath)
                    storePassword = System.getenv("SCHOOLPDF_UPLOAD_STORE_PASSWORD")
                    keyAlias = System.getenv("SCHOOLPDF_UPLOAD_KEY_ALIAS")
                    keyPassword = System.getenv("SCHOOLPDF_UPLOAD_KEY_PASSWORD")
                }
            }
        }
        '''
        # insert a clean block boundary, avoiding an invalid concatenated
        # Gradle signingConfigs/buildTypes line.
        s=s[:match.start()]+indent+block.rstrip()+'\n'+s[match.start():]
    s=s.replace('signingConfig = signingConfigs.getByName("debug")',
        'signingConfig = if (System.getenv("SCHOOLPDF_UPLOAD_KEYSTORE_FILE").isNullOrBlank()) null else signingConfigs.getByName("schoolPdfUpload")')
    # Fail closed if a Flutter template changed: no accidental debug-signed AAB.
    if 'getByName("schoolPdfUpload")' not in s:
        raise SystemExit('Release must not use the generated debug signing key')
    if 'libmlkit_google_ocr_pipeline.so' not in s:
        s+='\n\nandroid { packaging { jniLibs { excludes += "lib/armeabi-v7a/libmlkit_google_ocr_pipeline.so" } } }\n'
    if 'com.facebook.android:facebook-core:' not in s:
        s+='\n\ndependencies { implementation("com.facebook.android:facebook-core:19.1.0") }\n'
    build.write_text(s)

pbx=root/'ios/Runner.xcodeproj/project.pbxproj'
if pbx.exists():
    x=pbx.read_text()
    x=re.sub(r'PRODUCT_BUNDLE_IDENTIFIER = [^;]+;', 'PRODUCT_BUNDLE_IDENTIFIER = com.fiftysols.schoolpdf;', x)
    pbx.write_text(x)

# Flutter create uses the Dart project name school_pdf in the default Kotlin
# package. After overriding applicationId/namespace, move MainActivity too.
for language in ('kotlin','java'):
    for activity in (root/'android/app/src/main'/language).glob('**/MainActivity.*'):
        if activity.parts[-2] == 'schoolpdf': continue
        content=activity.read_text()
        content=re.sub(r'(?m)^package\s+[a-zA-Z0-9_.]+',
                       'package com.fiftysols.schoolpdf',content,count=1)
        target=root/'android/app/src/main'/language/'com/fiftysols/schoolpdf'/activity.name
        target.parent.mkdir(parents=True,exist_ok=True)
        target.write_text(content)
        if target!=activity: activity.unlink()

info=root/'ios/Runner/Info.plist'
if info.exists():
    with info.open('rb') as f: plist=plistlib.load(f)
    background=list(plist.get('UIBackgroundModes',[]))
    if 'remote-notification' not in background:
        background.append('remote-notification')
    plist['UIBackgroundModes']=background
    # Defer Firebase Messaging token creation until the user enables notifications.
    plist['FirebaseMessagingAutoInitEnabled']=False
    plist['UISupportedInterfaceOrientations']=['UIInterfaceOrientationPortrait']
    plist['UISupportedInterfaceOrientations~ipad']=['UIInterfaceOrientationPortrait']
    plist['UIRequiresFullScreen']=True
    plist.update({
        'NSCameraUsageDescription':'Capture homework pages and convert them to PDF.',
        'NSPhotoLibraryUsageDescription':'Select homework photos for PDF conversion.',
        'NSPhotoLibraryAddUsageDescription':'Save exported homework PDFs.',
        'GADApplicationIdentifier':admob_app_id('ADMOB_IOS_APP_ID',REAL_ADMOB_IOS_APP_ID),
        'FacebookAppID':'1891359038946523',
        'FacebookClientToken':os.environ.get('SCHOOLPDF_META_CLIENT_TOKEN','').strip(),
        'FacebookDisplayName':'School PDF',
        'FIREBASE_ANALYTICS_COLLECTION_ENABLED':False,
        'FacebookAutoInitEnabled':False,
        'FacebookAutoLogAppEventsEnabled':False,
        'FacebookAdvertiserIDCollectionEnabled':False,
        'FacebookAdvertiserTrackingEnabled':False,
        'FBSDKAutoLogMetaDataEnabled':False,
        'FBSDKAutoLogProductImprovementEnabled':False,
        'NSUserTrackingUsageDescription':'Allow tracking so we can measure whether our ads reach mothers and parents and improve School PDF. You can decline and still use all features.',
        'ITSAppUsesNonExemptEncryption':False,
    })
    if os.environ.get('SCHOOLPDF_RELEASE_BUILD')=='1' and not plist['FacebookClientToken']:
        raise SystemExit('SCHOOLPDF_META_CLIENT_TOKEN is required for iOS release builds')
    # Google AdMob + participating buyers (includes both Meta identifiers).
    skad_ids=['cstr6suwn9','4fzdc2evr5','2fnua5tdw4','ydx93a7ass','p78axxw29g','v72qych5uu','ludvb6z3bs','cp8zw746q7','3sh42y64q3','c6k4g5qg8m','s39g8k73mm','wg4vff78zm','3qy4746246','f38h382jlk','hs6bdukanm','mlmmfzh3r3','v4nxqhlyqp','wzmmz9fp6w','su67r6k2v3','yclnxrl5pm','t38b2kh725','7ug5zh24hu','gta9lk7p23','vutu7akeur','y5ghdn5j9k','v9wttpbfk9','n38lu8286q','47vhws6wlr','kbd757ywx3','9t245vhmpl','a2p9lx4jpn','22mmun2rn5','44jx6755aq','k674qkevps','4468km3ulz','2u9pt9hc89','8s468mfl3y','klf5c3l5u5','ppxm28t8ap','kbmxgpxpgc','uw77j35x4d','578prtvx9j','4dzt52r2t5','tl55sbb4fm','c3frkrj4fj','e5fvkxwrpn','8c4e2ghe7u','3rd42ekr43','97r2b46745','3qcr597p9d']
    existing={item.get('SKAdNetworkIdentifier') for item in plist.get('SKAdNetworkItems',[]) if isinstance(item,dict)}
    plist['SKAdNetworkItems']=list(plist.get('SKAdNetworkItems',[]))+[
        {'SKAdNetworkIdentifier':ident+'.skadnetwork'}
        for ident in skad_ids if ident+'.skadnetwork' not in existing]
    # Push capability and APNs key still need signing configuration in Xcode/Firebase.
    with info.open('wb') as f: plistlib.dump(plist,f,sort_keys=False)

# A copied plist is not included in the iOS application unless it is added
# to the Xcode Runner target's Resources build phase.
pbx=root/'ios/Runner.xcodeproj/project.pbxproj'
if pbx.exists():
    x=pbx.read_text()
    if 'GoogleService-Info.plist' not in x:
        file_id='F3D7C3A7A1D24B8F9D6B1234'
        build_id='F3D7C3A7A1D24B8F9D6B1235'
        x=x.replace('/* Begin PBXBuildFile section */',
            '/* Begin PBXBuildFile section */\n'+
            f'\t\t{build_id} /* GoogleService-Info.plist in Resources */ = '
            f'{{isa = PBXBuildFile; fileRef = {file_id} /* GoogleService-Info.plist */; }};')
        x=x.replace('/* Begin PBXFileReference section */',
            '/* Begin PBXFileReference section */\n'+
            f'\t\t{file_id} /* GoogleService-Info.plist */ = '
            '{isa = PBXFileReference; lastKnownFileType = text.plist.xml; '
            'path = "GoogleService-Info.plist"; sourceTree = "<group>"; };')
        x,count=re.subn(r'(/\* Runner \*/ = \{\s*isa = PBXGroup;\s*children = \()',
            r'\1\n\t\t\t\t'+file_id+' /* GoogleService-Info.plist */,',x,count=1)
        if count != 1: raise SystemExit('Could not find Runner PBXGroup')
        phase=r'(/\* Begin PBXResourcesBuildPhase section \*/.*?files = \()'
        x,count=re.subn(phase,r'\1\n\t\t\t\t'+build_id+
            ' /* GoogleService-Info.plist in Resources */,',x,count=1,flags=re.S)
        if count != 1: raise SystemExit('Could not find PBXResourcesBuildPhase')
        pbx.write_text(x)

pbx=root/'ios/Runner.xcodeproj/project.pbxproj'
if pbx.exists():
    x=pbx.read_text(); x=re.sub(r'IPHONEOS_DEPLOYMENT_TARGET = [\d.]+;', 'IPHONEOS_DEPLOYMENT_TARGET = 15.5;', x); pbx.write_text(x)
podfile=root/'ios/Podfile'
if podfile.exists():
    s=podfile.read_text()
    s=re.sub(r"(?m)^\s*#?\s*platform\s+:ios,\s*'[\d.]+'", "platform :ios, '15.5'", s, count=1)
    if not re.search(r"(?m)^platform\s+:ios,", s):
        s="platform :ios, '15.5'\n"+s
    if 'FBSDKCoreKit' not in s:
        if "target 'Runner' do" not in s:
            raise SystemExit("Podfile Runner target missing: cannot add FBSDKCoreKit")
        pods="".join(
            "  pod '%s', :podspec => 'https://raw.githubusercontent.com/meta/facebook-ios-sdk/v19.1.0/%s.podspec'\n" % (n,n)
            for n in ('FBSDKCoreKit','FBSDKCoreKit_Basics','FBAEMKit'))
        s=s.replace("target 'Runner' do","target 'Runner' do\n"+pods.rstrip("\n"),1)
    podfile.write_text(s)

print('Native Firebase config, Gradle plugin, Xcode resource and notification channels patched.')


# Register document open-with types on generated Android/iOS projects.
manifest=root/'android/app/src/main/AndroidManifest.xml'
if manifest.exists():
    x=manifest.read_text()
    if 'schoolpdf.open.document' not in x:
        intent='''<intent-filter android:label="School PDF">
                <action android:name="android.intent.action.VIEW" />
                <category android:name="android.intent.category.DEFAULT" />
                <category android:name="android.intent.category.BROWSABLE" />
                <data android:scheme="content" />
                <data android:scheme="file" />
                <data android:mimeType="application/pdf" />
                <data android:mimeType="application/msword" />
                <data android:mimeType="application/vnd.openxmlformats-officedocument.wordprocessingml.document" />
                <data android:mimeType="application/vnd.ms-excel" />
                <data android:mimeType="application/vnd.openxmlformats-officedocument.spreadsheetml.sheet" />
                <data android:mimeType="application/vnd.ms-powerpoint" />
                <data android:mimeType="application/vnd.openxmlformats-officedocument.presentationml.presentation" />
                <data android:mimeType="image/jpeg" />
                <data android:mimeType="image/png" />
                <data android:mimeType="image/webp" />
            </intent-filter>
            <!-- schoolpdf.open.document -->'''
        x=x.replace('</activity>',intent+'\n        </activity>',1)
    manifest.write_text(x)

activity=root/'android/app/src/main/kotlin/com/fiftysols/schoolpdf/MainActivity.kt'
if activity.exists():
    activity.write_text('''package com.fiftysols.schoolpdf

import android.content.Intent
import android.content.ContentValues
import android.net.Uri
import android.os.Build
import android.provider.MediaStore
import android.provider.OpenableColumns
import android.provider.DocumentsContract
import java.io.IOException
import io.flutter.embedding.android.FlutterActivity
import io.flutter.embedding.engine.FlutterEngine
import io.flutter.plugin.common.MethodChannel
import java.io.File
import com.facebook.FacebookSdk
import com.facebook.appevents.AppEventsLogger

class MainActivity : FlutterActivity() {
    private val channelName = "com.fiftysols.schoolpdf/open_document"
    private var channel: MethodChannel? = null
    private var pending: String? = null
    private var studentAccessChannel: MethodChannel? = null
    private var pendingStudentAccess: String? = null
    private var factChannel: MethodChannel? = null
    private var pendingFact: String? = null
    private var factHandlerReady = false
    private var pendingPdfBrowserRequest: MethodChannel.Result? = null
    private var pendingBrowserMode: String? = null
    private val browserChannelName = "com.fiftysols.schoolpdf/pdf_browser"
    private val chooseFolderRequest = 23014
    private val choosePdfRequest = 23015
    private val maxPdfBytes = 250L * 1024L * 1024L
    private class PdfTooLargeException : IOException("PDF exceeds 250 MiB")

    override fun onActivityResult(requestCode: Int, resultCode: Int, data: Intent?) {
        super.onActivityResult(requestCode, resultCode, data)
        if (requestCode != chooseFolderRequest && requestCode != choosePdfRequest) return
        val reply = pendingPdfBrowserRequest ?: return
        pendingPdfBrowserRequest = null
        val mode = pendingBrowserMode
        pendingBrowserMode = null
        if (resultCode != android.app.Activity.RESULT_OK || data?.data == null) {
            reply.success(null)
            return
        }
        val uri = data.data!!
        if (mode == "folder") {
            try {
                contentResolver.takePersistableUriPermission(
                    uri, Intent.FLAG_GRANT_READ_URI_PERMISSION)
                reply.success(uri.toString())
            } catch (_: Exception) {
                reply.error("ACCESS_DENIED", "Cannot keep access to this folder", null)
            }
        } else {
            Thread {
                try {
                    reply.success(copyPdfToPrivateCache(uri))
                } catch (_: PdfTooLargeException) {
                    reply.error("PDF_TOO_LARGE", "PDF exceeds 250 MiB", null)
                } catch (_: Exception) {
                    reply.error("PDF_OPEN_FAILED", "Cannot open the chosen PDF", null)
                }
            }.start()
        }
    }

    override fun configureFlutterEngine(flutterEngine: FlutterEngine) {
        super.configureFlutterEngine(flutterEngine)
        MethodChannel(flutterEngine.dartExecutor.binaryMessenger,
            "com.fiftysols.schoolpdf/meta_attribution").setMethodCallHandler { call, result ->
            if (call.method == "logEvent") {
                try {
                    val name = call.argument<String>("name")
                    if (name.isNullOrBlank() || !FacebookSdk.isInitialized()) {
                        result.success(false)
                    } else {
                        val bundle = android.os.Bundle()
                        val params = call.argument<Map<String, Any>>("parameters")
                        params?.forEach { (k, v) ->
                            when (v) {
                                is String -> bundle.putString(k, v)
                                is Int -> bundle.putInt(k, v)
                                is Long -> bundle.putLong(k, v)
                                is Double -> bundle.putDouble(k, v)
                                is Boolean -> bundle.putBoolean(k, v)
                            }
                        }
                        AppEventsLogger.newLogger(applicationContext)
                            .logEvent(name, bundle)
                        result.success(true)
                    }
                } catch (_: Exception) {
                    result.success(false)
                }
            } else if (call.method != "activate") {
                result.notImplemented()
            } else if (call.argument<Boolean>("adultConsent") != true ||
                getString(R.string.schoolpdf_meta_client_token).isBlank()) {
                result.success(false)
            } else {
                try {
                    // SDK entry point is reached only after separate adult opt-in.
                    // Do not turn on automatic logging or advertising ID collection.
                    if (!FacebookSdk.isInitialized()) {
                        FacebookSdk.sdkInitialize(applicationContext)
                    }
                    FacebookSdk.setAutoLogAppEventsEnabled(false)
                    FacebookSdk.setAdvertiserIDCollectionEnabled(false)
                    FacebookSdk.setLimitEventAndDataUsage(applicationContext, true)
                    FacebookSdk.fullyInitialize()
                    // The supported SDK activation path includes deduplicated install
                    // reporting. Do not manufacture a custom MOBILE_APP_INSTALL event.
                    AppEventsLogger.activateApp(application)
                    result.success(true)
                } catch (_: Exception) {
                    result.success(false)
                }
            }
        }
        channel = MethodChannel(flutterEngine.dartExecutor.binaryMessenger, channelName)
        channel?.setMethodCallHandler { call, result ->
            if (call.method == "initialDocument") {
                result.success(pending)
                pending = null
            } else result.notImplemented()
        }
        // One-use student link is passed only to the local Flutter process.
        studentAccessChannel = MethodChannel(flutterEngine.dartExecutor.binaryMessenger,
            "com.fiftysols.schoolpdf/student_access")
        studentAccessChannel?.setMethodCallHandler { call, result ->
            if (call.method == "initialStudentAccess") {
                result.success(pendingStudentAccess)
                pendingStudentAccess = null
            } else result.notImplemented()
        }
        factChannel = MethodChannel(flutterEngine.dartExecutor.binaryMessenger,
            "com.fiftysols.schoolpdf/fact_widget")
        factChannel?.setMethodCallHandler { call, result ->
            val prefs = getSharedPreferences("schoolpdf_fact_widget", MODE_PRIVATE)
            when (call.method) {
                "updateFacts", "clearFacts" -> {
                    try {
                        if (call.method == "clearFacts") {
                            prefs.edit().remove("payload").remove("rotation").apply()
                        } else {
                            val json = call.argument<String>("json") ?: "[]"
                            val locale = call.argument<String>("locale") ?: "en"
                            require(json.length <= 131072 && org.json.JSONArray(json).length() <= 31)
                            prefs.edit().putString("payload", json).putString("locale", locale).apply()
                        }
                        FactWidgetProvider.updateAll(applicationContext)
                        result.success(true)
                    } catch (_: Exception) {
                        result.error("WIDGET_UPDATE", "Cannot update daily fact", null)
                    }
                }
                "pinFact" -> {
                    val requested = try {
                        if (android.os.Build.VERSION.SDK_INT >= 26) {
                            val manager = android.appwidget.AppWidgetManager.getInstance(applicationContext)
                            manager.isRequestPinAppWidgetSupported && manager.requestPinAppWidget(
                                android.content.ComponentName(applicationContext, FactWidgetProvider::class.java),
                                null, null)
                        } else false
                    } catch (_: RuntimeException) { false }
                    result.success(requested)
                }
                "initialFact" -> {
                    factHandlerReady = true
                    result.success(pendingFact)
                    pendingFact = null
                }
                else -> result.notImplemented()
            }
        }
        // The system picker grants exactly the user-selected PDF/folder.
        // No MANAGE_EXTERNAL_STORAGE or broad media permissions are requested.
        MethodChannel(flutterEngine.dartExecutor.binaryMessenger,
            browserChannelName).setMethodCallHandler { call, result ->
            when (call.method) {
                "chooseFolder", "pickPdf" -> {
                    if (pendingPdfBrowserRequest != null) {
                        result.error("BUSY", "A system picker is already open", null)
                    } else {
                        val folder = call.method == "chooseFolder"
                        val selector = Intent(if (folder) Intent.ACTION_OPEN_DOCUMENT_TREE
                            else Intent.ACTION_OPEN_DOCUMENT).apply {
                            addFlags(Intent.FLAG_GRANT_READ_URI_PERMISSION)
                            addFlags(Intent.FLAG_GRANT_PERSISTABLE_URI_PERMISSION)
                            if (!folder) {
                                addCategory(Intent.CATEGORY_OPENABLE)
                                type = "application/pdf"
                            }
                        }
                        pendingPdfBrowserRequest = result
                        pendingBrowserMode = if (folder) "folder" else "pdf"
                        try {
                            startActivityForResult(selector,
                                if (folder) chooseFolderRequest else choosePdfRequest)
                        } catch (_: Exception) {
                            pendingPdfBrowserRequest = null
                            pendingBrowserMode = null
                            result.error("PICKER_UNAVAILABLE", "System document picker unavailable", null)
                        }
                    }
                }
                "listRoots" -> Thread {
                    try {
                        val roots = contentResolver.persistedUriPermissions
                            .filter { it.isReadPermission }
                            .mapNotNull { grant ->
                                try {
                                    val tree = grant.uri
                                    val doc = DocumentsContract.buildDocumentUriUsingTree(
                                        tree, DocumentsContract.getTreeDocumentId(tree))
                                    val info = documentInfo(doc)
                                    mapOf("rootUri" to tree.toString(),
                                        "id" to DocumentsContract.getTreeDocumentId(tree),
                                        "name" to (info["name"] ?: "Folder"),
                                        "modified" to (info["modified"] ?: 0L),
                                        "directory" to true)
                                } catch (_: Exception) { null }
                            }.sortedByDescending { (it["modified"] as? Long) ?: 0L }
                        result.success(roots)
                    } catch (_: Exception) {
                        result.error("FOLDERS_UNAVAILABLE", "Cannot list selected folders", null)
                    }
                }.start()
                "listChildren" -> Thread {
                    try {
                        val root = call.argument<String>("rootUri")
                            ?: throw SecurityException("Missing root")
                        val id = call.argument<String>("id")
                            ?: throw SecurityException("Missing folder")
                        val tree = requireApprovedRoot(root)
                        val uri = DocumentsContract.buildChildDocumentsUriUsingTree(tree, id)
                        val entries = mutableListOf<Map<String, Any>>()
                        contentResolver.query(uri, arrayOf(
                            DocumentsContract.Document.COLUMN_DOCUMENT_ID,
                            DocumentsContract.Document.COLUMN_DISPLAY_NAME,
                            DocumentsContract.Document.COLUMN_MIME_TYPE,
                            DocumentsContract.Document.COLUMN_LAST_MODIFIED
                        ), null, null, null)?.use { cursor ->
                            while (cursor.moveToNext() && entries.size < 2000) {
                                val name = cursor.getString(1) ?: continue
                                val mime = cursor.getString(2) ?: ""
                                val dir = mime == DocumentsContract.Document.MIME_TYPE_DIR
                                if (!dir && mime != "application/pdf" &&
                                    !name.lowercase().endsWith(".pdf")) continue
                                entries.add(mapOf("rootUri" to root,
                                    "id" to cursor.getString(0),
                                    "name" to name,
                                    "modified" to if (cursor.isNull(3)) 0L else cursor.getLong(3),
                                    "directory" to dir))
                            }
                        } ?: throw IOException("Folder is not accessible")
                        result.success(entries.sortedWith(
                            compareByDescending<Map<String, Any>> {
                                (it["modified"] as? Long) ?: 0L }
                                .thenBy { it["name"] as String }))
                    } catch (_: Exception) {
                        result.error("FOLDER_READ_FAILED",
                            "Folder is unavailable or access was revoked", null)
                    }
                }.start()
                "openPdf" -> Thread {
                    try {
                        val root = call.argument<String>("rootUri")
                            ?: throw SecurityException("Missing root")
                        val id = call.argument<String>("id")
                            ?: throw SecurityException("Missing file")
                        val tree = requireApprovedRoot(root)
                        val uri = DocumentsContract.buildDocumentUriUsingTree(tree, id)
                        val info = documentInfo(uri)
                        if (info["directory"] == true ||
                            (info["pdf"] != true && !(info["name"] as String).lowercase().endsWith(".pdf"))) {
                            throw SecurityException("Not a PDF")
                        }
                        result.success(copyPdfToPrivateCache(uri))
                    } catch (_: PdfTooLargeException) {
                        result.error("PDF_TOO_LARGE", "PDF exceeds 250 MiB", null)
                    } catch (_: Exception) {
                        result.error("PDF_OPEN_FAILED", "Unable to open selected PDF", null)
                    }
                }.start()
                else -> result.notImplemented()
            }
        }
        // Public PDF copies are created only from the app's managed PDF files.
        // Android 10+ MediaStore works without broad storage permissions.
        MethodChannel(flutterEngine.dartExecutor.binaryMessenger,
            "com.fiftysols.schoolpdf/public_pdf").setMethodCallHandler { call, result ->
            if (call.method != "saveToDownloads") {
                result.notImplemented()
            } else {
                val path = call.argument<String>("path")
                if (path.isNullOrBlank()) {
                    result.error("INVALID_PDF", "Missing PDF file path", null)
                } else {
                    Thread {
                        try {
                            result.success(copyPdfToDownloads(path))
                        } catch (_: UnsupportedOperationException) {
                            result.error("UNSUPPORTED_ANDROID_VERSION",
                                "Use the system export picker on Android 9 or earlier", null)
                        } catch (_: Exception) {
                            result.error("PUBLIC_PDF_EXPORT_FAILED",
                                "Could not create the Downloads copy", null)
                        }
                    }.start()
                }
            }
        }
        // Both a cold launch and a warm launch must reach Flutter.
        receive(intent)
        receiveStudentAccess(intent)
        receiveFact(intent)
    }

    override fun onNewIntent(intent: Intent) {
        super.onNewIntent(intent)
        setIntent(intent)
        receive(intent)
        receiveStudentAccess(intent)
        receiveFact(intent)
    }

    private fun requireApprovedRoot(value: String): Uri {
        val root = Uri.parse(value)
        if (contentResolver.persistedUriPermissions.none {
                it.isReadPermission && it.uri == root }) {
            throw SecurityException("Folder grant missing")
        }
        return root
    }

    private fun documentInfo(uri: Uri): Map<String, Any> {
        contentResolver.query(uri, arrayOf(
            DocumentsContract.Document.COLUMN_DISPLAY_NAME,
            DocumentsContract.Document.COLUMN_MIME_TYPE,
            DocumentsContract.Document.COLUMN_LAST_MODIFIED
        ), null, null, null)?.use { cursor ->
            if (cursor.moveToFirst()) return mapOf(
                "name" to (cursor.getString(0) ?: "Folder"),
                "directory" to (cursor.getString(1) ==
                    DocumentsContract.Document.MIME_TYPE_DIR),
                "pdf" to (cursor.getString(1) == "application/pdf"),
                "modified" to if (cursor.isNull(2)) 0L else cursor.getLong(2))
        }
        throw IOException("Document not accessible")
    }

    private fun copyPdfToPrivateCache(uri: Uri): String {
        val target = File.createTempFile("pdf_browser_", ".pdf", cacheDir)
        try {
            val input = contentResolver.openInputStream(uri)
                ?: throw IOException("Document stream unavailable")
            input.use { source ->
                target.outputStream().use { output ->
                    val buffer = ByteArray(64 * 1024)
                    var total = 0L
                    while (true) {
                        val read = source.read(buffer)
                        if (read < 0) break
                        total += read
                        if (total > maxPdfBytes) throw PdfTooLargeException()
                        output.write(buffer, 0, read)
                    }
                    if (total == 0L) throw IOException("Empty PDF")
                }
            }
            return target.absolutePath
        } catch (error: Exception) {
            target.delete()
            throw error
        }
    }

    private fun copyPdfToDownloads(path: String): Map<String, String> {
        if (Build.VERSION.SDK_INT < Build.VERSION_CODES.Q) {
            throw UnsupportedOperationException("Scoped MediaStore Downloads requires Android 10")
        }
        val source = File(path).canonicalFile
        val root = File(applicationInfo.dataDir).canonicalFile
        val managedPart = File.separator + "schoolpdf" + File.separator +
            "pdf" + File.separator
        // Reject traversal/symlink escapes and other app files.
        if (!source.path.startsWith(root.path + File.separator) ||
            !source.path.contains(managedPart) ||
            !source.name.lowercase().endsWith(".pdf") || !source.isFile) {
            throw SecurityException("Refusing to export a non-managed PDF")
        }
        val values = ContentValues().apply {
            put(MediaStore.MediaColumns.DISPLAY_NAME, source.name)
            put(MediaStore.MediaColumns.MIME_TYPE, "application/pdf")
            put(MediaStore.MediaColumns.RELATIVE_PATH, "Download/SchoolPDF/")
            put(MediaStore.MediaColumns.IS_PENDING, 1)
        }
        val uri = contentResolver.insert(
            MediaStore.Downloads.EXTERNAL_CONTENT_URI, values)
            ?: throw IOException("Unable to allocate MediaStore PDF entry")
        try {
            val output = contentResolver.openOutputStream(uri, "w")
                ?: throw IOException("Cannot open Downloads output stream")
            output.use { target ->
                source.inputStream().use { input -> input.copyTo(target) }
            }
            val published = ContentValues().apply {
                put(MediaStore.MediaColumns.IS_PENDING, 0)
            }
            if (contentResolver.update(uri, published, null, null) < 1) {
                throw IOException("Cannot publish Downloads PDF")
            }
            val actualName = contentResolver.query(
                uri, arrayOf(MediaStore.MediaColumns.DISPLAY_NAME),
                null, null, null)?.use { cursor ->
                    if (cursor.moveToFirst()) cursor.getString(0) else null
                } ?: source.name
            return mapOf(
                "uri" to uri.toString(),
                "location" to ("Download/SchoolPDF/" + actualName)
            )
        } catch (error: Exception) {
            // A partial public file must not remain on export failure.
            try { contentResolver.delete(uri, null, null) } catch (_: Exception) {}
            throw error
        }
    }

    private fun receiveFact(intent: Intent?) {
        if (intent?.action != Intent.ACTION_VIEW) return
        val uri = intent.data ?: return
        if (uri.scheme != "schoolpdf" || uri.host != "fact" || uri.pathSegments.size != 1) return
        val date = uri.lastPathSegment ?: return
        if (!Regex("[0-9]{4}-[0-9]{2}-[0-9]{2}").matches(date)) return
        try { java.time.LocalDate.parse(date) } catch (_: Exception) { return }
        pendingFact = date
        if (factHandlerReady && factChannel != null) {
            factChannel?.invokeMethod("openFact", pendingFact, null)
            pendingFact = null
        }
    }

    private fun receiveStudentAccess(intent: Intent?) {
        if (intent?.action != Intent.ACTION_VIEW) return
        val uri = intent.data ?: return
        if (uri.scheme != "schoolpdf" || uri.host != "homework") return
        val parts = uri.pathSegments
        if (parts.size != 2 || parts[0] != "access") return
        val secret = parts[1]
        if (!Regex("^[a-f0-9]{64}$").matches(secret)) return
        pendingStudentAccess = secret
        studentAccessChannel?.invokeMethod("onStudentAccess", secret)
    }

    private fun receive(intent: Intent?) {
        if (intent?.action != Intent.ACTION_VIEW) return
        val uri = intent.data ?: return
        try {
            val name = displayName(uri)
            val ext = if (contentResolver.getType(uri) == "application/pdf") "pdf"
                else name.substringAfterLast('.', "").lowercase()
            if (ext !in setOf("pdf","doc","docx","xls","xlsx","ppt","pptx","jpg","jpeg","png","webp")) return
            val target = File.createTempFile("incoming_", ".$ext", cacheDir)
            contentResolver.openInputStream(uri)?.use { input ->
                target.outputStream().use { output -> input.copyTo(output) }
            } ?: return
            pending = target.absolutePath
            channel?.invokeMethod("onOpenDocument", target.absolutePath)
        } catch (_: Exception) { /* Do not crash on revoked or malformed provider URIs. */ }
    }

    private fun displayName(uri: Uri): String {
        if (uri.scheme == "content") {
            contentResolver.query(uri, arrayOf(OpenableColumns.DISPLAY_NAME), null, null, null)?.use {
                if (it.moveToFirst()) return it.getString(0) ?: "unknown"
            }
        }
        return uri.lastPathSegment ?: "unknown"
    }
}
''')

info=root/'ios/Runner/Info.plist'
if info.exists():
    with info.open('rb') as f: plist=plistlib.load(f)
    plist['LSSupportsOpeningDocumentsInPlace']=True
    plist['UIFileSharingEnabled']=True
    url_types=list(plist.get('CFBundleURLTypes',[]))
    if not any('schoolpdf' in item.get('CFBundleURLSchemes',[]) for item in url_types):
        url_types.append({'CFBundleURLName':'com.fiftysols.schoolpdf.homework',
                          'CFBundleURLSchemes':['schoolpdf']})
    if not any('fb1891359038946523' in item.get('CFBundleURLSchemes',[]) for item in url_types):
        url_types.append({'CFBundleURLName':'com.fiftysols.schoolpdf.facebook',
                          'CFBundleURLSchemes':['fb1891359038946523']})
    plist['CFBundleURLTypes']=url_types
    plist['CFBundleDocumentTypes']=[{
        'CFBundleTypeName':'School PDF supported documents',
        'CFBundleTypeRole':'Viewer',
        'LSHandlerRank':'Alternate',
        'LSItemContentTypes':[
            'com.adobe.pdf','public.jpeg','public.png','org.webmproject.webp',
            'com.microsoft.word.doc','org.openxmlformats.wordprocessingml.document',
            'com.microsoft.excel.xls','org.openxmlformats.spreadsheetml.sheet',
            'com.microsoft.powerpoint.ppt','org.openxmlformats.presentationml.presentation'
        ]
    }]
    with info.open('wb') as f: plistlib.dump(plist,f,sort_keys=False)

app_delegate=root/'ios/Runner/AppDelegate.swift'
if app_delegate.exists():
    app_delegate.write_text('''import Flutter
import UIKit
import UniformTypeIdentifiers
import FBSDKCoreKit
import AppTrackingTransparency

@main
@objc class AppDelegate: FlutterAppDelegate {
  private var incomingChannel: FlutterMethodChannel?
  private var pendingDocument: String?
  private var accessChannel: FlutterMethodChannel?
  private var pendingAccess: String?
  private var metaChannel: FlutterMethodChannel?
  private var metaInitialized = false
  private var pdfBrowserChannel: FlutterMethodChannel?
  private var pdfPickerResult: FlutterResult?

  override func application(
    _ application: UIApplication,
    didFinishLaunchingWithOptions launchOptions: [UIApplication.LaunchOptionsKey: Any]?
  ) -> Bool {
    let controller = window?.rootViewController as! FlutterViewController
    incomingChannel = FlutterMethodChannel(
      name: "com.fiftysols.schoolpdf/open_document",
      binaryMessenger: controller.binaryMessenger)
    incomingChannel?.setMethodCallHandler { [weak self] call, result in
      if call.method == "initialDocument" {
        result(self?.pendingDocument)
        self?.pendingDocument = nil
      } else {
        result(FlutterMethodNotImplemented)
      }
    }
    accessChannel = FlutterMethodChannel(
      name: "com.fiftysols.schoolpdf/student_access",
      binaryMessenger: controller.binaryMessenger)
    accessChannel?.setMethodCallHandler { [weak self] call, result in
      if call.method == "initialStudentAccess" {
        result(self?.pendingAccess)
        self?.pendingAccess = nil
      } else {
        result(FlutterMethodNotImplemented)
      }
    }
    metaChannel = FlutterMethodChannel(
      name: "com.fiftysols.schoolpdf/meta_attribution",
      binaryMessenger: controller.binaryMessenger)
    metaChannel?.setMethodCallHandler { [weak self] call, result in
      if call.method == "logEvent" {
        let args = call.arguments as? [String: Any]
        guard self?.metaInitialized == true,
              let name = args?["name"] as? String, !name.isEmpty else {
          result(false)
          return
        }
        var params: [AppEvents.ParameterName: Any] = [:]
        if let raw = args?["parameters"] as? [String: Any] {
          for (key, value) in raw {
            params[AppEvents.ParameterName(key)] = value
          }
        }
        AppEvents.shared.logEvent(AppEvents.Name(name), parameters: params)
        result(true)
        return
      }
      guard call.method == "activate" else {
        result(FlutterMethodNotImplemented)
        return
      }
      let args = call.arguments as? [String: Any]
      let token = Bundle.main.object(forInfoDictionaryKey: "FacebookClientToken") as? String
      guard args?["adultConsent"] as? Bool == true,
            let token, !token.isEmpty else {
        result(false)
        return
      }
      // Reached only after 16+ confirmation in Dart. Request ATT here so
      // Meta receives the real tracking status for SKAdNetwork/AEM install
      // measurement; IDFA collection stays off unless ATT is authorized.
      let configure = { (status: ATTrackingManager.AuthorizationStatus) in
        if self?.metaInitialized != true {
          ApplicationDelegate.shared.initializeSDK()
          self?.metaInitialized = true
        }
        let authorized = status == .authorized
        Settings.shared.isAdvertiserTrackingEnabled = authorized
        Settings.shared.isAdvertiserIDCollectionEnabled = authorized
        Settings.shared.isAutoLogAppEventsEnabled = true
        Settings.shared.isMetaDataCollectionEnabled = false
        Settings.shared.isAutoLogProductImprovementEnabled = false
        AppEvents.shared.activateApp()
        result(true)
      }
      if #available(iOS 14, *) {
        if ATTrackingManager.trackingAuthorizationStatus == .notDetermined {
          DispatchQueue.main.asyncAfter(deadline: .now() + 0.5) {
            ATTrackingManager.requestTrackingAuthorization { status in
              DispatchQueue.main.async { configure(status) }
            }
          }
        } else {
          configure(ATTrackingManager.trackingAuthorizationStatus)
        }
      } else {
        configure(.authorized)
      }
    }
    pdfBrowserChannel = FlutterMethodChannel(
      name: "com.fiftysols.schoolpdf/pdf_browser",
      binaryMessenger: controller.binaryMessenger)
    pdfBrowserChannel?.setMethodCallHandler { [weak self] call, result in
      guard call.method == "pickPdf" else {
        result(FlutterMethodNotImplemented)
        return
      }
      guard self?.pdfPickerResult == nil else {
        result(FlutterError(code: "BUSY", message: "A system picker is already open", details: nil))
        return
      }
      self?.pdfPickerResult = result
      let picker = UIDocumentPickerViewController(forOpeningContentTypes: [UTType.pdf], asCopy: true)
      picker.delegate = self
      picker.allowsMultipleSelection = false
      controller.present(picker, animated: true)
    }
    GeneratedPluginRegistrant.register(with: self)
    return super.application(application, didFinishLaunchingWithOptions: launchOptions)
  }

  override func application(_ app: UIApplication, open url: URL,
                            options: [UIApplication.OpenURLOptionsKey : Any] = [:]) -> Bool {
    if metaInitialized, url.scheme == "fb1891359038946523" {
      return ApplicationDelegate.shared.application(app, open: url, options: options)
    }
    if url.scheme == "schoolpdf" && url.host == "homework" {
      let parts = url.pathComponents.filter { $0 != "/" }
      guard parts.count == 2, parts[0] == "access",
            parts[1].range(of: "^[a-f0-9]{64}$",
                           options: .regularExpression) != nil else { return false }
      pendingAccess = parts[1]
      accessChannel?.invokeMethod("onStudentAccess", arguments: parts[1])
      return true
    }
    let allowed = Set(["pdf","doc","docx","xls","xlsx","ppt","pptx",
                       "jpg","jpeg","png","webp"])
    guard allowed.contains(url.pathExtension.lowercased()) else { return false }
    let scoped = url.startAccessingSecurityScopedResource()
    defer { if scoped { url.stopAccessingSecurityScopedResource() } }
    do {
      let target = FileManager.default.temporaryDirectory
        .appendingPathComponent(UUID().uuidString)
        .appendingPathExtension(url.pathExtension)
      try FileManager.default.copyItem(at: url, to: target)
      pendingDocument = target.path
      incomingChannel?.invokeMethod("onOpenDocument", arguments: target.path)
      return true
    } catch { return false }
  }
}

extension AppDelegate: UIDocumentPickerDelegate {
  func documentPicker(_ controller: UIDocumentPickerViewController,
                      didPickDocumentsAt urls: [URL]) {
    let result = pdfPickerResult
    pdfPickerResult = nil
    guard let url = urls.first else { result?(nil); return }
    let scoped = url.startAccessingSecurityScopedResource()
    defer { if scoped { url.stopAccessingSecurityScopedResource() } }
    do {
      let values = try url.resourceValues(forKeys: [.fileSizeKey])
      if let size = values.fileSize, size > 250 * 1024 * 1024 {
        result?(FlutterError(code: "PDF_TOO_LARGE", message: "PDF exceeds 250 MiB", details: nil))
        return
      }
      let target = FileManager.default.temporaryDirectory
        .appendingPathComponent("pdf_browser_" + UUID().uuidString)
        .appendingPathExtension("pdf")
      try FileManager.default.copyItem(at: url, to: target)
      result?(target.path)
    } catch {
      result?(FlutterError(code: "PDF_OPEN_FAILED", message: "Cannot open the chosen PDF", details: nil))
    }
  }

  func documentPickerWasCancelled(_ controller: UIDocumentPickerViewController) {
    pdfPickerResult?(nil)
    pdfPickerResult = nil
  }
}
''')

# ---------------------------------------------------------------- daily fact widget
# Idempotent: every run rewrites these files from source of truth.
main = root/'android/app/src/main'
if main.exists():
    from xml.etree import ElementTree as ET

    def write_widget(path, content):
        target = main/path
        target.parent.mkdir(parents=True, exist_ok=True)
        target.write_text(content, encoding='ascii')

    write_widget('kotlin/com/fiftysols/schoolpdf/FactWidgetProvider.kt', r'''package com.fiftysols.schoolpdf

import android.app.PendingIntent
import android.appwidget.AppWidgetManager
import android.appwidget.AppWidgetProvider
import android.content.ComponentName
import android.content.Context
import android.content.Intent
import android.net.Uri
import android.view.View
import android.widget.RemoteViews
import java.time.LocalDate
import org.json.JSONArray
import org.json.JSONObject

class FactWidgetProvider : AppWidgetProvider() {
    companion object {
        @JvmStatic fun updateAll(context: Context) {
            val manager = AppWidgetManager.getInstance(context)
            val ids = manager.getAppWidgetIds(ComponentName(context, FactWidgetProvider::class.java))
            if (ids.isNotEmpty()) FactWidgetProvider().onUpdate(context, manager, ids)
        }
    }

    override fun onReceive(context: Context, intent: Intent) {
        when (intent.action) {
            Intent.ACTION_DATE_CHANGED, Intent.ACTION_TIME_CHANGED, Intent.ACTION_TIMEZONE_CHANGED -> updateAll(context)
            else -> super.onReceive(context, intent)
        }
    }

    override fun onUpdate(context: Context, manager: AppWidgetManager, ids: IntArray) {
        val prefs = context.getSharedPreferences("schoolpdf_fact_widget", Context.MODE_PRIVATE)
        val rows = try { JSONArray(prefs.getString("payload", "[]") ?: "[]") }
                   catch (_: Exception) { JSONArray() }
        val today = LocalDate.now()
        var date = LocalDate.MIN
        var current: JSONObject? = null
        for (index in 0 until rows.length()) {
            val row = rows.optJSONObject(index) ?: continue
            val day = try { LocalDate.parse(row.optString("date")) } catch (_: Exception) { continue }
            if (day > today || day <= date || row.optString("question").isBlank()) continue
            date = day
            current = row
        }

        val ar = prefs.getString("locale", context.resources.configuration.locales[0].language) == "ar"
        val rotation = prefs.getInt("rotation", 0)
        val question = current?.optString("question").orEmpty()
        val teaser = current?.optString("teaser").orEmpty()
        val text = if (rotation % 2 == 0 || teaser.isBlank()) question else teaser
        if (current != null) prefs.edit().putInt("rotation", rotation + 1).apply()
        val target = if (current == null) today else date
        val intent = Intent(Intent.ACTION_VIEW, Uri.parse("schoolpdf://fact/" + target),
            context, MainActivity::class.java).apply {
            flags = Intent.FLAG_ACTIVITY_NEW_TASK or Intent.FLAG_ACTIVITY_CLEAR_TOP
        }
        val open = PendingIntent.getActivity(context, 0, intent,
            PendingIntent.FLAG_UPDATE_CURRENT or PendingIntent.FLAG_IMMUTABLE)
        // App and launcher locales can differ. Keep the reading direction of the app.
        val layout = if (ar || prefs.getString("locale", "") == "ur")
            R.layout.schoolpdf_fact_widget_rtl else R.layout.schoolpdf_fact_widget
        val views = RemoteViews(context.packageName, layout)
        val label = if (ar) "\u0645\u0639\u0644\u0648\u0645\u0629 \u0627\u0644\u064a\u0648\u0645" else "FACT OF THE DAY"
        val empty = if (ar) "\u0627\u0641\u062a\u062d \u0627\u0644\u062a\u0637\u0628\u064a\u0642 \u0644\u062a\u062d\u062f\u064a\u062b \u0645\u0639\u0644\u0648\u0645\u0629 \u0627\u0644\u064a\u0648\u0645"
                    else "Open the app to update today's fact"
        val hint = if (ar) "\u0627\u0641\u062a\u062d \u0627\u0644\u0645\u0639\u0644\u0648\u0645\u0629" else "Open fact"
        views.setTextViewText(R.id.schoolpdf_fact_kicker, label)
        views.setTextViewText(R.id.schoolpdf_fact_question, text)
        views.setTextViewText(R.id.schoolpdf_fact_hint, hint)
        views.setTextViewText(R.id.schoolpdf_fact_empty, empty)
        views.setViewVisibility(R.id.schoolpdf_fact_question, if (current == null) View.GONE else View.VISIBLE)
        views.setViewVisibility(R.id.schoolpdf_fact_empty, if (current == null) View.VISIBLE else View.GONE)
        views.setOnClickPendingIntent(R.id.schoolpdf_fact_root, open)
        views.setOnClickPendingIntent(R.id.schoolpdf_fact_hint, open)
        for (id in ids) manager.updateAppWidget(id, views)
    }
}
''')
    widget_layout = '''<?xml version="1.0" encoding="utf-8"?>
<LinearLayout xmlns:android="http://schemas.android.com/apk/res/android"
    android:id="@+id/schoolpdf_fact_root" android:orientation="vertical"
    android:layout_width="match_parent" android:layout_height="match_parent"
    android:background="@drawable/schoolpdf_fact_widget_bg" android:padding="14dp">
    <TextView android:id="@+id/schoolpdf_fact_kicker" android:textDirection="locale" android:textAlignment="viewStart"
        android:layout_width="match_parent" android:layout_height="wrap_content"
        android:textColor="@color/fact_blue" android:textSize="11sp" android:textStyle="bold"
        android:text="@string/schoolpdf_fact_widget_label" />
    <TextView android:id="@+id/schoolpdf_fact_question" android:textDirection="locale" android:textAlignment="viewStart"
        android:layout_width="match_parent" android:layout_height="0dp" android:layout_weight="1"
        android:gravity="center_vertical" android:textSize="16sp" android:textStyle="bold"
        android:textColor="@color/fact_ink" android:maxLines="3" android:ellipsize="end"/>
    <TextView android:id="@+id/schoolpdf_fact_empty" android:textDirection="locale" android:textAlignment="viewStart"
        android:layout_width="match_parent" android:layout_height="0dp" android:layout_weight="1"
        android:gravity="center_vertical" android:textSize="14sp" android:visibility="gone"
        android:textColor="@color/fact_ink" android:maxLines="3" android:ellipsize="end"/>
    <TextView android:id="@+id/schoolpdf_fact_hint" android:textDirection="locale" android:textAlignment="viewStart"
        android:layout_width="match_parent" android:layout_height="wrap_content"
        android:textColor="@color/fact_blue" android:textSize="11sp"/>
</LinearLayout>
'''
    for direction in ('ltr', 'rtl'):
        suffix = '_rtl' if direction == 'rtl' else ''
        write_widget(f'res/layout/schoolpdf_fact_widget{suffix}.xml',
                     widget_layout.replace('android:orientation="vertical"',
                                           f'android:orientation="vertical" android:layoutDirection="{direction}"'))
    write_widget('res/drawable/schoolpdf_fact_widget_bg.xml', '''<?xml version="1.0" encoding="utf-8"?>
<shape xmlns:android="http://schemas.android.com/apk/res/android" android:shape="rectangle">
    <solid android:color="@android:color/white"/>
    <corners android:radius="20dp"/>
    <stroke android:width="1dp" android:color="@color/fact_outline"/>
</shape>
''')
    write_widget('res/xml/schoolpdf_fact_widget_info.xml', '''<?xml version="1.0" encoding="utf-8"?>
<appwidget-provider xmlns:android="http://schemas.android.com/apk/res/android"
    android:minWidth="250dp" android:minHeight="110dp"
    android:targetCellWidth="4" android:targetCellHeight="2"
    android:resizeMode="horizontal|vertical" android:updatePeriodMillis="1800000"
    android:initialLayout="@layout/schoolpdf_fact_widget" android:widgetCategory="home_screen"
    android:description="@string/schoolpdf_fact_widget_description"/>
''')
    write_widget('res/values/schoolpdf_fact_widget.xml', r'''<?xml version="1.0" encoding="utf-8"?>
<resources>
    <string name="schoolpdf_fact_widget_description" translatable="false">Today\'s fact from School PDF</string>
    <string name="schoolpdf_fact_widget_label" translatable="false">FACT OF THE DAY</string>
    <color name="fact_blue">#155AC5</color>
    <color name="fact_ink">#142C50</color>
    <color name="fact_outline">#BDCEEB</color>
</resources>
''')
    receiver = '''<receiver android:name=".FactWidgetProvider" android:exported="true" android:label="School PDF">
            <intent-filter>
                <action android:name="android.appwidget.action.APPWIDGET_UPDATE" />
                <action android:name="android.intent.action.DATE_CHANGED" />
                <action android:name="android.intent.action.TIME_SET" />
                <action android:name="android.intent.action.TIMEZONE_CHANGED" />
            </intent-filter>
            <meta-data android:name="android.appwidget.provider"
                android:resource="@xml/schoolpdf_fact_widget_info" />
        </receiver>'''
    link = '''<intent-filter android:label="School PDF fact">
                <action android:name="android.intent.action.VIEW" />
                <category android:name="android.intent.category.DEFAULT" />
                <category android:name="android.intent.category.BROWSABLE" />
                <data android:scheme="schoolpdf" android:host="fact" />
            </intent-filter>'''
    xml = manifest.read_text()
    # Replace only our own generated block when updating an existing scaffold.
    xml, replaced = re.subn(r'<receiver android:name="\.FactWidgetProvider"[^>]*>.*?</receiver>',
                            lambda _: receiver, xml, count=1, flags=re.S)
    if not replaced:
        xml = xml.replace('</application>', '    '+receiver+'\n    </application>', 1)
    if link not in xml:
        xml = re.sub(r'(<activity\b[^>]*android:name="\.MainActivity"[^>]*>.*?)</activity>',
                     lambda m: m[1]+'    '+link+'\n        </activity>', xml, count=1, flags=re.S)
    app = ET.fromstring(xml).find('application')
    ns = '{http://schemas.android.com/apk/res/android}'
    provider = app.findall(f'./receiver[@{ns}name=".FactWidgetProvider"]')
    links = app.findall(f'./activity[@{ns}name=".MainActivity"]/intent-filter/data[@{ns}host="fact"]')
    if len(provider) != 1 or len(links) != 1 or not activity.is_file():
        raise ValueError('Daily fact widget requires one receiver and one MainActivity fact route')
    manifest.write_text(xml)
    print('Daily fact widget: receiver, deep link and resources verified.')
