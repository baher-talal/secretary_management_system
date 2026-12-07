@extends('layout')
@section('title', 'تعديل مستند')
@section('content')
<h1 class="h4 mb-3">تعديل مستند — {{ $doc->title }}</h1>
@if($errors->any())<div class="alert alert-danger" role="alert">@foreach($errors->all() as $e)<div>{{ $e }}</div>@endforeach</div>@endif
<form method="post" action="{{ route('documents.update', $doc) }}" class="card card-body">
  @csrf @method('PUT')
  <div class="row g-3">
    <div class="col-md-6"><label class="form-label" for="title">العنوان</label><input class="form-control" id="title" name="title" value="{{ old('title', $doc->title) }}" required></div>
    <div class="col-md-3"><label class="form-label" for="category">التصنيف</label><select class="form-select" id="category" name="category_id"><option value="">—</option>
      @foreach($categories as $c)<option value="{{ $c->id }}" @selected(old('category_id', $doc->category_id) == $c->id)>{{ $c->name }}</option>@endforeach</select></div>
    <div class="col-md-3"><label class="form-label" for="access">الصلاحية</label><select class="form-select" id="access" name="access">
      <option value="public" @selected(old('access', $doc->access) === 'public')>عام (كل موظفي الإدارة)</option>
      <option value="restricted" @selected(old('access', $doc->access) === 'restricted')>مقيّد (السكرتارية والإدارة)</option>
      <option value="private" @selected(old('access', $doc->access) === 'private')>خاص (أنا فقط)</option></select></div>
    <div class="col-12"><label class="form-label" for="description">الوصف</label><textarea class="form-control" id="description" name="description" rows="2">{{ old('description', $doc->description) }}</textarea></div>
  </div>
  <div class="mt-4"><button class="btn btn-primary">حفظ</button> <a class="btn btn-light" href="{{ route('documents.show', $doc) }}">إلغاء</a></div>
</form>
@endsection
