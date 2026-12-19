import 'dart:convert';
import 'dart:io';
import 'dart:math';
import 'package:flutter_secure_storage/flutter_secure_storage.dart';

/// Send actual UTF-8 bytes; HttpClientRequest.write otherwise uses its
/// IOSink encoding, which can reject Arabic or other non-Latin-1 text.
void writePracticeJson(HttpClientRequest request, Map<String,dynamic> body) {
 request.add(utf8.encode(jsonEncode(body)));
}

class PracticeApi {
 static const _storage=FlutterSecureStorage();
 static const _base=String.fromEnvironment('SCHOOLPDF_API_BASE',defaultValue:'https://sclpdf.50sols.com/api');
 static const _deviceKey='public_practice_device_v1',_tokenKey='public_practice_token_v1';
 String? token;
 late String device;
 static String uuid(){
  final r=Random.secure();
  final bytes=List<int>.generate(16,(_)=>r.nextInt(256));
  bytes[6]=(bytes[6]&15)|64;bytes[8]=(bytes[8]&63)|128;
  final hex=bytes.map((n)=>n.toRadixString(16).padLeft(2,'0')).join();
  return [hex.substring(0,8),hex.substring(8,12),hex.substring(12,16),hex.substring(16,20),hex.substring(20)].join('-');
 }
 Future<void> restore()async{
  device=await _storage.read(key:_deviceKey)??uuid();
  await _storage.write(key:_deviceKey,value:device);
  token=await _storage.read(key:_tokenKey);
 }
 Future<void> save(String value)async{await _storage.write(key:_tokenKey,value:value);token=value;}
 Future<void> clear()async{await _storage.delete(key:_tokenKey);token=null;}
 Future<Map<String,dynamic>> call(String path,{String method='GET',Map<String,dynamic>? body,Map<String,String>? query})async{
  final uri=Uri.parse('$_base/v1/practice/$path').replace(queryParameters:query);
  if(uri.scheme!='https')throw const FormatException('HTTPS required');
  final client=HttpClient()..connectionTimeout=const Duration(seconds:8);
  try{
   final req=await client.openUrl(method,uri).timeout(const Duration(seconds:10));
   req.followRedirects=false;
   req.headers.set('Accept','application/json');req.headers.contentType=ContentType('application','json',charset:'utf-8');
   req.headers.set('X-Practice-Device',device);
   if(token!=null)req.headers.set('Authorization','Bearer $token');
   if(body!=null)writePracticeJson(req,body);
   final res=await req.close().timeout(const Duration(seconds:15));
   if(res.statusCode==401){await clear();throw const FormatException('Session expired');}
   if(res.statusCode<200||res.statusCode>=300)throw FormatException('Request unavailable (${res.statusCode})');
   return (jsonDecode(await utf8.decoder.bind(res).join().timeout(const Duration(seconds:15))) as Map).cast<String,dynamic>();
  }finally{client.close(force:true);}
 }
}
