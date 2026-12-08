<!doctype html>
<html lang="ar" dir="rtl" data-bs-theme="light">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="csrf-token" content="{{ csrf_token() }}">
<title>@yield('title', 'نظام السكرتارية')</title>
<script src="{{ asset('js/theme.js') }}?v={{ filemtime(public_path('js/theme.js')) }}"></script>
<link href="{{ asset('css/vendor/bootstrap.rtl.min.css') }}?v={{ filemtime(public_path('css/vendor/bootstrap.rtl.min.css')) }}" rel="stylesheet">
<link href="{{ asset('css/vendor/icons.css') }}?v={{ filemtime(public_path('css/vendor/icons.css')) }}" rel="stylesheet">
<link href="{{ asset('css/theme.css') }}?v={{ filemtime(public_path('css/theme.css')) }}" rel="stylesheet">
<link href="{{ asset('css/app.css') }}?v={{ filemtime(public_path('css/app.css')) }}" rel="stylesheet">
</head>
<body data-poll-url="{{ route('notifications.poll') }}" data-read-all-url="{{ route('notifications.read-all') }}"
      data-sound="{{ auth()->user()->notify_sound ? 1 : 0 }}" data-visual="{{ auth()->user()->notify_visual ? 1 : 0 }}">
<a class="skip-link" href="#main">تخطي إلى المحتوى</a>

<header class="topbar">
  <button type="button" id="menuToggle" aria-label="فتح القائمة" aria-controls="side" aria-expanded="false"><i class="bi bi-list" aria-hidden="true"></i></button>
  <strong>السكرتارية</strong>
</header>

<div class="app">
  <aside class="side" id="side" aria-label="القائمة الرئيسية">
    <a href="{{ route('dashboard') }}">
      <h5 class="text-white mb-3 d-none d-lg-block"><i class="bi bi-briefcase" aria-hidden="true"></i> السكرتارية</h5>
    </a>
    <nav>
      <a href="{{ route('dashboard') }}" @if(request()->routeIs('dashboard')) class="active" aria-current="page" @endif><i class="bi bi-speedometer2" aria-hidden="true"></i>لوحة التحكم</a>
      @foreach(config('modules') as $key => $m)
        @if(auth()->user()->canAccess($m['perm'] ?? $key))
          @php
            $active = isset($m['route'])
                ? request()->routeIs($m['route']) || (in_array($key, ['documents', 'calendar', 'reports', 'chat']) && request()->routeIs(explode('.', $m['route'])[0].'*'))
                : request()->route('module') === $key;
          @endphp
          <a href="{{ isset($m['route']) ? route($m['route']) : route('module.index', $key) }}" @if($active) class="active" aria-current="page" @endif>
            <i class="bi {{ $m['icon'] }}" aria-hidden="true"></i>{{ $m['label'] }}
            @if($key === 'chat')<span class="badge rounded-pill bg-danger float-start" id="chatBadge" hidden>0</span>@endif
          </a>
        @endif
      @endforeach
    </nav>
    <hr class="border-secondary">
    <div class="text-white-50 small px-2 mb-2">
      {{ auth()->user()->name }} ({{ auth()->user()->employee_number }}) — {{ auth()->user()->role?->label }}
      @if(auth()->user()->department)<br>{{ auth()->user()->department->name }}@endif
    </div>
    <a href="{{ route('profile.notifications') }}"><i class="bi bi-bell" aria-hidden="true"></i>إعدادات الإشعارات</a>
    <a href="{{ route('profile.password') }}"><i class="bi bi-key" aria-hidden="true"></i>تغيير كلمة المرور</a>
    <form method="post" action="{{ route('logout') }}" class="mt-2">@csrf
      <button class="btn btn-sm btn-outline-light w-100"><i class="bi bi-box-arrow-right" aria-hidden="true"></i> تسجيل الخروج</button>
    </form>
  </aside>
  <div class="side-backdrop" id="sideBackdrop"></div>

  <main class="content" id="main" tabindex="-1">
    <div class="util-bar">
      <button type="button" class="btn btn-light btn-sm" id="themeToggle" aria-label="تبديل الوضع الداكن"><i class="bi bi-moon-stars" aria-hidden="true"></i></button>
      <div class="dropdown">
        <button type="button" class="btn btn-light btn-sm position-relative" id="bellBtn" data-bs-toggle="dropdown" data-bs-auto-close="outside" aria-label="الإشعارات" aria-expanded="false">
          <i class="bi bi-bell" aria-hidden="true"></i>
          <span id="bellCount" class="badge rounded-pill bg-danger bell-badge" hidden>0</span>
        </button>
        <div class="dropdown-menu dropdown-menu-end p-0 notif-menu">
          <div id="notifList" class="list-group list-group-flush"><div class="p-3 text-muted small">لا توجد إشعارات</div></div>
          <div class="p-2 border-top d-flex justify-content-between">
            <button type="button" id="readAll" class="btn btn-sm btn-link">تحديد الكل كمقروء</button>
            <a href="{{ route('profile.notifications') }}" class="btn btn-sm btn-link">الإعدادات</a>
          </div>
        </div>
      </div>
    </div>

    @if(session('ok'))<div class="alert alert-success" role="status" data-autohide>{{ session('ok') }}</div>@endif
    @if(session('err'))<div class="alert alert-danger" role="alert">{{ session('err') }}</div>@endif
    @yield('content')
  </main>
</div>

<div class="toast-container position-fixed bottom-0 start-0 p-3" id="toasts" aria-live="polite" aria-atomic="true"></div>

<script src="{{ asset('js/vendor/bootstrap.bundle.min.js') }}?v={{ filemtime(public_path('js/vendor/bootstrap.bundle.min.js')) }}"></script>
<script src="{{ asset('js/core.js') }}?v={{ filemtime(public_path('js/core.js')) }}"></script>
<script src="{{ asset('js/notifications.js') }}?v={{ filemtime(public_path('js/notifications.js')) }}"></script>
@stack('scripts')
</body>
</html>
