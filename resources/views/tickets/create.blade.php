<x-guest-layout title="Lapor Masalah IT">
    <div class="grid gap-6 md:grid-cols-3">
        <div class="md:col-span-2">
            <h1 class="text-xl font-semibold text-navy-900">Lapor Masalah IT</h1>
            <p class="mt-1 text-sm text-gray-500">
                @if ($device)
                    Ceritakan kendalanya, isi nama dan nomor HP Anda — tiket langsung masuk ke tim IT Support.
                @else
                    Komputer, printer, internet, CCTV, akun, atau aplikasi bermasalah? Isi formulir ini — tiket langsung masuk ke tim IT Support.
                @endif
            </p>

            @if ($errors->any() && ! $errors->has('kode') && ! $errors->has('pin'))
                <div class="mt-4 rounded-lg bg-red-50 px-4 py-3 text-sm text-red-800 ring-1 ring-red-200">
                    <div class="font-medium">Periksa kembali isian:</div>
                    <ul class="mt-1 list-disc pl-5">@foreach ($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul>
                </div>
            @endif

            <form method="POST" action="{{ route('tickets.store') }}" enctype="multipart/form-data" class="card mt-4"
                  data-remember="smileit-pelapor" data-remember-fields="reporter,reporter_contact,reporter_department">
                @csrf
                {{-- honeypot anti-spam --}}
                <div class="hidden" aria-hidden="true"><input type="text" name="website" tabindex="-1" autocomplete="off"></div>

                @if ($device)
                    <input type="hidden" name="perangkat" value="{{ $device->qr_token }}">
                    <div class="flex items-start gap-3 border-b border-gray-100 bg-royal-50/60 px-5 py-4" data-test="device-card">
                        <div class="flex h-10 w-10 shrink-0 items-center justify-center rounded-lg bg-royal-600 text-white"><x-icon name="cpu" class="h-5 w-5" /></div>
                        <div class="min-w-0 text-sm">
                            <div class="text-xs font-medium uppercase tracking-wide text-royal-700">Perangkat yang dilaporkan</div>
                            <div class="font-semibold text-navy-900">{{ $device->name }}</div>
                            <div class="text-gray-600"><span class="font-mono">{{ $device->asset_code }}</span> · {{ $device->location->name }}{{ $device->room ? ' — '.$device->room : '' }}</div>
                        </div>
                    </div>
                @endif

                <div class="card-body grid gap-4 sm:grid-cols-2">
                    <x-form.input name="reporter" label="Nama Anda" required autocomplete="name" />
                    <x-form.input name="reporter_contact" type="tel" label="No. HP / WhatsApp" required inputmode="tel" autocomplete="tel"
                                  placeholder="cth. 081234567890" hint="IT Support akan menghubungi nomor ini." />
                    <x-form.input name="reporter_department" label="Divisi / Bagian" placeholder="cth. Admin, Produksi, Desain (opsional)" />
                    @unless ($device)
                        <x-form.select name="location_id" label="Lokasi kantor" :options="$locations" placeholder="— Pilih —" required />
                    @endunless
                    <x-form.select name="category" label="Jenis masalah" :options="config('smileit.issue_categories')" placeholder="— Pilih —" required />
                    <x-form.select name="priority" label="Tingkat urgensi" :options="\App\Http\Controllers\TicketController::URGENCY" value="sedang" required />
                    <x-form.textarea name="problem" label="Jelaskan kendalanya" rows="5" required class="sm:col-span-2"
                        :placeholder="$device ? 'Apa yang terjadi, sejak kapan, pesan error yang muncul…' : 'Apa yang terjadi, sejak kapan, perangkat/PC mana, pesan error yang muncul…'" />
                    <x-form.input name="title" label="Judul singkat (opsional)" class="sm:col-span-2" placeholder="cth. Printer tidak bisa mencetak" />
                    <div class="sm:col-span-2">
                        <label class="form-label">Foto / screenshot (opsional)</label>
                        <input type="file" name="attachments[]" multiple accept="image/*,application/pdf" data-max-kb="{{ min(5120, upload_limit_kb()) }}"
                               class="block w-full text-sm text-gray-600 file:mr-3 file:rounded-lg file:border-0 file:bg-royal-50 file:px-3 file:py-2 file:text-sm file:font-medium file:text-royal-700">
                        <p class="form-hint">Maks. 3 file (foto/PDF). Foto dari HP otomatis diperkecil.</p>
                    </div>
                </div>
                <div class="flex justify-end border-t border-gray-100 px-5 py-3">
                    <button class="btn btn-primary w-full sm:w-auto" data-loading="Mengirim…">Kirim Tiket</button>
                </div>
            </form>
        </div>

        <aside class="space-y-4">
            <div class="card card-body">
                <h2 class="font-semibold text-navy-900">Cek status tiket</h2>
                <p class="mt-1 text-xs text-gray-500">Masukkan nomor tiket dan PIN yang Anda terima saat mengirim tiket.</p>
                <form method="POST" action="{{ route('tickets.lookup') }}" class="mt-3 space-y-3">
                    @csrf
                    <x-form.input name="kode" label="Nomor tiket" :value="request('kode')" placeholder="ISS-2612-0001" required />
                    <x-form.input name="pin" label="PIN (6 angka)" inputmode="numeric" maxlength="6" required />
                    <button class="btn btn-navy w-full">Lihat Status</button>
                </form>
            </div>
            <div class="rounded-xl bg-amber-50 p-4 text-xs text-amber-900 ring-1 ring-amber-200">
                <strong>Darurat?</strong> Bila produksi/cetak berhenti, pilih urgensi <em>Darurat</em> lalu hubungi IT Support langsung.
            </div>
        </aside>
    </div>
</x-guest-layout>
