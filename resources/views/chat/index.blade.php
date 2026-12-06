@extends('layout')
@section('title', 'الشات')
@section('content')
<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
  <h1 class="h4 m-0"><i class="bi bi-chat-dots" aria-hidden="true"></i> شات {{ $department->name }}</h1>
  @if($departments->isNotEmpty())
    <form method="get"><label class="visually-hidden" for="dept">الإدارة</label>
      <select class="form-select" id="dept" name="department" data-autosubmit>
        @foreach($departments as $d)<option value="{{ $d->id }}" @selected($d->id === $department->id)>{{ $d->name }}</option>@endforeach
      </select></form>
  @endif
</div>

<div class="chat card" id="chat"
     data-poll-url="{{ route('chat.poll') }}" data-send-url="{{ route('chat.send') }}"
     data-delete-url="{{ url('/chat/messages') }}" data-department="{{ $department->id }}"
     data-peer="{{ $peer }}" data-can-send="{{ $canSend ? 1 : 0 }}">
  <aside class="chat-list" aria-label="المحادثات">
    <div class="p-2 border-bottom">
      <label class="visually-hidden" for="chatSearch">بحث عن زميل</label>
      <input class="form-control form-control-sm" id="chatSearch" type="search" placeholder="بحث عن زميل...">
    </div>
    <button type="button" class="chat-conv" data-peer="0" data-title="مجموعة {{ $department->name }}">
      <span class="chat-avatar bg-primary text-white"><i class="bi bi-people-fill" aria-hidden="true"></i></span>
      <span class="chat-conv-name">مجموعة {{ $department->name }}</span>
      <span class="badge rounded-pill bg-danger chat-unread" hidden>0</span>
    </button>
    @foreach($members as $m)
      <button type="button" class="chat-conv" data-peer="{{ $m->id }}" data-title="{{ $m->name }}" data-search="{{ $m->name }} {{ $m->employee_number }}">
        <span class="chat-avatar">{{ mb_substr($m->name, 0, 1) }}</span>
        <span class="chat-conv-name">{{ $m->name }}<small class="d-block text-muted">{{ $m->employee_number }}</small></span>
        <span class="badge rounded-pill bg-danger chat-unread" hidden>0</span>
      </button>
    @endforeach
  </aside>

  <section class="chat-main">
    <header class="chat-header d-flex align-items-center gap-2">
      <button type="button" class="btn btn-sm btn-light d-md-none" id="chatBack" aria-label="رجوع للمحادثات"><i class="bi bi-arrow-right" aria-hidden="true"></i></button>
      <strong id="chatTitle">مجموعة {{ $department->name }}</strong>
    </header>
    <div class="chat-messages" id="chatMessages" aria-live="polite"></div>
    @if($canSend)
      <form class="chat-form" id="chatForm" autocomplete="off">
        <label class="visually-hidden" for="chatBody">اكتب رسالة</label>
        <textarea class="form-control" id="chatBody" rows="1" maxlength="2000" placeholder="اكتب رسالة... (Enter للإرسال، Shift+Enter لسطر جديد)" required></textarea>
        <button class="btn btn-primary" aria-label="إرسال"><i class="bi bi-send" aria-hidden="true"></i></button>
      </form>
    @else
      <div class="p-3 text-center text-muted border-top">لا تملك صلاحية إرسال الرسائل</div>
    @endif
  </section>
</div>
@endsection
@push('scripts')
<script src="{{ asset('js/chat.js') }}?v={{ filemtime(public_path('js/chat.js')) }}"></script>
@endpush
