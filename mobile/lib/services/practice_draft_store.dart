import 'dart:convert';
import 'package:flutter_secure_storage/flutter_secure_storage.dart';

/// Drafts are scoped to the authenticated server student ID, never email or question-bank IDs.
/// Answer indices, position and local practice timing are stored. Server snapshots remain authoritative.
class PracticeDraftStore {
  PracticeDraftStore({FlutterSecureStorage storage = const FlutterSecureStorage()})
      : _storage = storage;
  final FlutterSecureStorage _storage;
  static const _prefix='schoolpdf_practice_draft_v2_';
  Future<void> _tail=Future.value();

  String _owner(int student)=>_prefix+student.toString()+'_';
  String _key(int student,int attempt)=>_owner(student)+attempt.toString();
  String _latest(int student)=>_owner(student)+'latest';
  String _duration(int student,int attempt)=>'${_key(student,attempt)}_duration';
  Future<void> saveDuration(int student,int attempt,int seconds)=>_serialize(()=>_storage.write(key:_duration(student,attempt),value:'$seconds'));
  Future<int?> readDuration(int student,int attempt)async{
    await _tail;
    final seconds=int.tryParse(await _storage.read(key:_duration(student,attempt))??'');
    return seconds!=null&&seconds>=0?seconds:null;
  }

  Future<void> _serialize(Future<void> Function() task) {
    final next=_tail.then((_)=>task());
    _tail=next.then<void>((_) {},onError:(Object _,StackTrace __){});
    return next;
  }

  Future<void> save({required int student,required int attempt,required int position,
      required Map<String,dynamic> answers,int? startedAtMillis}) {
    // Encode before queuing so later UI edits cannot mutate a queued snapshot.
    final data=jsonEncode({'student':student,'attempt':attempt,'position':position,'answers':answers,if(startedAtMillis!=null)'started_at_millis':startedAtMillis});
    return _serialize(()async{
      await _storage.write(key:_key(student,attempt),value:data);
      await _storage.write(key:_latest(student),value:'$attempt');
    });
  }

  Future<int?> latest(int student) async {
    await _tail;
    return int.tryParse(await _storage.read(key:_latest(student))??'');
  }

  Future<Map<String,dynamic>?> read(int student,int attempt) async {
    await _tail;
    final raw=await _storage.read(key:_key(student,attempt));
    if(raw==null)return null;
    try{
      final data=jsonDecode(raw);
      if(data is! Map||data['student']!=student||data['attempt']!=attempt||
          data['answers'] is! Map||data['position'] is! int)return null;
      return data.cast<String,dynamic>();
    }catch(_){return null;}
  }

  Future<void> remove(int student,int attempt)=>_serialize(()async{
    await _storage.delete(key:_key(student,attempt));
    if(await _storage.read(key:_latest(student))=='$attempt'){
      await _storage.delete(key:_latest(student));
    }
  });

  Future<void> clearStudent(int student)=>_serialize(()async{
    final all=await _storage.readAll();
    for(final key in all.keys.where((k)=>k.startsWith(_owner(student))).toList(growable:false)){
      await _storage.delete(key:key);
    }
  });

  /// Validate saved partial answers against the immutable question snapshot.
  /// Matching may be incomplete (null slots); ordering must be a permutation.
  static Map<String,dynamic> validAnswers(List<dynamic> questions,Map<dynamic,dynamic> saved){
    final result=<String,dynamic>{};
    for(final q in questions){
      final id=q['id'].toString(),answer=saved[id],opts=q['options'],type=q['type'];
      if(type=='matching'&&opts is Map&&opts['left'] is List&&opts['right'] is List){
        final count=(opts['left'] as List).length,limit=(opts['right'] as List).length;
        if(answer is List&&answer.length==count&&answer.every((v)=>v==null||(v is int&&v>=0&&v<limit))&&
            answer.whereType<int>().toSet().length==answer.whereType<int>().length){
          result[id]=List<dynamic>.from(answer);
        }
      }else if(type=='ordering'&&opts is List){
        if(answer is List&&answer.length==opts.length&&answer.every((v)=>v is int&&v>=0&&v<opts.length)&&answer.toSet().length==opts.length){
          result[id]=List<dynamic>.from(answer);
        }
      }else if(opts is List&&answer is int&&answer>=0&&answer<opts.length){
        result[id]=answer;
      }
    }
    return result;
  }
}
