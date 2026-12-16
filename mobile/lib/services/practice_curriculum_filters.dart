/// Ordered curriculum navigation. A downstream selection must not hide
/// choices in an upstream dropdown. The existing browse API already returns
/// complete, published-question-backed facets, independent of topic pagination.
const practiceCurriculumOrder=['country','certificate','grade','subject','term'];

Map<String,String> practiceFiltersAfterSelection(Map<String,String> current,String field,String? value){
  final at=practiceCurriculumOrder.indexOf(field);
  if(at<0)throw ArgumentError.value(field,'field');
  final next=Map<String,String>.of(current);
  final normalized=value??'';
  if((current[field]??'')==normalized)return next;
  for(final name in practiceCurriculumOrder.skip(at)){
    next.remove(name);
  }
  if(normalized.isNotEmpty)next[field]=normalized;
  return next;
}

/// Reuse the fully filtered response whenever it has no downstream filters.
/// Otherwise fetch the prefix only. Requests sharing a prefix are deduplicated.
/// No new API contract or dashboard deployment is needed.
Future<Map<String,dynamic>> loadPracticeCurriculumFacets(
  Map<String,String> filters,Map<String,dynamic> catalog,
  Future<Map<String,dynamic>> Function(Map<String,String>) fetch,
)async{
  Map<String,dynamic> read(Map<String,dynamic> response){
    final raw=response['facets'];
    if(raw is! Map)throw const FormatException('Request unavailable (404)');
    return Map<String,dynamic>.from(raw);
  }
  final main=read(catalog);
  final pending=<String,Future<Map<String,dynamic>>>{};
  final result=await Future.wait(practiceCurriculumOrder.asMap().entries.map((entry)async{
    final index=entry.key,field=entry.value;
    final downstream=practiceCurriculumOrder.skip(index+1).any((name)=>(filters[name]??'').isNotEmpty);
    if(!downstream)return MapEntry(field,main[field]??const []);
    final prefix=<String,String>{
      for(final name in practiceCurriculumOrder.take(index))
        if((filters[name]??'').isNotEmpty)name:filters[name]!,
    };
    final key=Uri(queryParameters:prefix).query;
    final response=await pending.putIfAbsent(key,()async=>read(await fetch(prefix)));
    return MapEntry(field,response[field]??const []);
  }));
  return Map<String,dynamic>.fromEntries(result);
}
