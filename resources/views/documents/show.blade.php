@extends('layout')
@section('title', $doc->title)
@section('content')
<div class="d-flex flex-wrap justify-content-between align-items-start gap-2 mb-3">
  <div>
    <h1 class="h4">{{ $doc->title }}</h1>
    <div class="text-muted small">{{ $doc->category?->name ?? 'بدون تصنيف' }} — المالك: {{ $doc->owner?->name }}</div>
    @if($doc->description)<p class="mt-2">{{ $doc->description }}</p>@endif
  </div>
  <div class="d-flex flex-wrap gap-2">
    <a class="btn btn-outline-success btn-sm" href="{{ \App\Support\Share::url(\App\Support\Share::document($doc, $current)) }}" target="_blank" rel="noopener"><i class="bi bi-whatsapp" aria-hidden="true"></i> مشاركة</a>
    @if(auth()->user()->isAdmin() || $doc->owner_id === auth()->id())
    <a class="btn btn-outline-primary btn-sm" href="{{ route('documents.edit', $doc) }}"><i class="bi bi-pencil" aria-hidden="true"></i> تعديل</a>
    <form method="post" action="{{ route('documents.destroy', $doc) }}" data-confirm="حذف المستند وكل نسخه؟">@csrf @method('DELETE')
      <button class="btn btn-outline-danger btn-sm"><i class="bi bi-trash" aria-hidden="true"></i> حذف</button></form>
    @endif
  </div>
</div>

@if($errors->any())<div class="alert alert-danger" role="alert">@foreach($errors->all() as $e)<div>{{ $e }}</div>@endforeach</div>@endif

{{-- عارض المستندات: يفتح الملف داخل المتصفح بدون تنزيل (Excel / Word / PDF / صور / نصوص) --}}
@if($current)
@php
  $vExt = strtolower(pathinfo($current->original_name, PATHINFO_EXTENSION));
  $vKind = $current->mime === 'application/pdf' ? 'pdf'
    : (str_starts_with((string) $current->mime, 'image/') ? 'image'
    : (in_array($vExt, ['xlsx', 'xls', 'csv']) ? 'sheet'
    : ($vExt === 'docx' ? 'word'
    : (in_array($vExt, ['txt', 'md', 'json', 'log', 'xml', 'html', 'htm']) ? 'text' : 'other'))));
@endphp
<div class="card mb-3"><div class="card-header">عرض المستند — v{{ $current->version }} ({{ $current->original_name }})</div>
  <div class="card-body">
  @if($vKind === 'pdf')
    <iframe class="doc-preview" src="{{ route('documents.preview', [$doc, $current]) }}" title="معاينة المستند"></iframe>
  @elseif($vKind === 'image')
    <img class="img-fluid" src="{{ route('documents.preview', [$doc, $current]) }}" alt="{{ $current->original_name }}">
  @elseif($vKind === 'sheet' || $vKind === 'word' || $vKind === 'text')
    <div id="doc-viewer"><div class="text-muted">جاري فتح المستند…</div></div>
  @else
    <p class="text-muted mb-0">هذا النوع من الملفات لا يمكن عرضه داخل المتصفح — نزّل الملف من سجل الإصدارات لعرضه.</p>
  @endif
  </div>
</div>
@endif

<div class="card mb-3"><div class="card-header">سجل الإصدارات</div>
<div class="table-responsive"><table class="table m-0 align-middle"><thead><tr><th scope="col">الإصدار</th><th scope="col">الملف</th><th scope="col">الحجم</th><th scope="col">رفعه</th><th scope="col">التاريخ</th><th scope="col">ملاحظة</th><th scope="col"><span class="visually-hidden">إجراءات</span></th></tr></thead><tbody>
@foreach($versions as $v)
  <tr>
    <td>v{{ $v->version }}</td><td>{{ $v->original_name }}</td><td>{{ number_format($v->size / 1024, 1) }} KB</td>
    <td>{{ $v->uploader?->name }}</td><td>{{ $v->created_at->format('Y-m-d H:i') }}</td><td>{{ $v->note }}</td>
    <td class="text-nowrap">
      @php $vExt = strtolower(pathinfo($v->original_name, PATHINFO_EXTENSION)); $vViewable = $v->mime === 'application/pdf' || str_starts_with((string) $v->mime, 'image/') || in_array($vExt, ['xlsx', 'xls', 'docx', 'csv', 'txt', 'md', 'json', 'log', 'xml', 'html', 'htm']); @endphp
      @if($vViewable)
        <a class="btn btn-sm btn-outline-secondary" href="{{ route('documents.show', [$doc, 'v' => $v->id]) }}" aria-label="عرض المستند"><i class="bi bi-eye" aria-hidden="true"></i></a>
      @endif
      <a class="btn btn-sm btn-outline-primary" href="{{ route('documents.download', [$doc, $v]) }}" aria-label="تنزيل"><i class="bi bi-download" aria-hidden="true"></i></a>
    </td>
  </tr>
@endforeach
</tbody></table></div></div>

<form method="post" action="{{ route('documents.versions.store', $doc) }}" enctype="multipart/form-data" class="card card-body">
  @csrf
  <h2 class="h6">رفع إصدار جديد</h2>
  <div class="row g-2">
    <div class="col-md-5"><label class="visually-hidden" for="file">الملف</label><input class="form-control" id="file" type="file" name="file" required></div>
    <div class="col-md-5"><label class="visually-hidden" for="note">ملاحظة</label><input class="form-control" id="note" name="note" placeholder="ملاحظة عن التعديل (اختياري)"></div>
    <div class="col-md-2"><button class="btn btn-primary w-100">رفع</button></div>
  </div>
</form>
@endsection

@push('scripts')
@php
  $wExt = $current ? strtolower(pathinfo($current->original_name, PATHINFO_EXTENSION)) : '';
  $wKind = !$current ? 'none' : (in_array($wExt, ['xlsx', 'xls', 'csv']) ? 'sheet' : ($wExt === 'docx' ? 'word' : (in_array($wExt, ['txt', 'md', 'json', 'log', 'xml', 'html', 'htm']) ? 'text' : 'none')));
@endphp
@if($wKind === 'sheet')
<script src="{{ asset('js/vendor/xlsx.full.min.js') }}?v={{ filemtime(public_path('js/vendor/xlsx.full.min.js')) }}"></script>
<script>
(function () {
  var box = document.getElementById('doc-viewer');
  if (!box) return;
  fetch(@json(route('documents.preview', [$doc, $current])), {credentials: 'same-origin'})
    .then(function (r) { if (!r.ok) throw new Error('load'); return r.arrayBuffer(); })
    .then(function (buf) {
      var wb = XLSX.read(buf, {type: 'array'});
      if (!wb.SheetNames.length) { box.innerHTML = '<p class="text-muted mb-0">الملف فارغ.</p>'; return; }
      var tabs = document.createElement('div');
      tabs.className = 'doc-sheet-tabs';
      var body = document.createElement('div');
      body.className = 'table-responsive doc-sheet-wrap';
      box.innerHTML = '';
      box.appendChild(tabs);
      box.appendChild(body);
      function show(name) {
        var tmp = document.createElement('div');
        tmp.innerHTML = XLSX.utils.sheet_to_html(wb.Sheets[name]);
        var table = tmp.querySelector('table');
        body.innerHTML = '';
        if (table) { table.className = 'table table-bordered table-sm doc-sheet'; body.appendChild(table); }
        tabs.querySelectorAll('button').forEach(function (b) { b.classList.toggle('active', b.textContent === name); });
      }
      wb.SheetNames.forEach(function (name, i) {
        var b = document.createElement('button');
        b.type = 'button'; b.className = 'btn btn-sm btn-outline-secondary'; b.textContent = name;
        b.addEventListener('click', function () { show(name); });
        tabs.appendChild(b);
        if (i === 0) show(name);
      });
    })
    .catch(function () { box.innerHTML = '<p class="text-muted mb-0">تعذّر فتح الملف داخل المتصفح — جرّب تنزيله من سجل الإصدارات.</p>'; });
})();
</script>
@elseif($wKind === 'word')
<script src="{{ asset('js/vendor/mammoth.browser.min.js') }}?v={{ filemtime(public_path('js/vendor/mammoth.browser.min.js')) }}"></script>
<script>
(function () {
  var box = document.getElementById('doc-viewer');
  if (!box) return;
  fetch(@json(route('documents.preview', [$doc, $current])), {credentials: 'same-origin'})
    .then(function (r) { if (!r.ok) throw new Error('load'); return r.arrayBuffer(); })
    .then(function (buf) { return mammoth.convertToHtml({arrayBuffer: buf}); })
    .then(function (res) {
      box.innerHTML = '';
      var div = document.createElement('div');
      div.className = 'doc-word';
      div.innerHTML = res.value || '<p class="text-muted mb-0">المستند فارغ.</p>';
      box.appendChild(div);
    })
    .catch(function () { box.innerHTML = '<p class="text-muted mb-0">تعذّر فتح الملف داخل المتصفح — جرّب تنزيله من سجل الإصدارات.</p>'; });
})();
</script>
@elseif($wKind === 'text')
<script>
(function () {
  var box = document.getElementById('doc-viewer');
  if (!box) return;
  fetch(@json(route('documents.preview', [$doc, $current])), {credentials: 'same-origin'})
    .then(function (r) { if (!r.ok) throw new Error('load'); return r.text(); })
    .then(function (t) {
      box.innerHTML = '';
      var pre = document.createElement('pre');
      pre.className = 'doc-text';
      pre.textContent = t;
      box.appendChild(pre);
    })
    .catch(function () { box.innerHTML = '<p class="text-muted mb-0">تعذّر فتح الملف داخل المتصفح — جرّب تنزيله من سجل الإصدارات.</p>'; });
})();
</script>
@endif
@endpush
