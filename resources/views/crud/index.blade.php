@extends('layout')
@section('title', $c['label'])
@section('content')
<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
  <h1 class="h4 m-0"><i class="bi {{ $c['icon'] }}" aria-hidden="true"></i> {{ $c['label'] }}@if($key === 'departments') ({{ $rows->total() }})@endif</h1>
  <div class="d-flex flex-wrap gap-2">
    @foreach($c['extra_links'] ?? [] as $l)
      <a href="{{ route($l['route']) }}" class="btn btn-outline-secondary"><i class="bi {{ $l['icon'] }}" aria-hidden="true"></i> {{ $l['label'] }}</a>
    @endforeach
    @if(! empty($c['excel']) && auth()->user()->canDo($key, 'export'))
      <a href="{{ route('module.export', array_merge(['module' => $key], request()->query())) }}" class="btn btn-outline-success"><i class="bi bi-file-export" aria-hidden="true"></i> تصدير Excel</a>
    @endif
    @if(! empty($c['excel']) && auth()->user()->canDo($key, 'import'))
      <a href="{{ route('module.import', $key) }}" class="btn btn-outline-success"><i class="bi bi-file-import" aria-hidden="true"></i> استيراد Excel</a>
    @endif
    @if(! ($c['readonly'] ?? false) && auth()->user()->canDo($key, 'create'))
      <a href="{{ route('module.create', $key) }}" class="btn btn-primary"><i class="bi bi-plus-lg" aria-hidden="true"></i> إضافة</a>
    @endif
  </div>
</div>

@if(! empty($c['filters']))
@php
  $visibleFilters = collect($c['filters'])->reject(fn ($f) => ! empty($f['admin_only']) && ! auth()->user()->isAdmin());
  $mainFilters = $visibleFilters->reject(fn ($f) => ! empty($f['advanced']));
  $advancedFilters = $visibleFilters->filter(fn ($f) => ! empty($f['advanced']));
  $advancedActive = $advancedFilters->keys()->contains(fn ($k) => request()->filled('f_'.$k));
@endphp
<form method="get" class="filters" role="search" aria-label="تصفية">
  <div class="filters-row">
    @if(! empty($c['search']))
      <div class="filter-item"><input class="form-control form-control-sm" id="q" name="q" value="{{ request('q') }}" placeholder="بحث..." aria-label="بحث"></div>
    @endif
    @foreach($mainFilters as $fk => $f)
      @include('crud.filter', ['fk' => $fk, 'f' => $f])
    @endforeach
    <div class="filter-actions">
      <button class="btn btn-sm btn-primary"><i class="bi bi-funnel" aria-hidden="true"></i> تصفية</button>
      @if($advancedFilters->isNotEmpty())
        <button type="button" class="btn btn-sm btn-outline-secondary" data-bs-toggle="collapse" data-bs-target="#advFilters" aria-expanded="{{ $advancedActive ? 'true' : 'false' }}" aria-controls="advFilters">المزيد</button>
      @endif
      @if(request()->hasAny(array_map(fn ($k) => 'f_'.$k, $visibleFilters->keys()->all())) || request()->filled('q'))
        <a class="btn btn-sm btn-link text-decoration-none" href="{{ route('module.index', $key) }}">مسح</a>
      @endif
    </div>
  </div>
  @if($advancedFilters->isNotEmpty())
    <div class="collapse {{ $advancedActive ? 'show' : '' }}" id="advFilters">
      <div class="filters-row filters-advanced">
        @foreach($advancedFilters as $fk => $f)
          @include('crud.filter', ['fk' => $fk, 'f' => $f])
        @endforeach
      </div>
    </div>
  @endif
</form>
@endif

@if(! empty($c['search']) && empty($c['filters']))
<form class="filters" method="get" role="search"><div class="input-group input-group-sm">
  <label class="visually-hidden" for="q">بحث</label>
  <input class="form-control" id="q" name="q" value="{{ request('q') }}" placeholder="بحث...">
  <button class="btn btn-outline-secondary" aria-label="بحث"><i class="bi bi-search" aria-hidden="true"></i></button>
</div></form>
@endif

<div class="card"><div class="table-responsive">
<table class="table table-hover align-middle m-0">
  <thead class="table-light"><tr>
    @foreach($c['columns'] as $col)<th scope="col">{{ $c['fields'][$col]['label'] ?? $col }}</th>@endforeach
    @if(! ($c['readonly'] ?? false) || isset($c['show_route']) || ! empty($c['share']) || ! empty($c['whatsapp']))<th scope="col" class="col-actions"><span class="visually-hidden">إجراءات</span></th>@endif
  </tr></thead>
  <tbody>
  @forelse($rows as $row)
    <tr>
      @foreach($c['columns'] as $col)
        <td>{{ \App\Support\Cell::show($row, $col, $c['fields'][$col] ?? ['type' => 'text']) }}</td>
      @endforeach
      @if(! ($c['readonly'] ?? false) || isset($c['show_route']) || ! empty($c['share']) || ! empty($c['whatsapp']))
      <td class="text-nowrap">
        @if(\App\Support\Share::rowUrl($key, $row, $c))
          <a class="btn btn-sm btn-outline-success" href="{{ \App\Support\Share::rowUrl($key, $row, $c) }}" target="_blank" rel="noopener" aria-label="واتساب"><i class="bi bi-whatsapp" aria-hidden="true"></i></a>
        @endif
        @isset($c['show_route'])
          <a class="btn btn-sm btn-outline-secondary" href="{{ route($c['show_route'], $row->id) }}" aria-label="عرض"><i class="bi bi-eye" aria-hidden="true"></i></a>
        @endisset
        @if(! ($c['readonly'] ?? false) && auth()->user()->canDo($key, 'edit'))
        <a class="btn btn-sm btn-outline-primary" href="{{ route('module.edit', [$key, $row->id]) }}" aria-label="تعديل"><i class="bi bi-pencil" aria-hidden="true"></i></a>
        @endif
        @if(! ($c['readonly'] ?? false) && auth()->user()->canDo($key, 'delete'))
        <form class="d-inline" method="post" action="{{ route('module.destroy', [$key, $row->id]) }}" data-confirm="تأكيد الحذف؟">
          @csrf @method('DELETE')<button class="btn btn-sm btn-outline-danger" aria-label="حذف"><i class="bi bi-trash" aria-hidden="true"></i></button>
        </form>
        @endif
      </td>
      @endif
    </tr>
  @empty
    <tr><td colspan="{{ count($c['columns']) + 1 }}" class="text-center text-muted py-4">لا توجد بيانات</td></tr>
  @endforelse
  </tbody>
</table></div></div>
<div class="mt-3">{{ $rows->links('pagination::bootstrap-5') }}</div>
@endsection
