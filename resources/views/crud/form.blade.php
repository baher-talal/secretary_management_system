@extends('layout')
@section('title', $c['label'])
@section('content')
<h1 class="h4 mb-3">{{ $row->exists ? 'تعديل' : 'إضافة' }} — {{ $c['label'] }}</h1>

@if($errors->any())
  <div class="alert alert-danger" role="alert">@foreach($errors->all() as $e)<div>{{ $e }}</div>@endforeach</div>
@endif

<form method="post" class="card card-body"
      action="{{ $row->exists ? route('module.update', [$key, $row->id]) : route('module.store', $key) }}">
  @csrf
  @if($row->exists) @method('PUT') @endif
  <div class="row g-3">
  @foreach($fields as $name => $f)
    @php($type = $f['type'] ?? 'text')
    @php($val = old($name, \App\Support\Cell::input($row, $name, $f)))
    <div class="{{ in_array($type, ['textarea', 'permissions']) ? 'col-12' : 'col-md-6' }}">
      @if($type === 'checkbox')
        <div class="form-check mt-4">
          <input type="hidden" name="{{ $name }}" value="0">
          <input class="form-check-input" type="checkbox" name="{{ $name }}" value="1" id="f_{{ $name }}" @checked($val)>
          <label class="form-check-label" for="f_{{ $name }}">{{ $f['label'] }}</label>
        </div>
      @elseif($type === 'permissions')
        @include('crud.permissions', ['name' => $name, 'f' => $f, 'val' => $val])
      @else
        <label class="form-label" for="f_{{ $name }}">{{ $f['label'] }}</label>
        @if($type === 'textarea')
          <textarea class="form-control" id="f_{{ $name }}" name="{{ $name }}" rows="3">{{ $val }}</textarea>
        @elseif($type === 'select')
          <select class="form-select" id="f_{{ $name }}" name="{{ $name }}">
            @if(! str_contains($f['rules'] ?? '', 'required'))<option value="">— اختر —</option>@endif
            @foreach(\App\Support\Cell::options($f) as $k => $label)
              <option value="{{ $k }}" @selected((string) $val === (string) $k)>{{ $label }}</option>
            @endforeach
          </select>
        @else
          <input class="form-control" id="f_{{ $name }}" name="{{ $name }}"
                 type="{{ ['datetime' => 'datetime-local', 'date' => 'date', 'time' => 'time', 'number' => 'number', 'password' => 'password'][$type] ?? 'text' }}"
                 @isset($f['inputmode']) inputmode="{{ $f['inputmode'] }}" @endisset
                 @isset($f['step']) step="{{ $f['step'] }}" @endisset
                 value="{{ $type === 'password' ? '' : $val }}" @if($type === 'password') autocomplete="new-password" placeholder="{{ $row->exists ? 'اتركها فارغة بدون تغيير' : '' }}" @endif>
        @endif
      @endif
    </div>
  @endforeach
  </div>
  <div class="mt-4 d-flex flex-wrap gap-2">
    <button class="btn btn-primary">حفظ</button>
    <a class="btn btn-light" href="{{ route('module.index', $key) }}">إلغاء</a>
  </div>
</form>
@endsection
