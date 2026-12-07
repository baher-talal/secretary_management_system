@extends('layout')
@section('title', 'إعدادات الإشعارات')
@section('content')
<h1 class="h4 mb-3"><i class="bi bi-bell" aria-hidden="true"></i> إعدادات الإشعارات</h1>
@php($u = auth()->user())
<form method="post" action="{{ route('profile.notifications.update') }}" class="card card-body">
  @csrf @method('PUT')
  <fieldset class="mb-3"><legend class="h6">طريقة التنبيه</legend>
    <div class="form-check form-switch"><input type="hidden" name="notify_visual" value="0"><input class="form-check-input" type="checkbox" role="switch" name="notify_visual" value="1" id="n1" @checked($u->notify_visual)><label class="form-check-label" for="n1">تنبيه مرئي (إشعار منبثق على الشاشة)</label></div>
    <div class="form-check form-switch"><input type="hidden" name="notify_sound" value="0"><input class="form-check-input" type="checkbox" role="switch" name="notify_sound" value="1" id="n2" @checked($u->notify_sound)><label class="form-check-label" for="n2">تنبيه صوتي</label></div>
  </fieldset>
  <fieldset class="mb-3"><legend class="h6">أنواع الإشعارات</legend>
    <div class="form-check form-switch"><input type="hidden" name="notify_appointments" value="0"><input class="form-check-input" type="checkbox" role="switch" name="notify_appointments" value="1" id="n4" @checked($u->notify_appointments)><label class="form-check-label" for="n4">المواعيد والتذكيرات</label></div>
    <div class="form-check form-switch"><input type="hidden" name="notify_tasks" value="0"><input class="form-check-input" type="checkbox" role="switch" name="notify_tasks" value="1" id="n5" @checked($u->notify_tasks)><label class="form-check-label" for="n5">المهام (تكليف، تعليق، تأخير، اكتمال)</label></div>
    <div class="form-check form-switch"><input type="hidden" name="notify_chat" value="0"><input class="form-check-input" type="checkbox" role="switch" name="notify_chat" value="1" id="n6" @checked($u->notify_chat)><label class="form-check-label" for="n6">رسائل الشات الجديدة</label></div>
  </fieldset>
  <div class="d-flex flex-wrap gap-2">
    <button class="btn btn-primary">حفظ</button>
    <button type="button" class="btn btn-outline-secondary" id="testNotify"><i class="bi bi-volume-up" aria-hidden="true"></i> تجربة الصوت والتنبيه</button>
  </div>
</form>
@endsection
