<?php

namespace Tests\Feature;

use App\Models\Buku;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_user_can_register_login_and_logout(): void
    {
        $payload = [
            'name' => 'Ayu',
            'email' => 'ayu@example.com',
            'password' => 'password123',
            'password_confirmation' => 'password123',
        ];

        $registration = $this->postJson('/api/register', $payload)
            ->assertCreated()
            ->assertJsonStructure(['user' => ['id', 'name', 'email'], 'token']);

        $this->withToken($registration->json('token'))
            ->getJson('/api/buku')
            ->assertOk();

        $login = $this->postJson('/api/login', [
            'email' => 'ayu@example.com',
            'password' => 'password123',
        ])->assertOk()->assertJsonStructure(['user', 'token']);

        $this->withToken($login->json('token'))->postJson('/api/logout')
            ->assertOk()
            ->assertJsonPath('message', 'Berhasil logout.');

        $this->assertDatabaseCount('personal_access_tokens', 1);
    }

    public function test_buku_endpoints_require_authentication(): void
    {
        $this->getJson('/api/buku')->assertUnauthorized();
        $this->getJson('/api/buku/1')->assertUnauthorized();
        $this->postJson('/api/buku', [])->assertUnauthorized();
        $this->patchJson('/api/buku/1', [])->assertUnauthorized();
        $this->deleteJson('/api/buku/1')->assertUnauthorized();
    }

    public function test_auth_endpoints_return_json_validation_errors(): void
    {
        $this->postJson('/api/register', [])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['name', 'email', 'password']);

        $this->postJson('/api/login', ['email' => 'bukan-email', 'password' => ''])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['email', 'password']);
    }

    public function test_authenticated_user_can_create_read_update_and_delete_their_buku(): void
    {
        $user = User::factory()->create();
        $this->withToken($user->createToken('feature-test')->plainTextToken);

        $created = $this->postJson('/api/buku', [
            'judul' => 'Laravel Dasar',
            'penulis' => 'Dewi',
            'stok' => 3,
        ])->assertCreated()->assertJsonPath('user_id', $user->id);

        $id = $created->json('id');

        $this->getJson('/api/buku')->assertOk()->assertJsonCount(1);
        $this->getJson("/api/buku/{$id}")->assertOk()->assertJsonPath('judul', 'Laravel Dasar');
        $this->patchJson("/api/buku/{$id}", ['stok' => 5])->assertOk()->assertJsonPath('stok', 5);
        $this->deleteJson("/api/buku/{$id}")->assertOk();

        $this->assertDatabaseMissing('bukus', ['id' => $id]);
    }

    public function test_validation_rejects_invalid_buku_data(): void
    {
        $this->actingAs(User::factory()->create(), 'sanctum');

        $this->postJson('/api/buku', [
            'judul' => '',
            'penulis' => 'Dewi',
            'stok' => -1,
        ])->assertUnprocessable()->assertJsonValidationErrors(['judul', 'stok']);

        $buku = $this->withToken(User::query()->latest('id')->firstOrFail()->createToken('update-test')->plainTextToken)
            ->postJson('/api/buku', [
                'judul' => 'Valid',
                'penulis' => 'Dewi',
                'stok' => 1,
            ])->assertCreated();

        $this->patchJson('/api/buku/'.$buku->json('id'), ['stok' => -1])
            ->assertUnprocessable()
            ->assertJsonPath('errors.stok.0', 'Stok buku tidak boleh kurang dari 0.');
    }

    public function test_user_cannot_change_or_delete_another_users_buku(): void
    {
        $owner = User::factory()->create();
        $buku = Buku::create([
            'judul' => 'Buku privat',
            'penulis' => 'Dewi',
            'stok' => 1,
            'user_id' => $owner->id,
        ]);

        $this->withToken(User::factory()->create()->createToken('other-user')->plainTextToken);
        $this->patchJson("/api/buku/{$buku->id}", ['judul' => 'Diubah'])->assertForbidden();
        $this->deleteJson("/api/buku/{$buku->id}")->assertForbidden();
    }
}
