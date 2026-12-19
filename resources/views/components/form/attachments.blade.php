@props(['label' => 'Lampiran / Dokumentasi'])
<div>
    <label class="form-label">{{ $label }}</label>
    <input type="file" name="attachments[]" multiple data-max-kb="{{ upload_limit_kb() }}" class="block w-full text-sm text-gray-600 file:mr-3 file:rounded-lg file:border-0 file:bg-royal-50 file:px-3 file:py-2 file:text-sm file:font-medium file:text-royal-700 hover:file:bg-royal-100">
    <p class="form-hint">Foto, screenshot, PDF, dokumen Office, ZIP, file konfigurasi (.rsc/.backup). Maks. 10 file, {{ human_kb(upload_limit_kb()) }} per file. Foto besar otomatis diperkecil.</p>
    @error('attachments')<p class="form-error">{{ $message }}</p>@enderror
    @foreach ($errors->get('attachments.*') as $msgs)<p class="form-error">{{ $msgs[0] }}</p>@endforeach
</div>
