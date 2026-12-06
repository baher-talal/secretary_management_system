@extends('layout')
@section('title', 'لوحة المهام')
@section('content')
<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
  <h1 class="h4 m-0"><i class="bi bi-kanban" aria-hidden="true"></i> لوحة المهام</h1>
  <a href="{{ route('module.create', 'tasks') }}" class="btn btn-primary"><i class="bi bi-plus-lg" aria-hidden="true"></i> مهمة جديدة</a>
</div>

@if($templates->isNotEmpty())
<form method="post" action="{{ route('tasks.from-template') }}" class="card card-body mb-3">
  @csrf
  <div class="row g-2 align-items-end">
    <div class="col-md-3"><label class="form-label" for="tpl">إنشاء من قالب</label>
      <select class="form-select" id="tpl" name="template_id">@foreach($templates as $t)<option value="{{ $t->id }}">{{ $t->title }}</option>@endforeach</select></div>
    <div class="col-md-3"><label class="form-label" for="tpl_user">المكلّف</label>
      <select class="form-select" id="tpl_user" name="assigned_to">@foreach($users as $u)<option value="{{ $u->id }}" @selected($u->id === auth()->id())>{{ $u->name }}</option>@endforeach</select></div>
    <div class="col-md-3"><label class="form-label" for="tpl_due">تاريخ الاستحقاق</label><input class="form-control" id="tpl_due" type="date" name="due_date"></div>
    <div class="col-md-3"><button class="btn btn-outline-primary w-100">إنشاء</button></div>
  </div>
</form>
@endif

<div class="row g-3 kanban">
@foreach($columns as $status => $label)
  <div class="col-lg-4">
    <div class="kanban-col card h-100" data-status="{{ $status }}">
      <div class="card-header d-flex justify-content-between"><span>{{ $label }}</span><span class="badge text-bg-secondary" data-count>{{ ($tasks[$status] ?? collect())->count() }}</span></div>
      <div class="card-body kanban-body">
        @foreach($tasks[$status] ?? [] as $t)
          <div class="kanban-card card card-body p-2 mb-2" draggable="true" data-id="{{ $t->id }}" data-move-url="{{ route('tasks.move', $t) }}">
            <a href="{{ route('tasks.show', $t) }}" class="fw-semibold text-decoration-none">{{ $t->title }}</a>
            <div class="small text-muted d-flex flex-wrap gap-2 mt-1">
              <span><i class="bi bi-person" aria-hidden="true"></i> {{ $t->assignee?->name }}</span>
              @if($t->due_date)<span class="{{ $t->status !== 'done' && $t->due_date->isPast() ? 'text-danger' : '' }}"><i class="bi bi-calendar" aria-hidden="true"></i> {{ $t->due_date->format('m-d') }}</span>@endif
              @if($t->children_count)<span><i class="bi bi-list-check" aria-hidden="true"></i> {{ $t->children_count }}</span>@endif
              @if($t->recurrence !== 'none')<span><i class="bi bi-arrow-repeat" aria-hidden="true"></i></span>@endif
            </div>
            {{-- works on touch screens where drag & drop is not available --}}
            <form method="post" action="{{ route('tasks.move', $t) }}" class="mt-2">@csrf
              <label class="visually-hidden" for="mv{{ $t->id }}">نقل المهمة</label>
              <select class="form-select form-select-sm" id="mv{{ $t->id }}" name="status" data-autosubmit>
                @foreach($columns as $k => $l)<option value="{{ $k }}" @selected($k === $t->status)>{{ $l }}</option>@endforeach
              </select>
            </form>
          </div>
        @endforeach
      </div>
    </div>
  </div>
@endforeach
</div>
@endsection
@push('scripts')
<script src="{{ asset('js/kanban.js') }}?v={{ filemtime(public_path('js/kanban.js')) }}"></script>
@endpush
