<?php

namespace App\Http\Controllers\Settings;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

class UserController extends Controller
{
    public function index(Request $request)
    {
        $users = User::when($request->query('q'), fn ($q, $t) => $q->where(fn ($w) => $w->where('name', 'like', "%$t%")->orWhere('email', 'like', "%$t%")))
            ->when($request->query('role'), fn ($q, $r) => $q->where('role', $r))
            ->orderByDesc('is_active')->orderBy('name')->paginate(50)->withQueryString();

        return view('settings.users.index', compact('users'));
    }

    public function create()
    {
        return view('settings.users.form', ['user' => new User(['role' => 'staff', 'is_active' => true, 'must_change_password' => true])]);
    }

    public function store(Request $request)
    {
        $data = $this->validated($request);
        User::create($data);

        return redirect()->route('settings.users.index')->with('success', 'Pengguna ditambahkan.');
    }

    public function edit(User $user)
    {
        return view('settings.users.form', compact('user'));
    }

    public function update(Request $request, User $user)
    {
        $data = $this->validated($request, $user);
        if ($user->id === $request->user()->id) {
            // Cegah admin mengunci dirinya sendiri
            $data['role'] = $user->role;
            $data['is_active'] = true;
        }
        if (empty($data['password'])) {
            unset($data['password']);
        }
        $user->update($data);

        return redirect()->route('settings.users.index')->with('success', 'Pengguna diperbarui.');
    }

    public function destroy(Request $request, User $user)
    {
        if ($user->id === $request->user()->id) {
            return back()->with('error', 'Tidak dapat menghapus akun sendiri.');
        }
        $user->update(['is_active' => false]);
        $user->delete();

        return redirect()->route('settings.users.index')->with('success', 'Pengguna dinonaktifkan dan dipindahkan ke Sampah.');
    }

    private function validated(Request $request, ?User $user = null): array
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'email' => ['required', 'email', 'max:150', Rule::unique('users')->ignore($user?->id)],
            'role' => ['required', Rule::in(array_keys(config('smileit.roles')))],
            'phone' => ['nullable', 'string', 'max:30'],
            'position' => ['nullable', 'string', 'max:100'],
            'password' => [$user ? 'nullable' : 'required', 'confirmed', Password::defaults()],
        ], [], ['name' => 'nama', 'role' => 'hak akses']);
        $data['is_active'] = $request->boolean('is_active');
        $data['must_change_password'] = $request->boolean('must_change_password');

        return $data;
    }
}
