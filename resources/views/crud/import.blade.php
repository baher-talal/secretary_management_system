@extends('layout')
@section('title', 'استيراد '.$c['label'])
@section('content')
<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
  <h1 class="h4 m-0"><i class="bi bi-file-import" aria-hidden="true"></i> استيراد من Excel — {{ $c['label'] }}</h1>
  <a class="btn btn-light" href="{{ route('module.index', $key) }}">رجوع</a>
</div>

@if($errors->any())<div class="alert alert-danger" role="alert">@foreach($errors->all() as $e)<div>{{ $e }}</div>@endforeach</div>@endif

@if($result)
  <div class="alert {{ $result['errors'] ? 'alert-warning' : 'alert-success' }}" role="status">
    <strong>{{ $result['dry_run'] ? 'نتيجة الفحص (لم يُحفظ شيء):' : 'تم الاستيراد:' }}</strong>
    {{ $result['total'] }} صف —
    {{ $result['dry_run'] ? 'سيُنشأ' : 'أُنشئ' }} {{ $result['created'] }}،
    {{ $result['dry_run'] ? 'سيُحدَّث' : 'حُدِّث' }} {{ $result['updated'] }}،
    بها أخطاء {{ count($result['errors']) }}
    @if($result['unknown'])<div class="small mt-1">أعمدة لم يتم التعرف عليها وتم تجاهلها: {{ implode('، ', $result['unknown']) }}</div>@endif
  </div>
  @if($result['errors'])
    <div class="card mb-3"><div class="card-header">صفوف بها أخطاء (لم تُحفظ)</div>
      <div class="table-responsive"><table class="table table-sm m-0 align-middle">
        <thead><tr><th scope="col" style="width:90px">رقم الصف</th><th scope="col">المشكلة</th></tr></thead>
        <tbody>
          @foreach($result['errors'] as $e)
            <tr><td>{{ $e['row'] }}</td><td>@foreach($e['messages'] as $m)<div>{{ $m }}</div>@endforeach</td></tr>
          @endforeach
        </tbody>
      </table></div></div>
  @endif
@endif

<div class="card card-body mb-3">
  <h2 class="h6">الخطوات</h2>
  <ol class="mb-3">
    <li>نزّل <a href="{{ route('module.template', $key) }}">قالب Excel</a> (فيه أسماء الأعمدة وورقة تعليمات بالقيم المسموحة).</li>
    <li>املأ الصفوف من الصف الثاني. لا تغيّر أسماء الأعمدة. اجعل أعمدة الأرقام الطويلة وأرقام الموبايل <strong>نصاً</strong>.</li>
    <li>ارفع الملف. يمكنك اختيار «فحص فقط» لمعرفة الأخطاء قبل الحفظ.</li>
  </ol>
  @if(! empty($c['import_key']))
    <div class="small text-muted mb-3">إن كان الصف موجوداً بنفس «{{ \App\Support\ModuleSchema::header($c['fields'][$c['import_key']]) }}» فسيتم تحديثه بدلاً من إنشاء صف جديد.</div>
  @endif

  <form method="post" action="{{ route('module.import.store', $key) }}" enctype="multipart/form-data" data-busy="جارٍ المعالجة...">
    @csrf
    <div class="row g-2 align-items-end">
      <div class="col-md-6"><label class="form-label" for="file">ملف Excel (.xlsx)</label><input class="form-control" id="file" type="file" name="file" accept=".xlsx" required></div>
      <div class="col-md-3"><div class="form-check mb-2"><input class="form-check-input" type="checkbox" name="dry_run" value="1" id="dry"><label class="form-check-label" for="dry">فحص فقط (بدون حفظ)</label></div></div>
      <div class="col-md-3"><button class="btn btn-primary w-100"><i class="bi bi-upload" aria-hidden="true"></i> رفع واستيراد</button></div>
    </div>
  </form>
</div>
@endsection
