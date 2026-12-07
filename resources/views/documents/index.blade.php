@extends('layout')
@section('title', 'المستندات')
@section('content')
<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
  <h1 class="h4 m-0"><i class="bi bi-folder2-open" aria-hidden="true"></i> المستندات</h1>
  <a href="{{ route('documents.create') }}" class="btn btn-primary"><i class="bi bi-upload" aria-hidden="true"></i> رفع مستند</a>
</div>
<form class="row g-2 mb-3" method="get" role="search">
  <div class="col-md-6"><label class="visually-hidden" for="q">بحث</label>
    <input class="form-control" id="q" name="q" value="{{ request('q') }}" placeholder="بحث في العنوان والوصف واسم الملف ومحتواه"></div>
  <div class="col-md-4"><label class="visually-hidden" for="cat">التصنيف</label>
    <select class="form-select" id="cat" name="category"><option value="">كل التصنيفات</option>
    @foreach($categories as $cat)<option value="{{ $cat->id }}" @selected(request('category') == $cat->id)>{{ $cat->name }}</option>@endforeach</select></div>
  <div class="col-md-2"><button class="btn btn-outline-secondary w-100">تصفية</button></div>
</form>
<div class="card"><div class="table-responsive"><table class="table table-hover align-middle m-0">
  <thead class="table-light"><tr><th scope="col">العنوان</th><th scope="col">التصنيف</th><th scope="col">الصلاحية</th><th scope="col">المالك</th><th scope="col">الإصدارات</th><th scope="col">آخر تحديث</th></tr></thead>
  <tbody>
  @forelse($docs as $d)
    <tr>
      <td><a href="{{ route('documents.show', $d) }}">{{ $d->title }}</a></td>
      <td>{{ $d->category?->name ?? '—' }}</td>
      <td>{{ ['public' => 'عام', 'restricted' => 'مقيّد', 'private' => 'خاص'][$d->access] }}</td>
      <td>{{ $d->owner?->name }}</td>
      <td>v{{ $d->versions_max_version }}</td>
      <td>{{ $d->updated_at->format('Y-m-d H:i') }}</td>
    </tr>
  @empty <tr><td colspan="6" class="text-center text-muted py-4">لا توجد مستندات</td></tr> @endforelse
  </tbody></table></div></div>
<div class="mt-3">{{ $docs->links('pagination::bootstrap-5') }}</div>
@endsection
