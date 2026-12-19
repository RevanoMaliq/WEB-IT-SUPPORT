@props(['name', 'options' => [], 'placeholder' => 'Semua'])
<select name="{{ $name }}" class="form-input md:w-auto" onchange="this.form.submit()">
    <option value="">{{ $placeholder }}</option>
    @foreach ($options as $k => $v)
        <option value="{{ $k }}" @selected((string) request($name) === (string) $k)>{{ $v }}</option>
    @endforeach
</select>
