<?php
 
namespace App\Http\Controllers;
 
use App\Models\Address;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Illuminate\View\View;
 
class AccountController extends Controller
{
    public function edit(Request $request): View
    {
        $user = $request->user();
 
        return view('account.customer', [
            'user' => $user,
            'address' => $user->addresses()->orderByDesc('is_primary')->first(),
        ]);
    }
 
    public function updateProfile(Request $request): RedirectResponse
    {
        $user = $request->user();
        $request->merge(['phone' => $this->normalizePhone((string) $request->input('phone'))]);
 
        $data = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'email' => ['required', 'email', 'max:150', Rule::unique('users', 'email')->ignore($user)],
            'phone' => ['required', 'string', 'max:20', Rule::unique('users', 'phone')->ignore($user)],
            'favorite_size' => ['nullable', 'in:S,M,L,XL,XXL'],
            'height_cm' => ['nullable', 'integer', 'min:100', 'max:230'],
            'weight_kg' => ['nullable', 'integer', 'min:30', 'max:200'],
        ]);
 
        $user->update($data);
 
        return back()->with('status', 'Profil berhasil disimpan.');
    }
 
    public function updateAddress(Request $request): RedirectResponse
    {
        $user = $request->user();
 
        $data = $request->validate([
            'address_line' => ['required', 'string', 'max:255'],
            'city' => ['required', 'string', 'max:80'],
            'courier_note' => ['nullable', 'string', 'max:120'],
        ]);
 
        Address::updateOrCreate(
            ['user_id' => $user->id, 'is_primary' => true],
            $data + ['label' => 'Rumah', 'recipient_name' => $user->name, 'phone' => (string) $user->phone]
        );
 
        return back()->with('status', 'Alamat pengiriman utama disimpan.');
    }
 
    /** Dipakai pelanggan dan admin. */
    public function updatePassword(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'current_password' => ['required', 'current_password'],
            'password' => ['required', 'confirmed', Password::min(8)],
        ]);
 
        $request->user()->update(['password' => $data['password']]);
 
        return back()->with('status', 'Kata sandi berhasil diperbarui.');
    }
 
    public function adminEdit(Request $request): View
    {
        return view('account.admin', ['user' => $request->user()]);
    }
 
    public function adminUpdateProfile(Request $request): RedirectResponse
    {
        $user = $request->user();
        $request->merge(['phone' => $this->normalizePhone((string) $request->input('phone'))]);
 
        $data = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'email' => ['required', 'email', 'max:150', Rule::unique('users', 'email')->ignore($user)],
            'phone' => ['nullable', 'string', 'max:20', Rule::unique('users', 'phone')->ignore($user)],
        ]);
 
        $user->update($data);
 
        return back()->with('status', 'Profil admin berhasil disimpan.');
    }
 
    private function normalizePhone(string $value): string
    {
        $digits = preg_replace('/[^\d+]/', '', $value);
 
        if (str_starts_with($digits, '0')) {
            return '+62' . substr($digits, 1);
        }
 
        if (str_starts_with($digits, '62')) {
            return '+' . $digits;
        }
 
        return $digits;
    }
}
