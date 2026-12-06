<!doctype html>
<html lang="ar" dir="rtl" data-bs-theme="light">
<head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<title>تسجيل الدخول</title>
<script src="{{ asset('js/theme.js') }}?v={{ filemtime(public_path('js/theme.js')) }}"></script>
<link href="{{ asset('css/vendor/bootstrap.rtl.min.css') }}?v={{ filemtime(public_path('css/vendor/bootstrap.rtl.min.css')) }}" rel="stylesheet">
<link href="{{ asset('css/vendor/icons.css') }}?v={{ filemtime(public_path('css/vendor/icons.css')) }}" rel="stylesheet">
<link href="{{ asset('css/theme.css') }}?v={{ filemtime(public_path('css/theme.css')) }}" rel="stylesheet">
<link href="{{ asset('css/app.css') }}?v={{ filemtime(public_path('css/app.css')) }}" rel="stylesheet">
</head>
<body class="login-page d-flex align-items-center justify-content-center min-vh-100">
<main class="w-100 d-flex justify-content-center">
<form method="post" action="{{ route('login') }}" class="card card-body shadow login-card">
  @csrf
  <h1 class="h4 mb-3 text-center">نظام السكرتارية</h1>
  @error('login')<div class="alert alert-danger py-2" role="alert">{{ $message }}</div>@enderror
  <label class="visually-hidden" for="login">رقم الموظف أو البريد الإلكتروني أو رقم الموبايل</label>
  <input class="form-control mb-2" id="login" type="text" name="login" value="{{ old('login') }}" placeholder="رقم الموظف / البريد / الموبايل" autocomplete="username" required autofocus>
  <label class="visually-hidden" for="password">كلمة المرور</label>
  <input class="form-control mb-2" id="password" type="password" name="password" placeholder="كلمة المرور" autocomplete="current-password" required>
  <div class="form-check mb-3"><input class="form-check-input" type="checkbox" name="remember" id="r"><label class="form-check-label" for="r">تذكرني</label></div>
  <button class="btn btn-primary w-100">دخول</button>
</form>
</main>
</body>
</html>
