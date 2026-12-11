<?php
 
namespace App\Http\Controllers;
 
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password;
use Illuminate\View\View;
 
class PasswordResetController extends Controller
{
    public const CODE_TTL_MINUTES = 10; // kode berlaku 10 menit (sesuai desain)
    public const RESEND_SECONDS = 45;   // jeda tombol Kirim Ulang (00:45)
    public const MAX_ATTEMPTS = 5;      // salah kode 5 kali -> harus minta kode baru
 
    /** Langkah 1: form Lupa Kata Sandi. */
    public function create(): View
    {
        return view('auth.forgot-password');
    }
 
    /** Langkah 1 -> 2: buat dan kirim kode verifikasi. */
    public function send(Request $request): RedirectResponse
    {
        $isPhone = $request->input('channel') === 'phone';
 
        $data = $request->validate([
            'channel' => ['required', 'in:email,phone'],
            'identity' => $isPhone ? ['required', 'string', 'max:20'] : ['required', 'email', 'max:150'],
        ], [
            'identity.required' => 'Isi email atau nomor HP yang terdaftar.',
            'identity.email' => 'Format email tidak valid.',
        ]);
 
        $user = $isPhone
            ? User::where('phone', $this->normalizePhone($data['identity']))->first()
            : User::where('email', $data['identity'])->first();
 
        // Respons dibuat sama walaupun akun tidak ditemukan (mencegah user enumeration).
        if ($user) {
            $this->issueCode($user, $data['channel']);
        }
 
        session()->put('password_reset', [
            'channel' => $data['channel'],
            'identity' => $data['identity'], // yang diketik pengguna, ditampilkan di langkah 2
            'email' => $user?->email,        // null bila akun tidak ada
            'sent_at' => now()->timestamp,
            'attempts' => 0,
        ]);
 
        return redirect()->route('password.verify');
    }
 
    /** Langkah 2: form kode verifikasi dan kata sandi baru. */
    public function verifyForm(): View|RedirectResponse
    {
        $state = session('password_reset');
 
        if (! $state) {
            return redirect()->route('password.request');
        }
 
        $wait = max(0, self::RESEND_SECONDS - (now()->timestamp - $state['sent_at']));
 
        return view('auth.verify-code', [
            'state' => $state,
            'wait' => $wait,
            'ttl' => self::CODE_TTL_MINUTES,
        ]);
    }
 
    /** Tombol Kirim Ulang pada langkah 2. */
    public function resend(): RedirectResponse
    {
        $state = session('password_reset');
 
        if (! $state) {
            return redirect()->route('password.request');
        }
 
        if (now()->timestamp - $state['sent_at'] < self::RESEND_SECONDS) {
            return back()->with('error', 'Tunggu hitung mundur selesai sebelum meminta kode baru.');
        }
 
        $user = $state['email'] ? User::where('email', $state['email'])->first() : null;
 
        if ($user) {
            $this->issueCode($user, $state['channel']);
        }
 
        session()->put('password_reset.sent_at', now()->timestamp);
        session()->put('password_reset.attempts', 0);
 
        return back()->with('status', 'Kode verifikasi baru telah dikirim.');
    }
 
    /** Langkah 2 -> 3: cek kode lalu simpan kata sandi baru. */
    public function update(Request $request): RedirectResponse
    {
        $state = session('password_reset');
 
        if (! $state) {
            return redirect()->route('password.request');
        }
 
        // Enam kotak kode dikirim sebagai digits[0..5], digabung menjadi satu field code.
        $request->merge(['code' => implode('', array_map('strval', (array) $request->input('digits', [])))]);
 
        $request->validate([
            'code' => ['required', 'digits:6'],
            'password' => ['required', 'confirmed', Password::min(8)],
        ], [
            'code.required' => 'Isi 6 digit kode verifikasi.',
            'code.digits' => 'Kode verifikasi harus 6 digit angka.',
        ]);
 
        $attempts = ($state['attempts'] ?? 0) + 1;
        session()->put('password_reset.attempts', $attempts);
 
        $row = $state['email']
            ? DB::table('password_reset_tokens')->where('email', $state['email'])->first()
            : null;
 
        $valid = $row
            && Carbon::parse($row->created_at)->addMinutes(self::CODE_TTL_MINUTES)->isFuture()
            && Hash::check($request->input('code'), $row->token);
 
        if (! $valid) {
            if ($attempts >= self::MAX_ATTEMPTS) {
                DB::table('password_reset_tokens')->where('email', $state['email'])->delete();
                session()->forget('password_reset');
 
                return redirect()->route('password.request')
                    ->with('error', 'Terlalu banyak percobaan. Silakan minta kode verifikasi baru.');
            }
 
            return back()->withErrors(['code' => 'Kode verifikasi salah atau sudah kedaluwarsa.']);
        }
 
        $user = User::where('email', $state['email'])->firstOrFail();
 
        DB::transaction(function () use ($user, $request) {
            $user->forceFill([
                'password' => $request->input('password'), // cast hashed pada model User
                'remember_token' => Str::random(60),       // memutus "Ingat saya" di perangkat lain
            ])->save();
 
            DB::table('password_reset_tokens')->where('email', $user->email)->delete();
 
            if (config('session.driver') === 'database') {
                DB::table('sessions')->where('user_id', $user->id)->delete(); // keluarkan sesi lama
            }
 
            $user->tokens()->delete(); // token API Sanctum lama tidak berlaku lagi
        });
 
        session()->forget('password_reset');
        session()->put('password_reset_done', ['email' => $user->email, 'at' => now()->timestamp]);
 
        return redirect()->route('password.done');
    }
 
    /** Langkah 3: Kata Sandi Diperbarui. */
    public function done(): View|RedirectResponse
    {
        $done = session('password_reset_done');
 
        if (! $done) {
            return redirect()->route('login');
        }
 
        $updatedLabel = now()->timestamp - $done['at'] < 60
            ? 'Baru saja'
            : date('d/m/Y H:i', $done['at']) . ' WIB';
 
        return view('auth.reset-done', compact('done', 'updatedLabel'));
    }
 
    private function issueCode(User $user, string $channel): void
    {
        $code = (string) random_int(100000, 999999);
 
        // Satu baris per email. Kode disimpan sebagai hash, bukan teks asli.
        DB::table('password_reset_tokens')->updateOrInsert(
            ['email' => $user->email],
            ['token' => Hash::make($code), 'created_at' => now()],
        );
 
        $message = "Kode verifikasi BELOVED Anda: {$code}. Berlaku " . self::CODE_TTL_MINUTES
            . ' menit. Jangan berikan kode ini kepada siapa pun.';
 
        if ($channel === 'email') {
            Mail::raw($message, function ($mail) use ($user) {
                $mail->to($user->email)->subject('Kode verifikasi pemulihan akun BELOVED');
            });
        } else {
            // Simulasi WhatsApp / SMS: tidak ada gateway, pesan cukup dicatat ke log.
            Log::info("[SIMULASI WA/SMS] ke {$user->phone}: {$message}");
        }
    }
 
    /** Sama dengan AuthController: 0812-xxx atau 62812xxx menjadi +62812xxx. */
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
