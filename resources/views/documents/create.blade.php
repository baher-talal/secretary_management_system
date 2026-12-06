@extends('layout')
@section('title', 'رفع مستند')
@section('content')
<h1 class="h4 mb-3">رفع مستند جديد</h1>
@if($errors->any())<div class="alert alert-danger" role="alert">@foreach($errors->all() as $e)<div>{{ $e }}</div>@endforeach</div>@endif
<form method="post" action="{{ route('documents.store') }}" enctype="multipart/form-data" class="card card-body">
  @csrf
  <div class="row g-3">
    @if($departments->isNotEmpty())
    <div class="col-md-4"><label class="form-label" for="dept">الإدارة</label><select class="form-select" id="dept" name="department_id" required>
      @foreach($departments as $d)<option value="{{ $d->id }}">{{ $d->name }}</option>@endforeach</select></div>
    @endif
    <div class="col-md-6"><label class="form-label" for="title">العنوان</label><input class="form-control" id="title" name="title" value="{{ old('title') }}" required></div>
    <div class="col-md-3"><label class="form-label" for="category">التصنيف</label><select class="form-select" id="category" name="category_id"><option value="">—</option>
      @foreach($categories as $c)<option value="{{ $c->id }}" @selected(old('category_id') == $c->id)>{{ $c->name }}</option>@endforeach</select></div>
    <div class="col-md-3"><label class="form-label" for="access">الصلاحية</label><select class="form-select" id="access" name="access">
      <option value="public">عام (كل موظفي الإدارة)</option><option value="restricted">مقيّد (السكرتارية والإدارة)</option><option value="private">خاص (أنا فقط)</option></select></div>
    <div class="col-12"><label class="form-label" for="description">الوصف</label><textarea class="form-control" id="description" name="description" rows="2">{{ old('description') }}</textarea></div>
    <div class="col-12"><label class="form-label" for="file">الملف (حتى 20MB)</label><input class="form-control" id="file" type="file" name="file" required></div>
  </div>
  <div class="mt-4"><button class="btn btn-primary">رفع</button> <a class="btn btn-light" href="{{ route('documents.index') }}">إلغاء</a></div>
</form>
@endsection
