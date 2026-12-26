@php
    // Bila ada isian yang ditolak server, langsung buka langkah pertama yang bermasalah
    $stepOf = ['category' => 1, 'location_id' => 1, 'priority' => 1, 'problem' => 2, 'title' => 2, 'attachments' => 2, 'reporter' => 3, 'reporter_contact' => 3, 'reporter_department' => 3];
    $ticketErrors = collect($errors->keys())->reject(fn ($k) => in_array($k, ['kode', 'pin']));
    $firstStep = $ticketErrors->map(fn ($k) => $stepOf[explode('.', $k)[0]] ?? 1)->min() ?? 1;
    $steps = [1 => 'Masalahnya apa?', 2 => 'Ceritakan kendalanya', 3 => 'Siapa yang melapor?'];
@endphp
<x-guest-layout title="Lapor Masalah IT">
    <div class="grid gap-8 md:grid-cols-3">
        <div class="md:col-span-2">
            <h1 class="text-2xl font-semibold text-navy-900">Lapor Masalah IT</h1>
            <p class="mt-1 text-sm text-gray-500">Tiga langkah singkat, lalu tiket langsung masuk ke tim IT Support.</p>

            @if ($ticketErrors->isNotEmpty())
                <div role="alert" class="mt-4 rounded-lg bg-red-50 px-4 py-3 text-sm text-red-800 ring-1 ring-red-200">
                    <div class="font-medium">Periksa kembali isian:</div>
                    <ul class="mt-1 list-disc pl-5">@foreach ($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul>
                </div>
            @endif

            {{-- Satu form biasa. JavaScript hanya membaginya menjadi tiga layar; tanpa JavaScript semua langkah tampil sekaligus. --}}
            <form method="POST" action="{{ route('tickets.store') }}" enctype="multipart/form-data" class="card mt-5 scroll-mt-4"
                  x-data="lapor({{ $firstStep }}, 3)" :novalidate="true" @submit="check($event)" @keydown.enter="enter($event)"
                  data-remember="smileit-pelapor" data-remember-fields="reporter,reporter_contact,reporter_department">
                @csrf
                {{-- honeypot anti-spam --}}
                <div class="hidden" aria-hidden="true"><input type="text" name="website" tabindex="-1" autocomplete="off"></div>

                @if ($device)
                    <input type="hidden" name="perangkat" value="{{ $device->qr_token }}">
                    <div class="flex items-center gap-3 border-b border-line px-4 py-4 sm:px-5" data-test="device-card">
                        <x-icon name="cpu" class="h-7 w-7 shrink-0 text-royal-600" />
                        <div class="min-w-0 text-sm">
                            <div class="text-gray-500">Perangkat yang dilaporkan</div>
                            <div class="font-semibold text-navy-900">{{ $device->name }}</div>
                            <div class="text-gray-600"><span class="font-mono">{{ $device->asset_code }}</span> · {{ $device->location->name }}{{ $device->room ? ', '.$device->room : '' }}</div>
                        </div>
                    </div>
                @endif

                <div class="px-4 pt-4 sm:px-5 sm:pt-5" x-cloak x-show="true">
                    <div class="flex gap-1.5" aria-hidden="true">
                        @foreach ($steps as $n => $label)<span class="h-1.5 flex-1 rounded-full transition-colors" :class="step >= {{ $n }} ? 'bg-royal-600' : 'bg-gray-200'"></span>@endforeach
                    </div>
                    <p class="mt-2 text-sm text-gray-500" aria-live="polite">Langkah <span x-text="step"></span> dari 3</p>
                </div>

                <fieldset data-step="1" x-show="step === 1" class="space-y-6 p-4 sm:p-5">
                    <h2 x-ref="judul1" tabindex="-1" class="text-xl font-semibold text-navy-900 outline-none">{{ $steps[1] }}</h2>
                    <div role="radiogroup" aria-label="Jenis masalah">
                        <div class="grid grid-cols-2 gap-2 sm:grid-cols-3">
                            @foreach (config('smileit.issue_categories') as $k => $v)
                                <label class="choice"><input type="radio" name="category" value="{{ $k }}" required @checked(old('category') === $k)><span>{{ $v }}</span></label>
                            @endforeach
                        </div>
                        @error('category')<p class="form-error">{{ $message }}</p>@enderror
                    </div>
                    @unless ($device)
                        <div role="radiogroup" aria-labelledby="lbl-lokasi">
                            <div id="lbl-lokasi" class="mb-2 font-medium text-navy-900">Di kantor mana?</div>
                            <div class="grid grid-cols-2 gap-2 sm:grid-cols-3">
                                @foreach ($locations as $id => $name)
                                    <label class="choice"><input type="radio" name="location_id" value="{{ $id }}" required @checked((string) old('location_id') === (string) $id)><span>{{ $name }}</span></label>
                                @endforeach
                            </div>
                            @error('location_id')<p class="form-error">{{ $message }}</p>@enderror
                        </div>
                    @endunless
                    <div role="radiogroup" aria-labelledby="lbl-urgensi">
                        <div id="lbl-urgensi" class="mb-2 font-medium text-navy-900">Seberapa mendesak?</div>
                        <div class="grid gap-2">
                            @foreach (\App\Http\Controllers\TicketController::URGENCY as $k => $v)
                                @php [$level, $explain] = array_pad(explode(' — ', $v, 2), 2, ''); @endphp
                                <label class="choice"><input type="radio" name="priority" value="{{ $k }}" required @checked(old('priority', 'sedang') === $k)><span class="{{ badge_class($k) }} !text-sm !text-navy-900">{{ $level }}</span><span class="ml-auto text-right text-sm font-normal text-gray-500">{{ $explain }}</span></label>
                            @endforeach
                        </div>
                        @error('priority')<p class="form-error">{{ $message }}</p>@enderror
                    </div>
                </fieldset>

                <fieldset data-step="2" x-show="step === 2" @if ($firstStep !== 2) x-cloak @endif class="space-y-5 p-4 sm:p-5">
                    <h2 x-ref="judul2" tabindex="-1" class="text-xl font-semibold text-navy-900 outline-none">{{ $steps[2] }}</h2>
                    <x-form.textarea name="problem" label="Apa yang terjadi?" rows="5" required minlength="10"
                        :placeholder="$device ? 'Sejak kapan, pesan error yang muncul…' : 'Sejak kapan, perangkat/PC mana, pesan error yang muncul…'" />
                    <div>
                        <label class="form-label" for="f-attachments">Foto / screenshot (opsional)</label>
                        <input id="f-attachments" type="file" name="attachments[]" multiple accept="image/*,application/pdf" data-max-kb="{{ min(5120, upload_limit_kb()) }}" class="file-input">
                        <p class="form-hint">Maks. 3 file (foto/PDF). Foto dari HP otomatis diperkecil.</p>
                    </div>
                    <x-form.input name="title" label="Judul singkat (opsional)" placeholder="cth. Printer tidak bisa mencetak" />
                </fieldset>

                <fieldset data-step="3" x-show="step === 3" @if ($firstStep !== 3) x-cloak @endif class="space-y-5 p-4 sm:p-5">
                    <h2 x-ref="judul3" tabindex="-1" class="text-xl font-semibold text-navy-900 outline-none">{{ $steps[3] }}</h2>
                    <x-form.input name="reporter" label="Nama Anda" required autocomplete="name" />
                    <x-form.input name="reporter_contact" type="tel" label="No. HP / WhatsApp" required inputmode="tel" autocomplete="tel"
                                  pattern="[0-9+ .\(\)\-]{8,20}" title="Tulis angka saja, contoh 081234567890" placeholder="cth. 081234567890" hint="IT Support akan menghubungi nomor ini." />
                    <x-form.input name="reporter_department" label="Divisi / Bagian (opsional)" placeholder="cth. Admin, Produksi, Desain" />
                </fieldset>

                <div class="flex gap-2 border-t border-line p-4 sm:px-5">
                    <button type="button" class="btn btn-secondary py-3" x-cloak x-show="step > 1" @click="goTo(step - 1)">Kembali</button>
                    <button type="button" class="btn btn-primary flex-1 py-3" x-cloak x-show="step < total" @click="next()">Lanjut</button>
                    <button class="btn btn-primary flex-1 py-3" data-submit @if ($firstStep !== 3) x-cloak @endif x-show="step === total" data-loading="Mengirim…">Kirim Tiket</button>
                </div>
            </form>
        </div>

        <aside class="space-y-6">
            <div>
                <h2 class="font-semibold text-navy-900">Cek status tiket</h2>
                <p class="mt-1 text-sm text-gray-500">Masukkan nomor tiket dan PIN yang Anda terima saat mengirim tiket.</p>
                <form method="POST" action="{{ route('tickets.lookup') }}" class="mt-4 space-y-3">
                    @csrf
                    <x-form.input name="kode" label="Nomor tiket" :value="request('kode')" placeholder="ISS-2612-0001" required :autofocus="$errors->hasAny(['kode', 'pin'])" />
                    <x-form.input name="pin" label="PIN (6 angka)" inputmode="numeric" maxlength="6" required />
                    <button class="btn btn-navy w-full py-2.5">Lihat Status</button>
                </form>
            </div>
            <p class="border-t border-line pt-5 text-sm text-gray-600">
                <strong class="font-semibold text-navy-900">Darurat?</strong> Bila produksi/cetak berhenti, pilih <em class="not-italic font-medium text-navy-900">Darurat</em> lalu hubungi IT Support langsung.
            </p>
        </aside>
    </div>
</x-guest-layout>
