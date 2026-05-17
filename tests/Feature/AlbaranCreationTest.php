<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\DatabaseMigrations;
use Tests\TestCase;
use App\Models\User;
use App\Models\Empresa;
use App\Models\Producto;
use App\Models\Albaran;
use App\Models\AlbaranLinea;

class AlbaranCreationTest extends TestCase
{
    use DatabaseMigrations;

    protected string $token;
    protected User $user;
    protected Empresa $empresa;
    protected Producto $producto;

    protected function setUp(): void
    {
        parent::setUp();

        // Usuario autenticado
        $this->user = User::factory()->create([
            'password' => bcrypt('password'),
        ]);

        $loginResponse = $this->postJson('/api/login', [
            'email' => $this->user->email,
            'password' => 'password',
        ]);

        $this->token = $loginResponse->json('token');

        // Empresa
        $this->empresa = Empresa::factory()->create();

        // Producto (por si luego se usan líneas)
        $this->producto = Producto::factory()->create();
    }

    // =========================
    // TEST GET
    // =========================

    public function test_index_returns_albaranes(): void
    {
        Albaran::factory()->create([
            'date' => now(),
            'empresa_id' => $this->empresa->id,
            'user_id' => $this->user->id,
            'bill_number' => 'ALB-873',
        ]);

        $response = $this->withToken($this->token)
            ->getJson('/api/albaranes');

        $response->assertStatus(200)
            ->assertJsonStructure([
                '*' => [
                    'id',
                    'date',
                    'empresa_id',
                    'user_id',
                    'bill_number',
                    'total',
                ]
            ]);
    }

    public function test_show_returns_404_if_not_found(): void
    {
        $response = $this->withToken($this->token)
            ->getJson('/api/albaranes/99999');

        $response->assertStatus(404)
            ->assertJson([
                'message' => 'Albaran no encontrado',
            ]);
    }

    public function test_show_returns_albaran(): void
    {
        $albaran = Albaran::factory()->create([
            'date' => now(),
            'empresa_id' => $this->empresa->id,
            'user_id' => $this->user->id,
            'bill_number' => 'ALB-873',
        ]);

        $response = $this->withToken($this->token)
            ->getJson("/api/albaranes/{$albaran->id}");

        $response->assertStatus(200)
            ->assertJson([
                'id' => $albaran->id,
                'empresa_id' => $this->empresa->id,
                'user_id' => $this->user->id,
                'bill_number' => $albaran->bill_number,
                'total' => $albaran->total,
            ]);
    }

    // =========================
    // TEST CREATE
    // =========================

    public function test_cant_create_without_auth(): void
    {
        $response = $this->postJson('/api/albaranes');

        $response->assertStatus(401);
    } // Falla

    public function test_validation_fails_if_empty(): void
    {
        $response = $this->withToken($this->token)
            ->postJson('/api/albaranes', []);

        $response->assertStatus(422)
            ->assertJsonValidationErrors([
                'date',
                'empresa_id',
                'user_id',
                'bill_number',
            ])
            ->assertJson([
                'errors' => [
                    'bill_number' => [
                        'The bill number field is required.'
                    ],
                    'date' => [
                        'The date field is required.'
                    ],
                    'empresa_id' => [
                        'The empresa id field is required.'
                    ],
                    'user_id' => [
                        'The user id field is required.'
                    ]
                ]
            ]);
    }

    public function test_date_must_be_valid(): void
    {
        $response = $this->withToken($this->token)->postJson('/api/albaranes', [
            'date' => 'no-es-fecha',
            'empresa_id' => $this->empresa->id,
            'user_id' => $this->user->id,
            'bill_number' => 'ALB-873',
        ]);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['date'])
            ->assertJson([
                'errors' => [
                    'date' => [
                        'The date field must be a valid date.'
                    ]
                ]
            ]);
    }

    public function test_can_create_albaran_successfully(): void
    {
        $data = [
            'date' => now()->toDateString(),
            'empresa_id' => $this->empresa->id,
            'user_id' => $this->user->id,
            'bill_number' => 'ALB-873',
        ];

        $response = $this->withToken($this->token)
            ->postJson('/api/albaranes', $data);

        $response->assertStatus(201)
            ->assertJsonStructure([
                'id',
                'date',
                'empresa_id',
                'user_id',
                'bill_number',
            ]);

        $dataResponse = $response->json();

        $this->assertDatabaseHas('albaranes', [
            'empresa_id' => $this->empresa->id,
            'user_id' => $this->user->id,
            'bill_number' => $dataResponse['bill_number'],
            'date' => $dataResponse['date'],
        ]);
    }

    // =========================
    // TEST UPDATE
    // =========================

    public function test_update_returns_404_if_not_found(): void
    {
        $response = $this->withToken($this->token)
            ->putJson('/api/albaranes/99999', [
                'date' => now(),
                'empresa_id' => $this->empresa->id,
                'user_id' => $this->user->id,
                'bill_number' => 'ALB-873',
            ]);

        $response->assertStatus(404)
            ->assertJson([
                'message' => 'Albaran no encontrado',
            ]);
    }

    public function test_update_fails_validation(): void
    {
        $albaran = Albaran::factory()->create([
            'empresa_id' => $this->empresa->id,
            'user_id' => $this->user->id,
        ]);

        $response = $this->withToken($this->token)
            ->putJson("/api/albaranes/{$albaran->id}", []);

        $response->assertStatus(422)
            ->assertJsonValidationErrors([
                'date',
                'empresa_id',
                'user_id',
            ])
            ->assertJson([
                'errors' => [
                    'date' => [
                        'The date field is required.'
                    ]
                ]
            ]);
    }

    public function test_update_fails_if_empresa_not_exists(): void
    {
        $albaran = Albaran::factory()->create([
            'empresa_id' => $this->empresa->id,
            'user_id' => $this->user->id,
        ]);

        $response = $this->withToken($this->token)
            ->putJson("/api/albaranes/{$albaran->id}", [
                'date' => now(),
                'empresa_id' => 99999,
                'user_id' => $this->user->id,
            ]);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['empresa_id'])
            ->assertJson([
                'errors' => [
                    'empresa_id' => [
                        'The selected empresa id is invalid.'
                    ]
                ]
            ]);
    }

    public function test_update_successfully(): void
    {
        $albaran = Albaran::factory()->create([
            'empresa_id' => $this->empresa->id,
            'user_id' => $this->user->id,
        ]);

        $newEmpresa = Empresa::factory()->create();

        $response = $this->withToken($this->token)
            ->putJson("/api/albaranes/{$albaran->id}", [
                'date' => now()->addDay()->toDateString(),
                'empresa_id' => $newEmpresa->id,
                'user_id' => $this->user->id,
            ]);

        $response->assertStatus(201)
            ->assertJsonPath('empresa_id', $newEmpresa->id);

        $this->assertDatabaseHas('albaranes', [
            'id' => $albaran->id,
            'empresa_id' => $newEmpresa->id,
        ]);
    }

    // =========================
    // TEST DELETE
    // =========================

    public function test_delete_returns_404_if_not_found(): void
    {
        $response = $this->withToken($this->token)
            ->deleteJson('/api/albaranes/99999');

        $response->assertStatus(404);
    }

    public function test_delete_successfully(): void
    {
        $albaran = Albaran::factory()->create([
            'empresa_id' => $this->empresa->id,
            'user_id' => $this->user->id,
        ]);

        // Creamos líneas asociadas (caso real)
        AlbaranLinea::factory()->create([
            'albaran_id' => $albaran->id,
            'producto_id' => $this->producto->id,
        ]);

        $response = $this->withToken($this->token)
            ->deleteJson("/api/albaranes/{$albaran->id}");

        $response->assertStatus(204);

        $this->assertDatabaseMissing('albaranes', [
            'id' => $albaran->id,
        ]);
    }
}