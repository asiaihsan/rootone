<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AuthTest extends TestCase
{
    use RefreshDatabase;

    public function test_a_user_can_register(): void
    {
        $this->postJson('/api/v1/auth/register', ['name' => 'Sara', 'email' => 'sara@example.com', 'password' => 'password'])
            ->assertCreated()
            ->assertJsonPath('data.email', 'sara@example.com')
            ->assertJsonMissingPath('data.password');
    }

    public function test_register_rejects_bad_input(): void
    {
        $this->postJson('/api/v1/auth/register', ['email' => 'nope', 'password' => '123'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['name', 'email', 'password']);
    }

    public function test_login_returns_a_working_token(): void
    {
        $user = User::factory()->create();

        $token = $this->postJson('/api/v1/auth/login', ['email' => $user->email, 'password' => 'password'])
            ->assertOk()
            ->json('token');

        $this->withToken($token)->getJson('/api/v1/auth/me')->assertOk()->assertJsonPath('data.id', $user->id);
    }

    public function test_login_rejects_a_wrong_password(): void
    {
        $user = User::factory()->create();

        $this->postJson('/api/v1/auth/login', ['email' => $user->email, 'password' => 'wrong'])->assertUnauthorized();
    }

    public function test_logout_deletes_the_token(): void
    {
        $user = User::factory()->create();

        $this->withToken($user->createToken('api')->plainTextToken)->postJson('/api/v1/auth/logout')->assertNoContent();

        $this->assertSame(0, $user->tokens()->count());
    }

    // Plain get(), not getJson(): browsers and curl must get JSON errors too.
    public function test_errors_always_have_the_same_format(): void
    {
        $this->get('/api/v1/auth/me')->assertUnauthorized()->assertExactJson(['message' => 'Unauthenticated.', 'errors' => []]);
    }

    public function test_guests_are_limited_to_20_requests_per_minute(): void
    {
        $colors = ['foreground' => '#000', 'background' => '#FFF'];

        for ($i = 0; $i < 20; $i++) {
            $this->postJson('/api/v1/contrast/check', $colors)->assertOk();
        }

        $this->postJson('/api/v1/contrast/check', $colors)->assertTooManyRequests()->assertJsonStructure(['message', 'errors']);
    }

    public function test_users_are_limited_to_60_requests_per_minute(): void
    {
        $this->actingAs(User::factory()->create())->getJson('/api/v1/auth/me')
            ->assertOk()
            ->assertHeader('X-RateLimit-Limit', 60);
    }
}
