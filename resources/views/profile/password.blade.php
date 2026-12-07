@extends('layout')
@section('title', 'تغيير كلمة المرور')
@section('content')
<h1 class="h4 mb-3"><i class="bi bi-key" aria-hidden="true"></i> تغيير كلمة المرور</h1>
@if($errors->any())<div class="alert alert-danger" role="alert">@foreach($errors->all() as $e)<div>{{ $e }}</div>@endforeach</div>@endif
<form method="post" action="{{ route('profile.password.update') }}" class="card card-body">
  @csrf
  <div class="row g-3">
    <div class="col-md-6"><label class="form-label" for="current_password">كلمة المرور الحالية</label>
      <input class="form-control" type="password" id="current_password" name="current_password" required autocomplete="current-password"></div>
    <div class="col-md-6"></div>
    <div class="col-md-6"><label class="form-label" for="password">كلمة المرور الجديدة (8 أحرف على الأقل)</label>
      <input class="form-control" type="password" id="password" name="password" required minlength="8" autocomplete="new-password"></div>
    <div class="col-md-6"><label class="form-label" for="password_confirmation">تأكيد كلمة المرور الجديدة</label>
      <input class="form-control" type="password" id="password_confirmation" name="password_confirmation" required minlength="8" autocomplete="new-password"></div>
  </div>
  <div class="mt-4 d-flex flex-wrap gap-2">
    <button class="btn btn-primary">حفظ كلمة المرور</button>
    <a class="btn btn-light" href="{{ route('dashboard') }}">إلغاء</a>
  </div>
</form>
@endsection
