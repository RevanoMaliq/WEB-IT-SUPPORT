@props(['label' => 'Lampiran / Dokumentasi'])
<div>
    <label class="form-label">{{ $label }}</label>
    <input type="file" name="attachments[]" multiple data-max-kb="{{ upload_limit_kb() }}" class="file-input">
    <p class="form-hint">Foto, screenshot, PDF, dokumen Office, ZIP, file konfigurasi (.rsc/.backup). Maks. 10 file, {{ human_kb(upload_limit_kb()) }} per file. Foto besar otomatis diperkecil.</p>
    @error('attachments')<p class="form-error">{{ $message }}</p>@enderror
    @foreach ($errors->get('attachments.*') as $msgs)<p class="form-error">{{ $msgs[0] }}</p>@endforeach
</div>
