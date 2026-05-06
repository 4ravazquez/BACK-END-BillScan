<?php

namespace Tests\Feature;

use Tests\TestCase;
use App\Models\User;
use App\Models\Empresa;
use Illuminate\Foundation\Testing\RefreshDatabase;

class EmpresaTest extends TestCase
{
    use RefreshDatabase;

    private function loginAndGetToken(): string
    {
        $user = User::factory()->create([
            'password' => 'password',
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

    public function test_index_returns_empresas_structure(): void
    {
        $token = $this->loginAndGetToken();

        Empresa::factory()->create([
            'name' => 'Empresa Test',
        ]);

        $response = $this->withToken($token)->getJson('/api/empresas');

        $response->assertStatus(200)
                 ->assertJsonStructure([
                    '*' => [
                        'id',
                        'name',
                    ]
                 ])
                 ->assertJsonFragment([
                    'name' => 'Empresa Test',
                 ]);
    }

    public function test_show_returns_404_if_empresa_not_found(): void
    {
        $token = $this->loginAndGetToken();

        $response = $this->withToken($token)->getJson('/api/empresas/99999');

        $response->assertStatus(404)
                 ->assertJson([
                    'message' => 'Empresa no encontrada',
                 ]);
    }

    public function test_show_returns_empresa(): void
    {
        $token = $this->loginAndGetToken();

        $empresa = Empresa::factory()->create([
            'name' => 'Empresa Test',
        ]);

        $response = $this->withToken($token)->getJson("/api/empresas/{$empresa->id}");

        $response->assertStatus(200)
                 ->assertJson([
                    'id' => $empresa->id,
                    'name' => 'Empresa Test',
                 ]);
    }

    // =========================
    // TEST CREATE
    // =========================

    public function test_cant_access_create_empresa_if_user_isnt_logged(): void
    {
        $response = $this->postJson('/api/empresas');

        $response->assertStatus(401)
                 ->assertJson([
                    'message' => 'Unauthenticated.',
                 ]);
    }

    public function test_user_can_not_create_empresa_with_empty_body(): void
    {
        $token = $this->loginAndGetToken();

        $response = $this->withToken($token)->postJson('/api/empresas', []);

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

    /* public function test_user_can_not_create_empresa_without_name(): void
    {
        $token = $this->loginAndGetToken();

        $response = $this->withToken($token)->postJson('/api/empresas', []);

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
    } */

    public function test_name_must_not_exceed_200_characters(): void
    {
        $token = $this->loginAndGetToken();

        $response = $this->withToken($token)->postJson('/api/empresas', [
            'name' => str_repeat('a', 201),
        ]);

        $response->assertStatus(422)
                 ->assertJsonValidationErrors([
                    'name',
                 ]); // añadir mensaje?
    }

    /* public function test_cannot_create_empresa_with_existing_name(): void
    {
        $token = $this->loginAndGetToken();

        Empresa::factory()->create([
            'name' => 'Empresa Test',
        ]);

        $response = $this->withToken($token)->postJson('/api/empresas', [
            'name' => 'Empresa Test',
        ]);

        $response->assertStatus(400)
                 ->assertJson([
                    'message' => 'Esta empresa ya existe',
                 ]);
    } */ // Creo que no está contemplado

    public function test_user_can_create_empresa_successfully(): void
    {
        $token = $this->loginAndGetToken();

        $data = [
            'name' => 'Empresa Nueva',
        ];

        $response = $this->withToken($token)->postJson('/api/empresas', $data);

        $response->assertStatus(201)
                 ->assertJsonStructure([
                    'id',
                    'name',
                 ]);

        $this->assertDatabaseHas('empresas', [
            'name' => 'Empresa Nueva',
        ]);
    }

    // =========================
    // TEST PUT - PATCH
    // =========================

    public function test_update_returns_404_if_empresa_does_not_exist(): void
    {
        $token = $this->loginAndGetToken();

        $response = $this->withToken($token)->putJson('/api/empresas/99999', [
            'name' => 'Nuevo Nombre',
        ]);

        $response->assertStatus(404)
                 ->assertJson([
                    'message' => 'Empresa no encontrada',
                 ]);
    }

    public function test_update_fails_validation_when_required_fields_are_missing(): void
    {
        $token = $this->loginAndGetToken();

        $empresa = Empresa::factory()->create();

        $response = $this->withToken($token)->putJson("/api/empresas/{$empresa->id}", []);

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

    public function test_update_fails_when_name_exceeds_200_characters(): void
    {
        $token = $this->loginAndGetToken();

        $empresa = Empresa::factory()->create();

        $response = $this->withToken($token)->putJson("/api/empresas/{$empresa->id}", [
            'name' => str_repeat('a', 201),
        ]);

        $response->assertStatus(422)
                 ->assertJsonValidationErrors([
                    'name', //mensaje??
                 ]);
    }

    public function test_update_empresa_successfully(): void
    {
        $token = $this->loginAndGetToken();

        $empresa = Empresa::factory()->create([
            'name' => 'Empresa Original',
        ]);

        $response = $this->withToken($token)->putJson("/api/empresas/{$empresa->id}", [
            'name' => 'Empresa Actualizada',
        ]);

        $response->assertStatus(201)
                 ->assertJsonPath('name', 'Empresa Actualizada');

        $this->assertDatabaseHas('empresas', [
            'id' => $empresa->id,
            'name' => 'Empresa Actualizada',
        ]);
    }

    // =========================
    // TEST DELETE
    // =========================

    public function test_delete_returns_404_if_empresa_does_not_exist(): void
    {
        $token = $this->loginAndGetToken();

        $response = $this->withToken($token)->deleteJson('/api/empresas/99999');

        $response->assertStatus(404)
                 ->assertJson([
                    'message' => 'Empresa no encontrada',
                 ]);
    }

    public function test_delete_empresa_successfully(): void
    {
        $token = $this->loginAndGetToken();

        $empresa = Empresa::factory()->create();

        $response = $this->withToken($token)->deleteJson("/api/empresas/{$empresa->id}");

        $response->assertStatus(204); // No debería ser 200 y mensaje de eliminado correctamente?

        $this->assertDatabaseMissing('empresas', [
            'id' => $empresa->id,
        ]);
    }
}