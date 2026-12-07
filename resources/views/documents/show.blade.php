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

@if($current && ($current->mime === 'application/pdf' || str_starts_with((string) $current->mime, 'image/')))
<div class="card mb-3"><div class="card-header">معاينة — v{{ $current->version }} ({{ $current->original_name }})</div>
  @if($current->mime === 'application/pdf')
    <iframe class="doc-preview" src="{{ route('documents.preview', [$doc, $current]) }}" title="معاينة المستند"></iframe>
  @else
    <img class="img-fluid" src="{{ route('documents.preview', [$doc, $current]) }}" alt="{{ $current->original_name }}">
  @endif
</div>
@endif

{{-- محتوى المستند: النص المستخرج من الملف، يُقرأ داخل المتصفح بدون تنزيل --}}
@if($current)
<div class="card mb-3"><div class="card-header">محتوى المستند — v{{ $current->version }} ({{ $current->original_name }})</div>
  <div class="card-body">
  @if(!empty($current->content_text))
    @php $docText = $current->content_text; $docTextLong = mb_strlen($docText) > 50000; @endphp
    <div style="white-space: pre-wrap; max-height: 480px; overflow-y: auto;">{{ $docTextLong ? mb_substr($docText, 0, 50000) : $docText }}</div>
    @if($docTextLong)<div class="text-muted small mt-2">تم عرض أول 50,000 حرف من النص المستخرج — نزّل الملف لقراءة باقي المحتوى.</div>@endif
    <div class="text-muted small mt-2">نص مستخرج من الملف — التنسيق الأصلي (الخطوط والجداول) غير محفوظ.</div>
  @elseif(in_array(strtolower(pathinfo($current->original_name, PATHINFO_EXTENSION)), ['txt', 'csv', 'md', 'json', 'log', 'xml', 'html', 'htm', 'docx', 'xlsx', 'pdf']))
    <p class="text-muted mb-0">محتوى الملف قيد الاستخراج أو تعذّر استخراجه — حدّث الصفحة بعد لحظات، أو نزّل الملف لعرضه.</p>
  @else
    <p class="text-muted mb-0">هذا النوع من الملفات لا يمكن عرض محتواه داخل المتصفح — نزّل الملف من سجل الإصدارات لعرضه.</p>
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
      @php $vExt = strtolower(pathinfo($v->original_name, PATHINFO_EXTENSION)); $vViewable = $v->mime === 'application/pdf' || str_starts_with((string) $v->mime, 'image/') || !empty($v->content_text) || in_array($vExt, ['txt', 'csv', 'md', 'json', 'log', 'xml', 'html', 'htm', 'docx', 'xlsx']); @endphp
      @if($vViewable)
        <a class="btn btn-sm btn-outline-secondary" href="{{ route('documents.show', [$doc, 'v' => $v->id]) }}" aria-label="عرض المحتوى"><i class="bi bi-eye" aria-hidden="true"></i></a>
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
