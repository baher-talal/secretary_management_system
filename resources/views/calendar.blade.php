@extends('layout')
@section('title', 'التقويم')
@section('content')
<div class="mb-3">
  <h1 class="h4 m-0">التقويم</h1>
</div>
<div class="card card-body"><div id="calendar" data-events-url="{{ route('calendar.events') }}"></div></div>
@endsection
@push('scripts')
<script src="{{ asset('js/calendar.js') }}?v={{ filemtime(public_path('js/calendar.js')) }}"></script>
@endpush
