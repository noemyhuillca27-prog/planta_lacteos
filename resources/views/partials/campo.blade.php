<div class="{{ $c ?? 'col-md-6' }}">
    <label class="form-label">{{ $l }}</label>
    <input type="{{ $t ?? 'text' }}" name="{{ $n }}" value="{{ old($n, $v ?? '') }}" @isset($step) step="{{ $step }}" @endisset class="form-control @error($n) is-invalid @enderror">
    @error($n)<div class="invalid-feedback">{{ $message }}</div>@enderror
</div>
