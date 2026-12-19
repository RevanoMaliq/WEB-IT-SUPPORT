<?php

namespace App\Http\Controllers;

use App\Models\Location;
use App\Models\VaultAccessLog;
use App\Models\VaultEntry;
use App\Services\AuditLogger;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

/**
 * Password Vault.
 * - Password disimpan terenkripsi AES-256-GCM (VAULT_KEY), tidak pernah plaintext di DB/log/laporan.
 * - Melihat password wajib autentikasi ulang (password akun) — vault terbuka X menit.
 * - Setiap akses (lihat/salin) dicatat di vault_access_logs.
 * - Entri "admin" hanya untuk Administrator IT; Management tidak punya akses sama sekali.
 */
class VaultController extends Controller
{
    private const SESSION_KEY = 'vault_unlocked_until';

    public function index(Request $request)
    {
        $user = $request->user();
        $term = $request->query('q');
        $entries = VaultEntry::visibleTo($user)->with('location')
            ->when($term, fn ($q) => $q->where(fn ($w) => $w->where('name', 'like', "%$term%")->orWhere('username', 'like', "%$term%")
                ->orWhere('access_url', 'like', "%$term%")->orWhere('pic', 'like', "%$term%")->orWhere('notes', 'like', "%$term%")))
            ->when($this->locationFilter($request), fn ($q, $l) => $q->where('location_id', $l))
            ->when($request->query('category'), fn ($q, $c) => $q->where('category', $c))
            ->orderBy('category')->orderBy('name')
            ->paginate($this->perPage($request))->withQueryString();

        return view('vault.index', [
            'entries' => $entries,
            'locations' => Location::options(),
            'unlocked' => $this->isUnlocked($request),
            'keyMissing' => ! \App\Services\VaultCipher::isConfigured(),
            'unlockedUntil' => $request->session()->get(self::SESSION_KEY),
        ]);
    }

    public function create()
    {
        if (! \App\Services\VaultCipher::isConfigured()) {
            return redirect()->route('vault.index')->with('error', 'VAULT_KEY belum diatur di server. Administrator: jalankan "php artisan vault:key" lalu "php artisan config:cache".');
        }

        return view('vault.form', ['entry' => new VaultEntry(['access_level' => 'staff', 'category' => 'server']), 'locations' => Location::options()]);
    }

    public function store(Request $request)
    {
        abort_unless(\App\Services\VaultCipher::isConfigured(), 503, 'VAULT_KEY belum diatur. Hubungi Administrator IT.');
        $data = $this->validated($request, true);
        $entry = new VaultEntry(collect($data)->except(['secret', 'secret_notes'])->all());
        $entry->setSecret($data['secret']);
        $entry->setSecretNotes($data['secret_notes'] ?? null);
        $entry->save();

        return redirect()->route('vault.index')->with('success', 'Kredensial "'.$entry->name.'" tersimpan terenkripsi.');
    }

    public function edit(Request $request, VaultEntry $entry)
    {
        abort_unless($entry->accessibleBy($request->user()), 403);

        return view('vault.form', ['entry' => $entry, 'locations' => Location::options()]);
    }

    public function update(Request $request, VaultEntry $entry)
    {
        abort_unless($entry->accessibleBy($request->user()), 403);
        $data = $this->validated($request, false);
        $entry->fill(collect($data)->except(['secret', 'secret_notes', 'clear_secret_notes'])->all());
        if (! empty($data['secret'])) {
            $entry->setSecret($data['secret']);
        }
        if (! empty($data['secret_notes'])) {
            $entry->setSecretNotes($data['secret_notes']);
        } elseif ($request->boolean('clear_secret_notes')) {
            $entry->setSecretNotes(null);
        }
        $entry->save();

        return redirect()->route('vault.index')->with('success', 'Kredensial "'.$entry->name.'" diperbarui.');
    }

    public function destroy(Request $request, VaultEntry $entry)
    {
        abort_unless($entry->accessibleBy($request->user()), 403);
        $entry->delete();

        return redirect()->route('vault.index')->with('success', 'Kredensial dipindahkan ke Sampah.');
    }

    /** Autentikasi ulang dengan password akun untuk membuka vault sementara. */
    public function unlock(Request $request)
    {
        $request->validate(['password' => ['required', 'string']]);
        $user = $request->user();
        if (! Hash::check($request->input('password'), $user->password)) {
            AuditLogger::log('vault_unlock_failed', 'Gagal membuka vault: '.$user->name);

            return $request->expectsJson()
                ? response()->json(['message' => 'Password salah.'], 422)
                : back()->withErrors(['vault_password' => 'Password salah.']);
        }
        $until = now()->addMinutes(config('smileit.vault.unlock_minutes'));
        $request->session()->put(self::SESSION_KEY, $until->timestamp);
        AuditLogger::log('vault_unlock', 'Membuka vault: '.$user->name);

        return $request->expectsJson()
            ? response()->json(['unlocked_until' => $until->timestamp])
            : back()->with('success', 'Vault terbuka selama '.config('smileit.vault.unlock_minutes').' menit.');
    }

    public function lock(Request $request)
    {
        $request->session()->forget(self::SESSION_KEY);

        return $request->expectsJson() ? response()->json(['locked' => true]) : back()->with('success', 'Vault dikunci.');
    }

    /** Mengembalikan password terdekripsi (JSON, tanpa cache). Wajib vault terbuka. */
    public function reveal(Request $request, VaultEntry $entry)
    {
        $user = $request->user();
        abort_unless($entry->accessibleBy($user), 403);
        if (! $this->isUnlocked($request)) {
            return response()->json(['message' => 'Vault terkunci. Masukkan password akun Anda.', 'locked' => true], 423);
        }
        $field = $request->input('field') === 'notes' ? 'notes' : 'secret';
        $action = $field === 'notes' ? 'reveal_notes' : ($request->input('action') === 'copy' ? 'copy' : 'reveal');

        VaultAccessLog::create([
            'vault_entry_id' => $entry->id, 'user_id' => $user->id, 'action' => $action,
            'ip_address' => $request->ip(), 'user_agent' => Str::limit((string) $request->userAgent(), 250, ''), 'created_at' => now(),
        ]);
        AuditLogger::log('vault_reveal', VaultAccessLog::ACTIONS[$action].': '.$entry->name, $entry);

        $value = $field === 'notes' ? $entry->revealSecretNotes() : $entry->revealSecret();

        return response()->json(['value' => $value])->header('Cache-Control', 'no-store, private');
    }

    public function accessLog(Request $request)
    {
        $logs = VaultAccessLog::with(['user', 'entry'])->latest('created_at')
            ->when($request->query('entry'), fn ($q, $e) => $q->where('vault_entry_id', $e))
            ->paginate(50)->withQueryString();

        return view('vault.access-log', compact('logs'));
    }

    private function isUnlocked(Request $request): bool
    {
        return (int) $request->session()->get(self::SESSION_KEY, 0) > now()->timestamp;
    }

    private function validated(Request $request, bool $creating): array
    {
        $levels = $request->user()->isAdmin() ? array_keys(config('smileit.vault_access_levels')) : ['staff'];

        return $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'category' => ['required', Rule::in(array_keys(config('smileit.vault_categories')))],
            'location_id' => ['nullable', 'exists:locations,id'],
            'username' => ['nullable', 'string', 'max:150'],
            'access_url' => ['nullable', 'string', 'max:255'],
            'secret' => [$creating ? 'required' : 'nullable', 'string', 'max:1000'],
            'secret_notes' => ['nullable', 'string', 'max:5000'],
            'pic' => ['nullable', 'string', 'max:100'],
            'notes' => ['nullable', 'string', 'max:2000'],
            'access_level' => ['required', Rule::in($levels)],
        ], [], ['name' => 'nama sistem', 'secret' => 'password', 'secret_notes' => 'catatan rahasia', 'access_url' => 'URL/IP akses']);
    }
}
