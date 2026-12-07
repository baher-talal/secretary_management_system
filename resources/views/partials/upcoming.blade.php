{{-- Upcoming appointments grouped by day. Expects $upcoming: Collection keyed by Y-m-d. --}}
<div class="card h-100 upcoming">
  <div class="card-header d-flex justify-content-between align-items-center">
    <span><i class="bi bi-calendar-event" aria-hidden="true"></i> المواعيد القادمة</span>
    <a class="small" href="{{ route('module.index', 'appointments') }}">عرض الكل</a>
  </div>

  @forelse($upcoming as $date => $items)
    @php $day = \Carbon\Carbon::parse($date); @endphp
    <div class="upcoming-day {{ $day->isToday() ? 'is-today' : '' }}">
      <div class="upcoming-day-title">
        <strong>{{ \App\Support\ArDate::day($day) }}</strong>
        @if(! $day->isToday() && ! $day->isTomorrow())<span class="text-muted small">{{ $day->format('Y-m-d') }}</span>@endif
        <span class="badge text-bg-secondary rounded-pill">{{ $items->count() }}</span>
      </div>

      @foreach($items as $a)
        @php
          $ongoing = $a->starts_at->isPast();
          $soon = ! $ongoing && now()->diffInMinutes($a->starts_at, false) <= 60;
        @endphp
        <div class="upcoming-item {{ $ongoing ? 'is-ongoing' : '' }}">
          <div class="upcoming-time">
            <span class="fw-bold">{{ $a->starts_at->format('H:i') }}</span>
            <span class="text-muted small">{{ $a->ends_at->format('H:i') }}</span>
          </div>
          <div class="upcoming-body">
            <div class="d-flex flex-wrap align-items-center gap-2">
              <span class="fw-semibold">{{ $a->title }}</span>
              @if($ongoing)
                <span class="badge text-bg-success">جارٍ الآن</span>
              @elseif($soon)
                <span class="badge text-bg-warning">{{ \App\Support\ArDate::until($a->starts_at) }}</span>
              @else
                <span class="badge text-bg-light border">{{ \App\Support\ArDate::until($a->starts_at) }}</span>
              @endif
            </div>
            <div class="small text-muted d-flex flex-wrap gap-3 mt-1">
              @if($a->location)<span><i class="bi bi-geo-alt" aria-hidden="true"></i> {{ $a->location }}</span>@endif
              @if($a->user)<span><i class="bi bi-person" aria-hidden="true"></i> {{ $a->user->name }}</span>@endif
            </div>
          </div>
          <div class="upcoming-actions">
            <a class="btn btn-sm btn-outline-success" href="{{ \App\Support\Share::url(\App\Support\Share::appointment($a)) }}" target="_blank" rel="noopener" aria-label="مشاركة عبر واتساب"><i class="bi bi-whatsapp" aria-hidden="true"></i></a>
            @if(auth()->user()->canDo('appointments', 'edit'))
              <a class="btn btn-sm btn-outline-primary" href="{{ route('module.edit', ['appointments', $a->id]) }}" aria-label="تعديل"><i class="bi bi-pencil" aria-hidden="true"></i></a>
            @endif
          </div>
        </div>
      @endforeach
    </div>
  @empty
    <div class="card-body text-center text-muted py-5">
      <i class="bi bi-calendar-check fs-1 d-block mb-2" aria-hidden="true"></i>
      لا توجد مواعيد خلال الأسبوعين القادمين
    </div>
  @endforelse
</div>
