<?php
 
namespace Tests\Feature;
 
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;
 
class AuthTest extends TestCase
{
    use RefreshDatabase;
 
    public function test_customer_bisa_login_lewat_tab_customer(): void
    {
        $user = User::factory()->create(['role' => 'customer', 'password' => 'Customer123!']);
 
        $response = $this->post('/login', [
            'login' => $user->email, 'password' => 'Customer123!', 'tab' => 'customer',
        ]);
 
        $response->assertRedirect(route('home'));
        $this->assertAuthenticatedAs($user);
    }
 
    public function test_customer_tidak_bisa_login_lewat_tab_admin(): void
    {
        $user = User::factory()->create(['role' => 'customer', 'password' => 'Customer123!']);
 
        $response = $this->from('/login?tab=admin')->post('/login', [
            'login' => $user->email, 'password' => 'Customer123!', 'tab' => 'admin',
        ]);
 
        $response->assertSessionHasErrors('login');
        $this->assertGuest();
    }
 
    public function test_admin_login_diarahkan_ke_dashboard(): void
    {
        $admin = User::factory()->create(['role' => 'admin', 'password' => 'Admin12345!']);
 
        $this->post('/login', [
            'login' => $admin->email, 'password' => 'Admin12345!', 'tab' => 'admin',
        ])->assertRedirect(route('admin.dashboard'));
    }
 
    public function test_customer_mendapat_403_di_halaman_admin(): void
    {
        $user = User::factory()->create(['role' => 'customer']);
 
        $this->actingAs($user)->get('/admin')->assertForbidden();
    }
 
    public function test_tamu_diarahkan_ke_login_saat_buka_admin(): void
    {
        $this->get('/admin')->assertRedirect(route('login'));
    }
 
    public function test_registrasi_membuat_customer_tier_satu(): void
    {
        $this->post('/daftar', [
            'name' => 'Tester Baru', 'email' => 'baru@beloved.test', 'phone' => '081200000777',
            'password' => 'Rahasia123', 'password_confirmation' => 'Rahasia123', 'terms' => '1',
        ])->assertRedirect(route('home'));
 
        $this->assertDatabaseHas('users', [
            'email' => 'baru@beloved.test', 'role' => 'customer', 'tier' => 1, 'phone' => '+6281200000777',
        ]);
    }
 
    public function test_registrasi_wajib_menyetujui_syarat(): void
    {
        $this->post('/daftar', [
            'name' => 'Tanpa Syarat', 'email' => 'tanpa@beloved.test', 'phone' => '081200000555',
            'password' => 'Rahasia123', 'password_confirmation' => 'Rahasia123',
        ])->assertSessionHasErrors('terms');
 
        $this->assertDatabaseMissing('users', ['email' => 'tanpa@beloved.test']);
    }
 
    public function test_pelanggan_dapat_memperbarui_profil(): void
    {
        $user = User::factory()->create(['role' => 'customer']);
 
        $this->actingAs($user)->put('/akun/profil', [
            'name' => 'Nama Baru', 'email' => $user->email, 'phone' => '081200000321', 'favorite_size' => 'XL',
        ])->assertSessionHas('status');
 
        $this->assertSame('XL', $user->fresh()->favorite_size);
        $this->assertSame('+6281200000321', $user->fresh()->phone);
    }
 
    public function test_ganti_sandi_membutuhkan_sandi_lama_yang_benar(): void
    {
        $user = User::factory()->create(['role' => 'customer', 'password' => 'Lama12345']);
 
        $this->actingAs($user)->put('/akun/sandi', [
            'current_password' => 'salah', 'password' => 'Baru12345', 'password_confirmation' => 'Baru12345',
        ])->assertSessionHasErrors('current_password');
 
        $this->actingAs($user)->put('/akun/sandi', [
            'current_password' => 'Lama12345', 'password' => 'Baru12345', 'password_confirmation' => 'Baru12345',
        ])->assertSessionHas('status');
    }
 
    public function test_admin_dapat_membuka_pengaturan_akun_dan_pelanggan_tidak(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $customer = User::factory()->create(['role' => 'customer']);
 
        $this->actingAs($admin)->get('/admin/akun')->assertOk()->assertSee('Pemilik Toko');
        $this->actingAs($customer)->get('/admin/akun')->assertForbidden();
    }
}
