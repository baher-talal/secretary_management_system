@if(($f['type'] ?? 'text') === 'select')
  <div class="filter-item">
    <select class="form-select form-select-sm" id="f_{{ $fk }}" name="f_{{ $fk }}" aria-label="{{ $f['label'] }}">
      <option value="">{{ $f['label'] }}: الكل</option>
      @foreach(\App\Support\Cell::options($f) as $ov => $ol)
        <option value="{{ $ov }}" @selected((string) request('f_'.$fk) === (string) $ov)>{{ $ol }}</option>
      @endforeach
    </select>
  </div>
@elseif(($f['type'] ?? 'text') === 'date')
  <div class="filter-item filter-date">
    <div class="input-group input-group-sm">
      <label class="input-group-text" for="f_{{ $fk }}">{{ $f['label'] }}</label>
      <input class="form-control" id="f_{{ $fk }}" name="f_{{ $fk }}" type="date" value="{{ request('f_'.$fk) }}">
    </div>
  </div>
@else
  <div class="filter-item">
    <input class="form-control form-control-sm" id="f_{{ $fk }}" name="f_{{ $fk }}" value="{{ request('f_'.$fk) }}" placeholder="{{ $f['label'] }}" aria-label="{{ $f['label'] }}">
  </div>
@endif
