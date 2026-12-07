@extends('layout')
@section('title', $task->title)
@section('content')
<div class="d-flex flex-wrap justify-content-between align-items-start gap-2 mb-3">
  <div>
    <h1 class="h4">{{ $task->title }}</h1>
    <div class="text-muted small">
      المكلّف: {{ $task->assignee?->name }} — أنشأها: {{ $task->creator?->name ?? '—' }}
      @if($task->due_date) — الاستحقاق: {{ $task->due_date->format('Y-m-d') }}@endif
      @if($task->recurrence !== 'none') — تتكرر: {{ ['daily' => 'يومياً', 'weekly' => 'أسبوعياً', 'monthly' => 'شهرياً'][$task->recurrence] }}@endif
    </div>
  </div>
  <div class="d-flex gap-2">
    <form method="post" action="{{ route('tasks.move', $task) }}">@csrf
      <label class="visually-hidden" for="st">الحالة</label>
      <select class="form-select" id="st" name="status" data-autosubmit>
        @foreach(['todo' => 'للتنفيذ', 'in_progress' => 'جارية', 'done' => 'مكتملة'] as $k => $l)<option value="{{ $k }}" @selected($task->status === $k)>{{ $l }}</option>@endforeach
      </select>
    </form>
    <a class="btn btn-outline-success" href="{{ \App\Support\Share::url(\App\Support\Share::task($task)) }}" target="_blank" rel="noopener"><i class="bi bi-whatsapp" aria-hidden="true"></i> مشاركة</a>
    @if($task->assignee && \App\Support\Phone::whatsapp($task->assignee->phone))
      <a class="btn btn-outline-success" href="{{ \App\Support\Share::url(\App\Support\Share::task($task), $task->assignee->phone) }}" target="_blank" rel="noopener"><i class="bi bi-whatsapp" aria-hidden="true"></i> للمكلّف</a>
    @endif
    <a class="btn btn-outline-primary" href="{{ route('module.edit', ['tasks', $task->id]) }}"><i class="bi bi-pencil" aria-hidden="true"></i> تعديل</a>
  </div>
</div>

@if($errors->any())<div class="alert alert-danger" role="alert">@foreach($errors->all() as $e)<div>{{ $e }}</div>@endforeach</div>@endif
@if($task->description)<div class="card card-body mb-3">{{ $task->description }}</div>@endif

<div class="row g-3">
  <div class="col-lg-6">
    <div class="card h-100"><div class="card-header">المهام الفرعية ({{ $task->children->where('status', 'done')->count() }}/{{ $task->children->count() }})</div>
      <ul class="list-group list-group-flush">
        @foreach($task->children as $s)
          <li class="list-group-item d-flex align-items-center gap-2">
            <form method="post" action="{{ route('tasks.subtasks.toggle', $s) }}">@csrf @method('PATCH')
              <button class="btn btn-sm {{ $s->status === 'done' ? 'btn-success' : 'btn-outline-secondary' }}" aria-label="تبديل الحالة"><i class="bi bi-check2" aria-hidden="true"></i></button>
            </form>
            <span class="{{ $s->status === 'done' ? 'text-decoration-line-through text-muted' : '' }}">{{ $s->title }}</span>
          </li>
        @endforeach
        <li class="list-group-item">
          <form method="post" action="{{ route('tasks.subtasks.store', $task) }}" class="d-flex gap-2">@csrf
            <label class="visually-hidden" for="sub">مهمة فرعية</label>
            <input class="form-control" id="sub" name="title" placeholder="مهمة فرعية جديدة" required>
            <button class="btn btn-primary">إضافة</button>
          </form>
        </li>
      </ul></div>
  </div>

  <div class="col-lg-6">
    <div class="card h-100"><div class="card-header">المرفقات</div>
      <ul class="list-group list-group-flush">
        @foreach($task->attachments as $a)
          <li class="list-group-item d-flex justify-content-between align-items-center gap-2">
            <a href="{{ route('tasks.attachments.download', $a) }}" class="text-break">{{ $a->original_name }}</a>
            <span class="text-nowrap small text-muted">{{ number_format($a->size / 1024, 1) }} KB — {{ $a->user?->name }}
              <form class="d-inline" method="post" action="{{ route('tasks.attachments.destroy', $a) }}" data-confirm="حذف المرفق؟">@csrf @method('DELETE')
                <button class="btn btn-sm btn-outline-danger" aria-label="حذف المرفق"><i class="bi bi-trash" aria-hidden="true"></i></button></form></span>
          </li>
        @endforeach
        <li class="list-group-item">
          <form method="post" action="{{ route('tasks.attachments.store', $task) }}" enctype="multipart/form-data" class="d-flex gap-2">@csrf
            <label class="visually-hidden" for="att">ملف</label>
            <input class="form-control" id="att" type="file" name="file" required>
            <button class="btn btn-primary">رفع</button>
          </form>
        </li>
      </ul></div>
  </div>

  <div class="col-12">
    <div class="card"><div class="card-header">التعليقات</div>
      <div class="card-body">
        <form method="post" action="{{ route('tasks.comments.store', $task) }}" class="mb-3">@csrf
          <label class="visually-hidden" for="cm">تعليق</label>
          <textarea class="form-control mb-2" id="cm" name="body" rows="2" placeholder="اكتب تعليقاً..." required></textarea>
          <button class="btn btn-primary btn-sm">إضافة تعليق</button>
        </form>
        @forelse($task->comments as $c)
          <div class="border-bottom py-2"><strong>{{ $c->user?->name }}</strong> <span class="small text-muted">{{ $c->created_at->diffForHumans() }}</span><div>{{ $c->body }}</div></div>
        @empty <div class="text-muted">لا توجد تعليقات</div> @endforelse
      </div></div>
  </div>
</div>
@endsection
