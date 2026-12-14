<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Illuminate\View\View;

class ProfileController extends Controller
{
    public function edit(Request $request): View
    {
        $user = $request->user()->load(['addresses', 'store']);

        return view('profile.index', compact('user'));
    }

    public function update(Request $request): RedirectResponse
    {
        $userId = (int) Auth::id();
        $user = User::findOrFail($userId);
        $request->merge(['phone' => User::normalizePhone($request->input('phone'))]);

        $data = $request->validate([
            'name' => ['nullable', 'string', 'max:100'],
            'username' => ['required', 'string', 'min:4', 'max:50', 'alpha_dash', Rule::unique('users')->ignore($userId)],
            'email' => ['nullable', 'email', 'max:120', Rule::unique('users')->ignore($userId)],
            'phone' => ['nullable', 'regex:/^08[0-9]{8,12}$/', Rule::unique('users')->ignore($userId)],
        ], ['phone.regex' => 'Format nomor HP tidak valid (contoh: 081234567890).']);

        if (empty($data['email']) && empty($data['phone']) && ! $user->google_id) {
            return back()->withErrors(['email' => 'Minimal salah satu email atau nomor HP harus diisi.'])->withInput();
        }

        $data['email'] = $data['email'] ? strtolower($data['email']) : null;
        $user->update($data);

        return back()->with('success', 'Profil berhasil diperbarui.');
    }

    public function password(Request $request): RedirectResponse
    {
        $user = $request->user();
        $rules = ['password' => ['required', 'confirmed', Password::min(8)]];
        if ($user->password) {
            $rules['current_password'] = ['required'];
        }
        $data = $request->validate($rules, [], ['current_password' => 'password saat ini']);

        if ($user->password && ! Hash::check($data['current_password'], $user->password)) {
            return back()->withErrors(['current_password' => 'Password saat ini salah.']);
        }

        $user->update(['password' => $data['password']]);

        return back()->with('success', 'Password berhasil diubah.');
    }
}
