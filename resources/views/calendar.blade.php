@extends('layout')
@section('title', 'التقويم')
@section('content')
<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
  <h1 class="h4 m-0">التقويم</h1>
  <a class="btn btn-outline-primary btn-sm" href="{{ route('calendar.ics') }}"><i class="bi bi-download" aria-hidden="true"></i> تصدير ICS</a>
</div>
<div class="card card-body"><div id="calendar" data-events-url="{{ route('calendar.events') }}"></div></div>
@endsection
@push('scripts')
<script src="{{ asset('js/calendar.js') }}?v={{ filemtime(public_path('js/calendar.js')) }}"></script>
@endpush
