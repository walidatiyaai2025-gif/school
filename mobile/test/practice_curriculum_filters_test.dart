import 'package:flutter_test/flutter_test.dart';
import 'package:school_pdf/services/practice_curriculum_filters.dart';

void main(){
  test('changing upstream selection clears only its dependent filters',(){
    final old={'country':'Kuwait','certificate':'IGCSE','grade':'7','subject':'Science','term':'Term 1'};
    expect(practiceFiltersAfterSelection(old,'subject','English'),{'country':'Kuwait','certificate':'IGCSE','grade':'7','subject':'English'});
    expect(practiceFiltersAfterSelection(old,'certificate',null),{'country':'Kuwait'});
    expect(practiceFiltersAfterSelection(old,'term','Term 2'),{...old,'term':'Term 2'});
    expect(practiceFiltersAfterSelection(old,'subject','Science'),old);
    expect(old['term'],'Term 1');
  });
  test('subject facets include all subjects in the curriculum, regardless of selected term',()async{
    final filters={'country':'Kuwait','grade':'7','subject':'Science','term':'Term 1'};
    final calls=<Map<String,String>>[];
    final catalog=<String,dynamic>{'facets':{'country':['Kuwait'],'certificate':['IGCSE'],'grade':['7'],'subject':['Science'],'term':['Term 1','Term 2']},'items':List.generate(100,(i)=>i)};
    final result=await loadPracticeCurriculumFacets(filters,catalog,(prefix)async{
      calls.add(Map.of(prefix));
      return {'facets':{'country':['Kuwait','Egypt'],'certificate':['IGCSE','Ministry'],'grade':['7','8'],'subject':['Science','English','Mathematics'],'term':['Term 1']}};
    });
    expect(result['subject'],['Science','English','Mathematics']);
    expect(result['country'],['Kuwait','Egypt']);
    expect(result['term'],['Term 1','Term 2']);
    expect(calls.where((c)=>c.containsKey('term')||c.containsKey('subject')),isEmpty);
    expect(calls.length,3);
  });
  test('unfiltered catalog uses full server facets without extra requests',()async{
    final result=await loadPracticeCurriculumFacets({}, {'facets':{'subject':['Science','English'],'country':['Kuwait']}},(_)=>throw StateError('Unexpected request'));
    expect(result['subject'],['Science','English']);
  });
}
