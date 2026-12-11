<?php
 
namespace Tests\Feature;
 
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;
 
class PasswordResetTest extends TestCase
{
    use RefreshDatabase;
 
    /** Minta kode lewat email, lalu ganti token dengan kode yang diketahui tes. */
    private function requestCode(User $user, string $code = '123456'): void
    {
        $this->post(route('password.email'), ['channel' => 'email', 'identity' => $user->email])
            ->assertRedirect(route('password.verify'));
 
        DB::table('password_reset_tokens')->where('email', $user->email)
            ->update(['token' => Hash::make($code)]);
    }
 
    private function submitCode(string $code, string $password = 'SandiBaru123!')
    {
        return $this->from(route('password.verify'))->put(route('password.update'), [
            'digits' => str_split($code),
            'password' => $password,
            'password_confirmation' => $password,
        ]);
    }
 
    public function test_login_menautkan_halaman_lupa_sandi(): void
    {
        $this->get(route('login'))->assertSee(route('password.request'));
        $this->get(route('password.request'))->assertOk()->assertSee('Lupa kata sandi');
    }
 
    public function test_langkah_2_tanpa_permintaan_kode_kembali_ke_langkah_1(): void
    {
        $this->get(route('password.verify'))->assertRedirect(route('password.request'));
        $this->get(route('password.done'))->assertRedirect(route('login'));
    }
 
    public function test_kirim_kode_menyimpan_token_dalam_bentuk_hash(): void
    {
        $user = User::factory()->create(['role' => 'customer']);
 
        $this->post(route('password.email'), ['channel' => 'email', 'identity' => $user->email])
            ->assertRedirect(route('password.verify'));
 
        $token = DB::table('password_reset_tokens')->where('email', $user->email)->value('token');
        $this->assertNotNull($token);
        $this->assertGreaterThan(6, strlen($token)); // hash, bukan 6 digit asli
 
        $this->get(route('password.verify'))->assertOk()->assertSee($user->email);
    }
 
    public function test_kirim_kode_lewat_nomor_hp(): void
    {
        $user = User::factory()->create(['role' => 'customer', 'phone' => '+6281200000001']);
 
        $this->post(route('password.email'), ['channel' => 'phone', 'identity' => '0812-0000-0001'])
            ->assertRedirect(route('password.verify'));
 
        $this->assertDatabaseHas('password_reset_tokens', ['email' => $user->email]);
    }
 
    public function test_email_tidak_terdaftar_tidak_membuat_token(): void
    {
        $this->post(route('password.email'), ['channel' => 'email', 'identity' => 'tidak.ada@beloved.test'])
            ->assertRedirect(route('password.verify'));
 
        $this->assertDatabaseCount('password_reset_tokens', 0);
        $this->submitCode('123456')->assertSessionHasErrors('code');
    }
 
    public function test_kode_benar_mengganti_sandi_dan_mencabut_token_api(): void
    {
        $user = User::factory()->create(['role' => 'customer', 'password' => 'SandiLama123!']);
        $user->createToken('postman');
        $this->requestCode($user);
 
        $this->submitCode('123456')->assertRedirect(route('password.done'));
 
        $this->assertTrue(Hash::check('SandiBaru123!', $user->fresh()->password));
        $this->assertDatabaseMissing('password_reset_tokens', ['email' => $user->email]);
        $this->assertSame(0, $user->tokens()->count());
 
        $this->get(route('password.done'))->assertOk()
            ->assertSee($user->email)
            ->assertSee('Baru saja');
    }
 
    public function test_kode_salah_ditolak_dan_sandi_tidak_berubah(): void
    {
        $user = User::factory()->create(['role' => 'customer', 'password' => 'SandiLama123!']);
        $this->requestCode($user);
 
        $this->submitCode('000000')->assertSessionHasErrors('code');
 
        $this->assertTrue(Hash::check('SandiLama123!', $user->fresh()->password));
    }
 
    public function test_kode_kedaluwarsa_setelah_10_menit(): void
    {
        $user = User::factory()->create(['role' => 'customer']);
        $this->requestCode($user);
 
        $this->travel(11)->minutes();
 
        $this->submitCode('123456')->assertSessionHasErrors('code');
    }
 
    public function test_lima_kali_salah_harus_minta_kode_baru(): void
    {
        $user = User::factory()->create(['role' => 'customer']);
        $this->requestCode($user);
 
        foreach (range(1, 4) as $i) {
            $this->submitCode('000000')->assertSessionHasErrors('code');
        }
 
        $this->submitCode('000000')->assertRedirect(route('password.request'));
        $this->assertDatabaseMissing('password_reset_tokens', ['email' => $user->email]);
    }
}
