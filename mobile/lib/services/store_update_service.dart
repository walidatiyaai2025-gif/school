import 'dart:convert';
import 'dart:io';

import 'package:flutter/material.dart';
import 'package:in_app_update/in_app_update.dart';
import 'package:package_info_plus/package_info_plus.dart';
import 'package:url_launcher/url_launcher.dart';

/// Google Play is authoritative about actual Android update availability.
/// A remote minimum build is enforced only after publication is confirmed.
/// Network errors never disable existing offline PDF functionality.
class StoreUpdateService {
  StoreUpdateService._();

  static const _base=String.fromEnvironment('SCHOOLPDF_API_BASE',
      defaultValue:'https://sclpdf.50sols.com/api');
  static const _play='https://play.google.com/store/apps/details?id=com.fiftysols.schoolpdf';
  static bool _checking=false, _dialogOpen=false;
  static DateTime? _lastChecked;

  static Future<Map<String,dynamic>?> _remotePolicy(String platform) async {
    final base=Uri.tryParse(_base);
    if(base==null||base.scheme!='https')return null;
    final client=HttpClient()..connectionTimeout=const Duration(seconds:5);
    try {
      final uri=Uri.parse(_base+'/v1/config');
      final req=await client.getUrl(uri).timeout(const Duration(seconds:6));
      req.headers.set(HttpHeaders.acceptHeader,'application/json');
      final response=await req.close().timeout(const Duration(seconds:7));
      if(response.statusCode!=200)return null;
      final content=await utf8.decoder.bind(response).join().timeout(const Duration(seconds:7));
      final json=jsonDecode(content);
      if(json is! Map||json['app_updates'] is! Map)return null;
      final row=(json['app_updates'] as Map)[platform];
      return row is Map ? row.map((k,v)=>MapEntry(k.toString(),v)) : null;
    }catch(_){return null;}
    finally{client.close(force:true);}
  }

  static bool _trustedStore(Uri? uri,String platform) {
    if(uri==null||uri.scheme!='https'||uri.userInfo.isNotEmpty||uri.hasPort)return false;
    if(platform=='android')return uri.host=='play.google.com'&&
      uri.path=='/store/apps/details'&&uri.queryParameters['id']=='com.fiftysols.schoolpdf';
    return uri.host=='apps.apple.com'&&uri.path.contains('/app/');
  }

  static Future<void> check(GlobalKey<NavigatorState> navigatorKey,
      {required bool english,bool forceRefresh=false}) async {
    if(_checking||_dialogOpen||(!Platform.isAndroid&&!Platform.isIOS))return;
    if(!forceRefresh&&_lastChecked!=null&&
      DateTime.now().difference(_lastChecked!)<const Duration(hours:6))return;
    _checking=true;
    try {
      final info=await PackageInfo.fromPlatform();
      final platform=Platform.isAndroid?'android':'ios';
      if(Platform.isAndroid&&info.packageName!='com.fiftysols.schoolpdf')return;
      final installed=int.tryParse(info.buildNumber)??0;
      final policy=await _remotePolicy(platform);
      final published=policy?['published']==true;
      final minimum=(policy?['min_supported_build'] as num?)?.toInt()??0;
      final mandatory=published&&policy?['force']==true&&minimum>installed;
      final remoteUrl=policy?['store_url']?.toString();
      final remoteUri=Uri.tryParse(remoteUrl??'');
      final storeUri=_trustedStore(remoteUri,platform)
          ? remoteUri : (Platform.isAndroid?Uri.parse(_play):null);

      AppUpdateInfo? playInfo;
      bool availableInPlay=false;
      if(Platform.isAndroid&&info.installerStore=='com.android.vending') {
        try {
          playInfo=await InAppUpdate.checkForUpdate()
            .timeout(const Duration(seconds:9));
          availableInPlay=playInfo.updateAvailability==UpdateAvailability.updateAvailable &&
            (playInfo.availableVersionCode==null||
             playInfo.availableVersionCode!>installed);
        }catch(_){ /* Unsupported devices/offline/side-load are not blocked. */ }
      }
      if(!mandatory&&!availableInPlay)return;
      if(storeUri==null)return;
      // The Play Core check only returns updateAvailable for a release actually
      // available to this installed app; require the official store flow.
      final mustUpdate=mandatory||availableInPlay;
      final context=navigatorKey.currentContext;
      if(context==null||!context.mounted)return;
      _dialogOpen=true;
      final immediateAllowed=Platform.isAndroid&&availableInPlay&&
        playInfo?.immediateUpdateAllowed==true;
      await showDialog<void>(context:context,
        barrierDismissible:!mustUpdate,
        builder:(dialogContext)=>PopScope(
          canPop:!mustUpdate,
          child:AlertDialog(
            title:Text(english?'School PDF update available':'يوجد تحديث جديد لتطبيق School PDF'),
            content:Text(english
              ? (mandatory?'An updated version is required to continue. Update from the official store.':
                'A new version is available on Google Play. Update now for the latest features.')
              : (mandatory?'لازم تحدّث التطبيق للنسخة الجديدة علشان تكمّل. افتح المتجر الرسمي للتحديث.':
                'في نسخة جديدة على Google Play. حدّث التطبيق الآن للحصول على المميزات الجديدة.')),
            actions:[
              if(!mustUpdate)TextButton(
                onPressed:()=>Navigator.of(dialogContext).pop(),
                child:Text(english?'Later':'لاحقًا')),
              FilledButton.icon(
                icon:const Icon(Icons.system_update_alt),
                label:Text(english?'Update now':'تحديث الآن'),
                onPressed:() async {
                  if(immediateAllowed) {
                    try {
                      final result=await InAppUpdate.performImmediateUpdate();
                      if(result==AppUpdateResult.success &&
                         dialogContext.mounted)Navigator.of(dialogContext).pop();
                      return;
                    }catch(_){ /* Fall back to official store. */ }
                  }
                  try {
                    await launchUrl(storeUri,mode:LaunchMode.externalApplication);
                    if(!mustUpdate&&dialogContext.mounted)Navigator.of(dialogContext).pop();
                  }catch(_){ /* Retryable, never crashes the app. */ }
                },
              ),
            ],
          ),
        ),
      );
    }catch(_){ /* Offline PDF scanning must keep working. */ }
    finally{
      _checking=false;
      _dialogOpen=false;
      _lastChecked=DateTime.now();
    }
  }
}
