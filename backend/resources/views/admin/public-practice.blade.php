<x-shell title="School PDF — Public Practice">
<div class="row"><h1>التدريبات العامة / Public Practice</h1><a class="btn" href="{{ route('admin.dashboard') }}">Dashboard</a><a class="btn" href="{{ route('admin.practice.students') }}">تحصيل الطلاب / Achievement</a></div>
@if(session('ok'))<p class="ok">{{ session('ok') }}</p>@endif
@if($errors->any())<p class="error">{{ $errors->first() }}</p>@endif
<div class="card"><h2>إتاحة التدريبات / Availability</h2>
<p>Disabled until the privacy and child consent review, real email delivery and store declarations are verified. PDF tools and teacher homework remain independent.</p>
<form method="post" action="{{ route('admin.practice.settings') }}">@csrf
<select name="enabled"><option value="0" @selected(!$settings->enabled)>Disabled</option><option value="1" @selected($settings->enabled)>Enabled</option></select>
<label><input type="checkbox" name="privacy_review" value="1" style="width:auto"> Confirm privacy, child consent, mail delivery and store review completed</label><button>Save</button></form></div>
<div class="card"><h2>Excel / استيراد الأسئلة</h2><a class="btn" href="{{ route('admin.practice.import.template') }}">Download universal template</a>
<form method="post" enctype="multipart/form-data" action="{{ route('admin.practice.import.preview') }}">@csrf
<label>Excel .xlsx</label><input type="file" name="file" accept=".xlsx" required><p><button>Preview import</button></p></form></div>
<div class="card"><h2>إضافة موضوع / Add curriculum topic</h2><form method="post" action="{{ route('admin.practice.topic') }}">@csrf
<div class="grid">@foreach(\App\Services\PublicPracticeTopics::FIELDS as $field)<div><label>{{ ucfirst($field) }}</label><input name="{{ $field }}" maxlength="120" required></div>@endforeach</div><p><button>Create draft topic</button></p></form></div>
<div class="card"><h2>الموضوعات / Topics</h2><div style="overflow:auto"><table><tr><th>Curriculum</th><th>Subject / topic</th><th>Published</th><th>Action</th></tr>
@foreach($topics as $t)<tr><td>{{ $t->country }} / {{ $t->certificate }} / {{ $t->grade }} / {{ $t->term }}</td><td>{{ $t->subject }} / {{ $t->topic }}</td><td>{{ $t->published?'Yes':'No' }}</td><td>
<a href="{{ route('admin.practice.index',['topic_id'=>$t->id]) }}">Questions</a>
<form method="post" action="{{ route('admin.practice.publish-topic',$t->id) }}">@csrf<input type="hidden" name="published" value="{{ $t->published?0:1 }}"><button>{{ $t->published?'Unpublish topic':'Publish topic' }}</button></form>
<form method="post" action="{{ route('admin.practice.publish-all',$t->id) }}" onsubmit="return confirm('Apply to all questions in this topic?')">@csrf<select name="published"><option value="1">Publish all</option><option value="0">Unpublish all</option></select><button>Apply</button></form>
</td></tr>@endforeach</table></div>{{ $topics->links() }}</div>
<div class="card"><h2>بنك الأسئلة / Question bank</h2>
<form method="get"><input name="q" placeholder="Question, category or tag" value="{{ request('q') }}"><input type="number" name="topic_id" min="1" placeholder="Topic ID (optional)" value="{{ request('topic_id') }}"><button>Search</button></form>
<div style="overflow:auto"><table><tr><th>Topic</th><th>Question</th><th>Type / points</th><th>Published</th><th>Action</th></tr>
@foreach($questions as $q)<tr><td>{{ $q->subject }} / {{ $q->topic }}</td><td>{{ $q->body }}<br><small>{{ $q->category }} · {{ $q->tags }}</small></td><td>{{ $q->type }} / {{ $q->points }}</td><td>{{ $q->published?'Yes':'No' }}</td><td><form method="post" action="{{ route('admin.practice.publish-question',$q->id) }}">@csrf<input type="hidden" name="published" value="{{ $q->published?0:1 }}"><button>{{ $q->published?'Unpublish':'Publish' }}</button></form></td></tr>@endforeach
</table></div>{{ $questions->links() }}</div>
</x-shell>
