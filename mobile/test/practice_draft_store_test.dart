import 'package:flutter_test/flutter_test.dart';
import 'package:flutter_secure_storage/flutter_secure_storage.dart';
import 'package:school_pdf/services/practice_draft_store.dart';

void main(){
  TestWidgetsFlutterBinding.ensureInitialized();
  setUp(()=>FlutterSecureStorage.setMockInitialValues({}));
  test('new store restores last question and independent attempts for the verified owner',()async{
    final first=PracticeDraftStore();
    await first.save(student:1,attempt:11,position:3,answers:{'8':[1,null,0],'9':2});
    await first.save(student:1,attempt:12,position:1,answers:{'10':0});
    final restarted=PracticeDraftStore();
    expect(await restarted.latest(1),12);
    expect((await restarted.read(1,11))!['answers'],{'8':[1,null,0],'9':2});
    expect((await restarted.read(1,11))!['position'],3);
    expect(await restarted.read(2,11),isNull);
    await restarted.remove(1,12);
    expect(await restarted.latest(1),isNull);
    expect(await restarted.read(1,11),isNotNull);
    await restarted.save(student:1,attempt:13,position:2,answers:{'11':1});
    await restarted.save(student:2,attempt:21,position:0,answers:{'12':0});
    await restarted.clearStudent(1);
    expect(await restarted.read(1,11),isNull);
    expect(await restarted.read(1,13),isNull);
    expect(await restarted.latest(1),isNull);
    expect(await restarted.read(2,21),isNotNull);
    expect(await restarted.latest(2),21);
  });
  test('practice timing survives draft restore and is scoped to its student and attempt',()async{
    final store=PracticeDraftStore();
    await store.save(student:1,attempt:11,position:2,answers:{'8':1},startedAtMillis:1797450000000);
    final restored=PracticeDraftStore();
    expect((await restored.read(1,11))!['started_at_millis'],1797450000000);
    await restored.saveDuration(1,11,95);
    await restored.remove(1,11);
    expect(await restored.read(1,11),isNull);
    expect(await restored.readDuration(1,11),95);
    expect(await restored.readDuration(2,11),isNull);
    expect(await restored.readDuration(1,12),isNull);
    await restored.clearStudent(1);
    expect(await restored.readDuration(1,11),isNull);
  });
  test('queued snapshots cannot be mutated and latest saved edit wins',()async{
    final store=PracticeDraftStore();
    final answers=<String,dynamic>{'5':[0,null]};
    final a=store.save(student:1,attempt:2,position:0,answers:answers);
    (answers['5'] as List)[1]=1;
    final b=store.save(student:1,attempt:2,position:1,answers:answers);
    await Future.wait([a,b]);
    expect((await store.read(1,2))!['answers'],{'5':[0,1]});
    expect((await store.read(1,2))!['position'],1);
  });
  test('restore preserves partial matches, rejects malformed answers and foreign question IDs',(){
    final questions=[
      {'id':1,'type':'matching','options':{'left':['a','b'],'right':['c','d']}},
      {'id':2,'type':'ordering','options':['a','b']},
      {'id':3,'type':'mcq','options':['a','b']},
    ];
    expect(PracticeDraftStore.validAnswers(questions,{'1':[1,null],'2':[0,0],'3':1,'99':1}),{'1':[1,null],'3':1});
  });
}
