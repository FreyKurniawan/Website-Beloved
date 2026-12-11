<?php

namespace Tests\Feature;

use App\Models\Address;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class AddressCrudTest extends TestCase
{
    use RefreshDatabase;

    private function payload(array $override = []): array
    {
        return array_merge([
            'label' => 'Kantor',
            'recipient_name' => 'Frey Kurniawan',
            'phone' => '+6281298421092',
            'address_line' => 'Jl. Jenderal Sudirman No. 1',
            'city' => 'Jakarta Pusat',
        ], $override);
    }

    public function test_alamat_pertama_otomatis_menjadi_utama(): void
    {
        $user = User::factory()->create(['role' => 'customer']);

        $this->actingAs($user)->post(route('addresses.store'), $this->payload())
            ->assertRedirect(route('addresses.index'));

        $this->assertDatabaseHas('addresses', ['user_id' => $user->id, 'label' => 'Kantor', 'is_primary' => true]);
    }

    public function test_alamat_dapat_diubah_dan_dijadikan_utama(): void
    {
        $user = User::factory()->create(['role' => 'customer']);
        $first = $user->addresses()->create($this->payload(['label' => 'Rumah', 'is_primary' => true]));
        $second = $user->addresses()->create($this->payload(['label' => 'Kantor', 'is_primary' => false]));

        $this->actingAs($user)
            ->put(route('addresses.update', $second), $this->payload(['label' => 'Kantor Baru', 'is_primary' => '1']))
            ->assertRedirect(route('addresses.index'));

        $this->assertTrue($second->refresh()->is_primary);
        $this->assertFalse($first->refresh()->is_primary);
        $this->assertSame('Kantor Baru', $second->label);
    }

    public function test_menghapus_alamat_utama_mempromosikan_alamat_lain(): void
    {
        $user = User::factory()->create(['role' => 'customer']);
        $primary = $user->addresses()->create($this->payload(['is_primary' => true]));
        $other = $user->addresses()->create($this->payload(['label' => 'Rumah', 'is_primary' => false]));

        $this->actingAs($user)->delete(route('addresses.destroy', $primary))
            ->assertRedirect(route('addresses.index'));

        $this->assertModelMissing($primary);
        $this->assertTrue($other->refresh()->is_primary);
    }

    public function test_pelanggan_tidak_bisa_mengubah_alamat_orang_lain(): void
    {
        $owner = User::factory()->create(['role' => 'customer']);
        $intruder = User::factory()->create(['role' => 'customer']);
        $address = $owner->addresses()->create($this->payload());

        $this->actingAs($intruder)->put(route('addresses.update', $address), $this->payload())->assertForbidden();
        $this->actingAs($intruder)->delete(route('addresses.destroy', $address))->assertForbidden();
    }

    public function test_api_login_mengembalikan_token(): void
    {
        $user = User::factory()->create(['role' => 'customer', 'password' => 'Customer123!']);

        $this->postJson('/api/login', ['email' => $user->email, 'password' => 'Customer123!'])
            ->assertOk()
            ->assertJsonStructure(['token', 'token_type', 'user' => ['id', 'email', 'role']]);

        $this->postJson('/api/login', ['email' => $user->email, 'password' => 'salah'])
            ->assertStatus(422)
            ->assertJsonValidationErrors('email');
    }

    public function test_api_alamat_memerlukan_token(): void
    {
        $this->getJson('/api/addresses')->assertUnauthorized();
    }

    public function test_api_alamat_crud_lengkap(): void
    {
        $user = User::factory()->create(['role' => 'customer']);
        Sanctum::actingAs($user);

        $id = $this->postJson('/api/addresses', $this->payload())
            ->assertCreated()
            ->assertJsonPath('data.label', 'Kantor')
            ->json('data.id');

        $this->getJson('/api/addresses')->assertOk()->assertJsonCount(1, 'data');
        $this->getJson("/api/addresses/{$id}")->assertOk()->assertJsonPath('data.city', 'Jakarta Pusat');

        $this->putJson("/api/addresses/{$id}", $this->payload(['city' => 'Bandung']))
            ->assertOk()->assertJsonPath('data.city', 'Bandung');

        $this->deleteJson("/api/addresses/{$id}")->assertNoContent();
        $this->getJson("/api/addresses/{$id}")->assertNotFound();
    }

    public function test_api_validasi_alamat_mengembalikan_422(): void
    {
        Sanctum::actingAs(User::factory()->create(['role' => 'customer']));

        $this->postJson('/api/addresses', [])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['label', 'recipient_name', 'phone', 'address_line', 'city']);
    }

    public function test_api_tidak_membuka_alamat_pelanggan_lain(): void
    {
        $owner = User::factory()->create(['role' => 'customer']);
        $address = $owner->addresses()->create($this->payload());

        Sanctum::actingAs(User::factory()->create(['role' => 'customer']));

        $this->getJson("/api/addresses/{$address->id}")->assertNotFound();
        $this->deleteJson("/api/addresses/{$address->id}")->assertNotFound();
    }
}
