@extends('layout')
@section('title', $sector->name)
@section('content')
<div class="d-flex flex-wrap justify-content-between align-items-start gap-2 mb-3">
  <div>
    <h1 class="h4 m-0"><i class="bi bi-diagram-2" aria-hidden="true"></i> {{ $sector->name }} <small class="text-muted">({{ $sector->code }})</small></h1>
    @if($sector->description)<p class="text-muted mt-2 mb-0">{{ $sector->description }}</p>@endif
  </div>
  <a class="btn btn-outline-secondary btn-sm" href="{{ route('module.index', 'sectors') }}">كل القطاعات</a>
</div>

<h2 class="h6">الإدارات المرتبطة ({{ $sector->departments->count() }})</h2>
<div class="card"><div class="table-responsive">
<table class="table table-hover align-middle m-0">
  <thead class="table-light"><tr><th scope="col">الإدارة</th><th scope="col">المبنى</th><th scope="col">الدور</th><th scope="col">الغرفة</th><th scope="col"><span class="visually-hidden">إجراءات</span></th></tr></thead>
  <tbody>
  @forelse($sector->departments as $d)
    <tr>
      <td>{{ $d->name }}</td><td>{{ $d->building ?? '—' }}</td><td>{{ $d->floor ?? '—' }}</td><td>{{ $d->room ?? '—' }}</td>
      <td class="text-nowrap">
        @if(auth()->user()->canDo('departments', 'edit'))
        <a class="btn btn-sm btn-outline-primary" href="{{ route('module.edit', ['departments', $d->id]) }}" aria-label="تعديل"><i class="bi bi-pencil" aria-hidden="true"></i></a>
        @endif
      </td>
    </tr>
  @empty
    <tr><td colspan="5" class="text-center text-muted py-4">لا توجد إدارات مرتبطة بهذا القطاع بعد — اربط إدارة من صفحة الإدارات (تعديل ← القطاع).</td></tr>
  @endforelse
  </tbody>
</table></div></div>
@endsection
