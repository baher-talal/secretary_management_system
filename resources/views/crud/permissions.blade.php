<fieldset>
  <legend class="form-label fs-6">{{ $f['label'] }}</legend>
  <div class="row g-2">
    @foreach(\App\Support\Cell::permissionGroups($f) as $group)
      <div class="col-12 col-md-6 col-xl-4">
        <div class="border rounded p-2 h-100">
          <div class="fw-semibold mb-1">{{ $group['label'] }}</div>
          @foreach($group['items'] as $perm => $label)
            <div class="form-check form-check-inline">
              <input class="form-check-input" type="checkbox" name="{{ $name }}[]" value="{{ $perm }}" id="{{ $name }}_{{ str_replace('.', '_', $perm) }}" {{ in_array($perm, (array) $val, true) ? 'checked' : '' }}>
              <label class="form-check-label" for="{{ $name }}_{{ str_replace('.', '_', $perm) }}">{{ $label }}</label>
            </div>
          @endforeach
        </div>
      </div>
    @endforeach
  </div>
</fieldset>
