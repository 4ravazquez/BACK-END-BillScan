<?php

namespace Tests\Feature;

use Tests\TestCase;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

class UserCreationTest extends TestCase
{
    use RefreshDatabase;

    private function loginAndGetToken(): string
    {
        $user = User::factory()->create([
            'password' => bcrypt('password'),
        ]);

        $loginResponse = $this->postJson('/api/login', [
            'email' => $user->email,
            'password' => 'password',
        ]);

        $loginResponse->assertOk();

        $this->assertNotNull($loginResponse->json('token'));

        return $loginResponse->json('token');
    }

    // =========================
    // TEST GET
    // =========================

    public function test_index_returns_users_structure(): void
    {
        $token = $this->loginAndGetToken();

        User::factory()->create([
            'name' => 'Usuario Test',
            'email' => 'usuario@test.com',
        ]);

        $response = $this->withToken($token)->getJson('/api/users');

        $response->assertStatus(200)
                 ->assertJsonStructure([
                    '*' => [
                        'id',
                        'name',
                        'email',
                    ]
                 ])
                 ->assertJsonFragment([
                    'name' => 'Usuario Test',
                    'email' => 'usuario@test.com',
                 ]);
    }

    public function test_show_returns_404_if_user_not_found(): void
    {
        $token = $this->loginAndGetToken();

        $response = $this->withToken($token)->getJson('/api/users/99999');

        $response->assertStatus(404)
                 ->assertJson([
                    'message' => 'Usuario no encontrado',
                 ]);
    }

    public function test_show_returns_user(): void
    {
        $token = $this->loginAndGetToken();

        $user = User::factory()->create([
            'name' => 'Usuario Test',
            'email' => 'usuario@test.com',
        ]);

        $response = $this->withToken($token)->getJson("/api/users/{$user->id}");

        $response->assertStatus(200)
                 ->assertJson([
                    'id' => $user->id,
                    'name' => 'Usuario Test',
                    'email' => 'usuario@test.com',
                 ]);
    }

    // =========================
    // TEST CREATE
    // =========================

    public function test_cant_access_create_user_if_user_isnt_logged(): void
    {
        $response = $this->postJson('/api/users');

        $response->assertStatus(401)
                 ->assertJson([
                    'message' => 'Unauthenticated.',
                 ]);
    }

    public function test_user_can_not_create_user_with_empty_body(): void
    {
        $token = $this->loginAndGetToken();

        $response = $this->withToken($token)->postJson('/api/users', []);

        $response->assertStatus(422)
                 ->assertJsonValidationErrors([
                    'name',
                    'email',
                    'password',
                 ])
                 ->assertJson([
                    'errors' => [
                    'name' => [
                        'The name field is required.'
                    ],
                    'email' => [
                        'The email field is required.'
                    ],
                    'password' => [
                        'The password field is required.'
                    ],
                 ]
                ]);
    }

    public function test_user_can_not_create_user_without_name(): void
    {
        $token = $this->loginAndGetToken();

        $response = $this->withToken($token)->postJson('/api/users', [
            'email' => 'usuario@test.com',
            'password' => 'password123',
            'password_confirmation' => 'password123',
        ]);

        $response->assertStatus(422)
                 ->assertJsonValidationErrors([
                    'name',
                 ])
                 ->assertJson([
                 'errors' => [
                     'name' => [
                         'The name field is required.'
                     ]
                  ]
                 ]);
    }

    public function test_user_can_not_create_user_without_email(): void
    {
        $token = $this->loginAndGetToken();

        $response = $this->withToken($token)->postJson('/api/users', [
            'name' => 'Usuario',
            'password' => 'password123',
            'password_confirmation' => 'password123',
        ]);

        $response->assertStatus(422)
                 ->assertJsonValidationErrors([
                    'email',
                 ])
                 ->assertJson([
                 'errors' => [
                     'email' => [
                         'The email field is required.'
                     ]
                  ]
                 ]);
    }

    public function test_user_can_not_create_user_without_password(): void
    {
        $token = $this->loginAndGetToken();

        $response = $this->withToken($token)->postJson('/api/users', [
            'name' => 'Usuario',
            'email' => 'usuario@test.com',
        ]);

        $response->assertStatus(422)
                 ->assertJsonValidationErrors([
                    'password',
                 ])
                 ->assertJson([
                 'errors' => [
                     'password' => [
                         'The password field is required.'
                     ]
                  ]
                 ]);
    }

    public function test_email_must_be_valid(): void
    {
        $token = $this->loginAndGetToken();

        $response = $this->withToken($token)->postJson('/api/users', [
            'name' => 'Usuario',
            'email' => 'correo-invalido',
            'password' => 'password123',
            'password_confirmation' => 'password123',
        ]);

        $response->assertStatus(422)
                 ->assertJsonValidationErrors([
                    'email',
                 ])
                 ->assertJson([
                    'errors' => [
                    'email' => [
                        'The email field must be a valid email address.' 
                    ],
                 ]
                ]);
    }

    public function test_password_must_have_at_least_8_characters(): void
    {
        $token = $this->loginAndGetToken();

        $response = $this->withToken($token)->postJson('/api/users', [
            'name' => 'Usuario',
            'email' => 'usuario@test.com',
            'password' => '123',
            'password_confirmation' => '123',
        ]);

        $response->assertStatus(422)
                 ->assertJsonValidationErrors([
                    'password',
                 ])
                 ->assertJson([
                    'errors' => [
                    'password' => [
                        'The password field must be at least 8 characters.' 
                    ],
                 ]
                ]);
    }

    public function test_password_confirmation_must_match(): void
    {
        $token = $this->loginAndGetToken();

        $response = $this->withToken($token)->postJson('/api/users', [
            'name' => 'Usuario',
            'email' => 'usuario@test.com',
            'password' => 'password123',
            'password_confirmation' => 'password456',
        ]);

        $response->assertStatus(422)
                 ->assertJsonValidationErrors([
                    'password',
                 ])
                 ->assertJson([
                    'errors' => [
                    'password' => [
                        'The password field confirmation does not match.' 
                    ],
                 ]
                ]);
    }

    public function test_cannot_create_user_with_existing_email(): void
    {
        $token = $this->loginAndGetToken();

        User::factory()->create([
            'email' => 'usuario@test.com',
        ]);

        $response = $this->withToken($token)->postJson('/api/users', [
            'name' => 'Usuario Nuevo',
            'email' => 'usuario@test.com',
            'password' => 'password123',
            'password_confirmation' => 'password123',
        ]);

        $response->assertStatus(422)
                 ->assertJsonValidationErrors([
                    'email',
                 ]); 
    }


    public function test_user_can_create_user_successfully(): void
    {
        $token = $this->loginAndGetToken();

        $data = [
            'name' => 'Usuario Nuevo',
            'email' => 'nuevo@test.com',
            'password' => 'password123',
            'password_confirmation' => 'password123',
        ];

        $response = $this->withToken($token)->postJson('/api/users', $data);

        $response->assertStatus(201)
                 ->assertJsonStructure([
                    'id',
                    'name',
                    'email',
                 ]);

        $this->assertDatabaseHas('users', [
            'name' => 'Usuario Nuevo',
            'email' => 'nuevo@test.com',
        ]);
    }

    // =========================
    // TEST PUT - PATCH
    // =========================

    public function test_update_returns_404_if_user_does_not_exist(): void
    {
        $token = $this->loginAndGetToken();

        $response = $this->withToken($token)->putJson('/api/users/99999', [
            'name' => 'Nuevo Nombre',
            'email' => 'nuevo@test.com',
            'password' => 'password123',
            'password_confirmation' => 'password123',
        ]);

        $response->assertStatus(404)
                 ->assertJson([
                    'message' => 'Usuario no encontrado',
                 ]);
    }

    public function test_update_fails_validation_when_required_fields_are_missing(): void
    {
        $token = $this->loginAndGetToken();

        $user = User::factory()->create();

        $response = $this->withToken($token)->putJson("/api/users/{$user->id}", []);

        $response->assertStatus(422)
                 ->assertJsonValidationErrors([
                    'name',
                    'email',
                    'password',
                 ])
                 ->assertJson([
                    'errors' => [
                    'name' => [
                        'The name field is required.'
                    ],
                    'email' => [
                        'The email field is required.'
                    ],
                    'password' => [
                        'The password field is required.'
                    ],
                 ]
                ]); 
    }

    public function test_update_fails_when_email_is_invalid(): void
    {
        $token = $this->loginAndGetToken();

        $user = User::factory()->create();

        $response = $this->withToken($token)->putJson("/api/users/{$user->id}", [
            'name' => 'Usuario Actualizado',
            'email' => 'correo-invalido',
            'password' => 'password123',
            'password_confirmation' => 'password123',
        ]);

        $response->assertStatus(422)
                 ->assertJsonValidationErrors([
                    'email',
                 ])
                  ->assertJson([
                    'errors' => [
                    'email' => [
                        'The email field must be a valid email address.' 
                    ],
                 ]
                ]);
    }

    public function test_update_fails_when_password_confirmation_does_not_match(): void
    {
        $token = $this->loginAndGetToken();

        $user = User::factory()->create();

        $response = $this->withToken($token)->putJson("/api/users/{$user->id}", [
            'name' => 'Usuario Actualizado',
            'email' => 'actualizado@test.com',
            'password' => 'password123',
            'password_confirmation' => 'password999',
        ]);

        $response->assertStatus(422)
                 ->assertJsonValidationErrors([
                    'password',
                 ])
                 ->assertJson([
                    'errors' => [
                    'password' => [
                        'The password field confirmation does not match.'
                    ],
                 ]
                ]); 
    }

    public function test_update_user_successfully(): void
    {
        $token = $this->loginAndGetToken();

        $user = User::factory()->create([
            'name' => 'Original',
            'email' => 'original@test.com',
        ]);

        $response = $this->withToken($token)->putJson("/api/users/{$user->id}", [
            'name' => 'Actualizado',
            'email' => 'actualizado@test.com',
            'password' => 'password123',
            'password_confirmation' => 'password123',
        ]);

        $response->assertStatus(201)
                 ->assertJsonPath('name', 'Actualizado')
                 ->assertJsonPath('email', 'actualizado@test.com');

        $this->assertDatabaseHas('users', [
            'id' => $user->id,
            'name' => 'Actualizado',
            'email' => 'actualizado@test.com',
        ]);
    }

    // =========================
    // TEST DELETE
    // =========================

    public function test_delete_returns_404_if_user_does_not_exist(): void
    {
        $token = $this->loginAndGetToken();

        $response = $this->withToken($token)->deleteJson('/api/users/99999');

        $response->assertStatus(404)
                 ->assertJson([
                    'message' => 'Usuario no encontrado',
                 ]);
    }

    public function test_delete_user_successfully(): void
    {
        $token = $this->loginAndGetToken();

        $user = User::factory()->create();

        $response = $this->withToken($token)->deleteJson("/api/users/{$user->id}");

        $response->assertStatus(204); 

        $this->assertDatabaseMissing('users', [
            'id' => $user->id,
        ]);
    }
}