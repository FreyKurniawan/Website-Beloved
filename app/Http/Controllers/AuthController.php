<?php
 
namespace App\Http\Controllers;
 
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rules\Password;
use Illuminate\View\View;
 
class AuthController extends Controller
{
    public function showLogin(Request $request): View
    {
        $tab = $request->query('tab') === 'admin' ? 'admin' : 'customer';
 
        return view('auth.login', compact('tab'));
    }
 
    public function login(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'login' => ['required', 'string', 'max:100'],
            'password' => ['required', 'string'],
            'tab' => ['nullable', 'in:customer,admin'],
        ]);
 
        $tab = $data['tab'] ?? 'customer';
        $isEmail = filter_var($data['login'], FILTER_VALIDATE_EMAIL) !== false;
 
        $field = $isEmail ? 'email' : 'phone';
        $identity = $isEmail ? $data['login'] : $this->normalizePhone($data['login']);
 
        $credentials = [
            $field => $identity,
            'password' => $data['password'],
            'role' => $tab,
        ];
 
        if (! Auth::attempt($credentials, $request->boolean('remember'))) {
            return back()
                ->withInput($request->only('login', 'tab'))
                ->withErrors(['login' => 'Email atau nomor ponsel dan kata sandi tidak cocok untuk akses ' . $tab . '.']);
        }
 
        $request->session()->regenerate();
 
        if ($tab === 'admin') {
            return redirect()->route('admin.dashboard');
        }
 
        return redirect()->intended(route('home'));
    }
 
    public function showRegister(): View
    {
        return view('auth.register');
    }
 
    public function register(Request $request): RedirectResponse
    {
        $request->merge(['phone' => $this->normalizePhone((string) $request->input('phone'))]);
 
        $data = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'email' => ['required', 'email', 'max:150', 'unique:users,email'],
            'phone' => ['required', 'string', 'max:20', 'unique:users,phone'],
            'password' => ['required', 'confirmed', Password::min(8)],
            'terms' => ['accepted'],
        ], ['terms.accepted' => 'Anda harus menyetujui Syarat dan Ketentuan BELOVED.']);
 
        $user = User::create(collect($data)->except('terms')->all() + [
            'role' => 'customer',
            'tier' => 1,
            'terms_accepted_at' => now(),
        ]);
        $user->update(['member_code' => 'MEM-' . str_pad((string) $user->id, 4, '0', STR_PAD_LEFT)]);
 
        Auth::login($user);
        $request->session()->regenerate();
 
        return redirect()->route('home')->with('status', 'Selamat datang di BELOVED, ' . $user->name . '.');
    }
 
    public function logout(Request $request): RedirectResponse
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();
 
        return redirect()->route('home');
    }
 
    /** Ubah 0812-xxx atau 62812xxx menjadi +62812xxx agar seragam di database. */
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
