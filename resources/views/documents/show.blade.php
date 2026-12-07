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

<div class="card mb-3"><div class="card-header">سجل الإصدارات</div>
<div class="table-responsive"><table class="table m-0 align-middle"><thead><tr><th scope="col">الإصدار</th><th scope="col">الملف</th><th scope="col">الحجم</th><th scope="col">رفعه</th><th scope="col">التاريخ</th><th scope="col">ملاحظة</th><th scope="col"><span class="visually-hidden">إجراءات</span></th></tr></thead><tbody>
@foreach($versions as $v)
  <tr>
    <td>v{{ $v->version }}</td><td>{{ $v->original_name }}</td><td>{{ number_format($v->size / 1024, 1) }} KB</td>
    <td>{{ $v->uploader?->name }}</td><td>{{ $v->created_at->format('Y-m-d H:i') }}</td><td>{{ $v->note }}</td>
    <td class="text-nowrap">
      @if($v->mime === 'application/pdf' || str_starts_with((string) $v->mime, 'image/'))
        <a class="btn btn-sm btn-outline-secondary" href="{{ route('documents.show', [$doc, 'v' => $v->id]) }}" aria-label="معاينة"><i class="bi bi-eye" aria-hidden="true"></i></a>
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
