@extends('layout')
@section('title', 'لوحة التحكم')
@section('content')
<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4">
  <h1 class="h4 m-0">مرحباً {{ auth()->user()->name }}</h1>
  <span class="text-muted small">{{ \App\Support\ArDate::full(now()) }}</span>
</div>

<div class="row g-3">
  <div class="col-lg-7">@include('partials.upcoming', ['upcoming' => $upcoming])</div>

  <div class="col-lg-5"><div class="card h-100"><div class="card-header"><i class="bi bi-check2-square" aria-hidden="true"></i> مهامي المفتوحة</div>
    <ul class="list-group list-group-flush">
      @forelse($tasks as $t)
        <li class="list-group-item d-flex justify-content-between align-items-start gap-2">
          <div>
            <a href="{{ route('tasks.show', $t) }}" class="fw-semibold text-decoration-none">{{ $t->title }}</a>
            <div class="small {{ $t->due_date && $t->due_date->isPast() ? 'text-danger' : 'text-muted' }}">{{ $t->due_date?->format('Y-m-d') ?? 'بدون موعد' }}</div>
          </div>
          <a class="btn btn-sm btn-outline-success" href="{{ \App\Support\Share::url(\App\Support\Share::task($t)) }}" target="_blank" rel="noopener" aria-label="مشاركة عبر واتساب"><i class="bi bi-whatsapp" aria-hidden="true"></i></a>
        </li>
      @empty <li class="list-group-item text-muted">لا توجد مهام</li> @endforelse
    </ul></div></div>
</div>
@endsection
