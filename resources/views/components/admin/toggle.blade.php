@props(['name', 'label', 'checked' => false, 'hint' => null])
<label class="admin-toggle">
    <input type="hidden" name="{{ $name }}" value="0">
    <input type="checkbox" name="{{ $name }}" value="1" @checked(old($name, $checked)) {{ $attributes }}>
    <span class="admin-toggle__track" aria-hidden="true"><span></span></span>
    <span class="admin-toggle__text">
        <strong>{{ $label }}</strong>
        @if ($hint)<small>{{ $hint }}</small>@endif
    </span>
</label>
