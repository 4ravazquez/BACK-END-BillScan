<?php

namespace Tests\Feature;

use Tests\TestCase;
use App\Models\User;
use App\Models\Producto;
use App\Models\Albaran_linea;
use Illuminate\Foundation\Testing\RefreshDatabase;

class AlbaranLineaCreationTest extends TestCase
{
    use RefreshDatabase;

    protected string $token;
    protected Producto $producto;

    protected function setUp(): void
    {
        parent::setUp();

        // Crear usuario y autenticación
        $user = User::factory()->create([
            'password' => bcrypt('password'),
        ]);

        $loginResponse = $this->postJson('/api/login', [
            'email' => $user->email,
            'password' => 'password',
        ]);

        $this->token = $loginResponse->json('token');

        // Crear producto necesario para relaciones
        $this->producto = Producto::factory()->create();
    }

    // =========================
    // TEST GET
    // =========================

    public function test_index_returns_albaran_lineas(): void
    {
        Albaran_linea::factory()->create([
            'producto_id' => $this->producto->id,
            'unidades' => 2,
            'importe' => 20,
            'albaran_id' => 1,
        ]);

        $response = $this->withToken($this->token)->getJson('/api/albaran-lineas');

        $response->assertStatus(200)
                 ->assertJsonStructure([
                    '*' => [
                        'id',
                        'producto_id',
                        'unidades',
                        'importe',
                        'albaran_id',
                    ]
                 ]);
    }

    public function test_show_returns_404_if_not_found(): void
    {
        $response = $this->withToken($this->token)
                         ->getJson('/api/albaran-lineas/99999');

        $response->assertStatus(404)
                 ->assertJson([
                    'message' => 'Linea no encontrada',
                 ]);
    }

    public function test_show_returns_linea(): void
    {
        $linea = Albaran_linea::factory()->create([
            'producto_id' => $this->producto->id,
        ]);

        $response = $this->withToken($this->token)
                         ->getJson("/api/albaran-lineas/{$linea->id}");

        $response->assertStatus(200)
                 ->assertJson([
                    'id' => $linea->id,
                    'producto_id' => $this->producto->id,
                 ]);
    }

    // =========================
    // TEST CREATE
    // =========================

    public function test_cant_create_without_auth(): void
    {
        $response = $this->postJson('/api/albaran-lineas');

        $response->assertStatus(401);
    }

    public function test_validation_fails_if_empty(): void
    {
        $response = $this->withToken($this->token)
                         ->postJson('/api/albaran-lineas', []);

        $response->assertStatus(422)
                 ->assertJsonValidationErrors([
                    'producto_id',
                    'unidades',
                    'importe',
                    'albaran_id'
                 ]);
    }

    public function test_unidades_must_be_positive(): void
    {
        $response = $this->withToken($this->token)->postJson('/api/albaran-lineas', [
            'producto_id' => $this->producto->id,
            'unidades' => 0,
            'importe' => 10,
            'albaran_id' => 1,
        ]);

        $response->assertStatus(422)
                 ->assertJsonValidationErrors(['unidades']);
    }

    public function test_importe_must_be_positive(): void
    {
        $response = $this->withToken($this->token)->postJson('/api/albaran-lineas', [
            'producto_id' => $this->producto->id,
            'unidades' => 1,
            'importe' => -5,
            'albaran_id' => 1,
        ]);

        $response->assertStatus(422)
                 ->assertJsonValidationErrors(['importe']);
    }

    public function test_cannot_create_duplicate_producto_line(): void
    {
        Albaran_linea::factory()->create([
            'producto_id' => $this->producto->id,
            'unidades' => 1,
            'importe' => 10,
            'albaran_id' => 1,
        ]);

        $response = $this->withToken($this->token)->postJson('/api/albaran-lineas', [
            'producto_id' => $this->producto->id,
            'unidades' => 2,
            'importe' => 20,
            'albaran_id' => 1,
        ]);

        $response->assertStatus(400)
                 ->assertJson([
                    'message' => 'Esta linea ya existe'
                 ]);
    }

    public function test_can_create_linea_successfully(): void
    {
        $data = [
            'producto_id' => $this->producto->id,
            'unidades' => 3,
            'importe' => 30,
            'albaran_id' => 1,
        ];

        $response = $this->withToken($this->token)
                         ->postJson('/api/albaran-lineas', $data);

        $response->assertStatus(201)
                 ->assertJsonStructure([
                    'id',
                    'producto_id',
                    'unidades',
                    'importe',
                    'albaran_id',
                 ]);

        $this->assertDatabaseHas('albaran_lineas', [
            'producto_id' => $this->producto->id,
            'unidades' => 3,
            'importe' => 30,
        ]);
    }

    // =========================
    // TEST DELETE
    // =========================

    public function test_delete_returns_404_if_not_found(): void
    {
        $response = $this->withToken($this->token)
                         ->deleteJson('/api/albaran-lineas/99999');

        $response->assertStatus(404);
    }

    public function test_delete_successfully(): void
    {
        $linea = Albaran_linea::factory()->create([
            'producto_id' => $this->producto->id,
        ]);

        $response = $this->withToken($this->token)
                         ->deleteJson("/api/albaran-lineas/{$linea->id}");

        $response->assertStatus(204);

        $this->assertDatabaseMissing('albaran_lineas', [
            'id' => $linea->id,
        ]);
    }
}