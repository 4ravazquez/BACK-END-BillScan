<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\DatabaseMigrations;
use Tests\TestCase;
use App\Models\User;
use App\Models\Producto;
use App\Models\Albaran;
use App\Models\AlbaranLinea;

class AlbaranLineaCreationTest extends TestCase
{
    use DatabaseMigrations;

    protected string $token;
    protected Producto $producto;

    protected Albaran $albaran;

    /* protected function setUp(): void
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

        // Crear albarán
        $this->albaran = Albaran::factory()->create();
    } */

    protected function setUp(): void
    {
        parent::setUp();

        $this->producto = Producto::factory()->create();
        $this->albaran = Albaran::factory()->create();
    }

    private function loginAndGetToken(): string
    {
        $user = User::factory()->create([
            'password' => bcrypt('password'),
        ]);

        return $this->postJson('/api/login', [
            'email' => $user->email,
            'password' => 'password',
        ])->json('token');
    }

    // =========================
    // TEST GET
    // =========================

    public function test_index_returns_albaran_lineas(): void
    {
        $token = $this->loginAndGetToken();

        AlbaranLinea::factory()->create([
            'producto_id' => $this->producto->id,
            'quantity' => 2,
            'importe' => 20,
            'albaran_id' => $this->albaran->id,
        ]);

        $response = $this->withToken($token)->getJson('/api/albaran-lineas');

        $response->assertStatus(200)
            ->assertJsonStructure([
                '*' => [
                    'id',
                    'producto_id',
                    'quantity',
                    'importe',
                    'albaran_id',
                ]
            ]);
    }

    public function test_show_returns_404_if_not_found(): void
    {
        $token = $this->loginAndGetToken();

        $response = $this->withToken($token)
            ->getJson('/api/albaran-lineas/99999');

        $response->assertStatus(404)
            ->assertJson([
                'message' => 'Linea no encontrada',
            ]);
    }

    public function test_show_returns_linea(): void
    {
        $token = $this->loginAndGetToken();

        $linea = AlbaranLinea::factory()->create([
            'producto_id' => $this->producto->id,
            'albaran_id' => $this->albaran->id,
            'quantity' => 2,
            'importe' => 20,
        ]);

        $response = $this->withToken($token)
            ->getJson("/api/albaran-lineas/{$linea->id}");

        $response->assertStatus(200)
            ->assertJson([
                'id' => $linea->id,
                'producto_id' => $this->producto->id,
                'albaran_id' => $this->albaran->id,
                'quantity' => 2,
                'importe' => 20,
            ]);
    }

    // =========================
    // TEST CREATE
    // =========================

    public function test_cant_create_without_auth(): void
    {
        $data = [
            'producto_id' => $this->producto->id,
            'albaran_id' => $this->albaran->id,
            'quantity' => 2,
        ];

        $response = $this->postJson('/api/albaran-lineas', $data);

        $response->assertStatus(401)
            ->assertJson([
                'message' => 'Unauthenticated.',
            ]);

    } // Falla

    public function test_validation_fails_if_empty(): void
    {
        $token = $this->loginAndGetToken();

        $response = $this->withToken($token)
            ->postJson('/api/albaran-lineas', []);

        $response->assertStatus(422)
            ->assertJsonValidationErrors([
                'producto_id',
                'quantity',
                'albaran_id',
            ])
            ->assertJson([
                'errors' => [
                    'producto_id' => [
                        'The producto id field is required.',
                    ],
                    'quantity' => [
                        'The quantity field is required.',
                    ],
                    'albaran_id' => [
                        'The albaran id field is required.',
                    ]
                ]
            ]);
        ;
    }

    public function test_quantity_must_be_positive(): void
    {
        $token = $this->loginAndGetToken();

        $response = $this->withToken($token)->postJson('/api/albaran-lineas', [
            'producto_id' => $this->producto->id,
            'quantity' => 0,
            'importe' => 10,
            'albaran_id' => $this->albaran->id,
        ]);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['quantity'])
            ->assertJson([
                'errors' => [
                    'quantity' => [
                        'The quantity field must be at least 1.',
                    ]
                ]
            ]);
    }

    public function test_can_create_linea_successfully(): void
    {
        $token = $this->loginAndGetToken();

        $data = [
            'producto_id' => $this->producto->id,
            'quantity' => 3,
            'importe' => 30,
            'albaran_id' => $this->albaran->id,
        ];

        $response = $this->withToken($token)
            ->postJson('/api/albaran-lineas', $data);

        $response->assertStatus(201)
            ->assertJsonStructure([
                'id',
                'producto_id',
                'quantity',
                'importe',
                'albaran_id',
            ]);

        $dataResponse = $response->json();

        $this->assertDatabaseHas('albaran_lineas', [
            'producto_id' => $this->producto->id,
            'quantity' => $dataResponse['quantity'],
            'importe' => $dataResponse['importe'],
            'albaran_id' => $this->albaran->id,
        ]);
    }

    // =========================
    // TEST UPDATE
    // =========================

    public function test_update_returns_404_if_not_found(): void
    {
        $token = $this->loginAndGetToken();

        $response = $this->withToken($token)
            ->putJson('/api/albaran-lineas/99999', [
                'producto_id' => $this->producto->id,
                'quantity' => 2,
            ]);

        $response->assertStatus(404)
            ->assertJson([
                'message' => 'Linea no encontrada',
            ]);
    }

    public function test_update_validation_fails_if_required_fields_missing(): void
    {
        $token = $this->loginAndGetToken();

        $linea = AlbaranLinea::factory()->create([
            'albaran_id' => $this->albaran->id,
        ]);

        $response = $this->withToken($token)
            ->putJson("/api/albaran-lineas/{$linea->id}", []);

        $response->assertStatus(422)
            ->assertJsonValidationErrors([
                'producto_id',
                'quantity',
            ])
            ->assertJson([
                'errors' => [
                    'quantity' => [
                        'The quantity field is required.',
                    ],
                    'producto_id' => [
                        'The producto id field is required.',
                    ]
                ]
            ]);
    }

    public function test_update_quantity_must_be_positive(): void
    {
        $token = $this->loginAndGetToken();

        $linea = AlbaranLinea::factory()->create([
            'producto_id' => $this->producto->id,
            'albaran_id' => $this->albaran->id,
        ]);

        $response = $this->withToken($token)
            ->putJson("/api/albaran-lineas/{$linea->id}", [
                'producto_id' => $this->producto->id,
                'quantity' => 0,
            ]);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['quantity'])
            ->assertJson([
                'errors' => [
                    'quantity' => [
                        'The quantity field must be at least 1.',
                    ]
                ]
            ]);
    }

    public function test_update_fails_if_producto_not_exists(): void
    {
        $token = $this->loginAndGetToken();

        $linea = AlbaranLinea::factory()->create([
            'producto_id' => $this->producto->id,
            'albaran_id' => $this->albaran->id,
        ]);

        $response = $this->withToken($token)
            ->putJson("/api/albaran-lineas/{$linea->id}", [
                'producto_id' => 99999,
                'quantity' => 2,
            ]);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['producto_id'])
            ->assertJson([
                'errors' => [
                    'producto_id' => [
                        'The selected producto id is invalid.',
                    ]
                ]
            ]);
    }

    public function test_can_update_linea_successfully(): void
    {
        $token = $this->loginAndGetToken();

        $productoNuevo = Producto::factory()->create([
            'price' => 15,
        ]);

        $linea = AlbaranLinea::factory()->create([
            'producto_id' => $this->producto->id,
            'quantity' => 1,
            'importe' => 10,
            'albaran_id' => $this->albaran->id,
        ]);

        $response = $this->withToken($token)
            ->putJson("/api/albaran-lineas/{$linea->id}", [
                'producto_id' => $productoNuevo->id,
                'quantity' => 3,
            ]);

        $response->assertStatus(200)
            ->assertJson([
                'id' => $linea->id,
                'producto_id' => $productoNuevo->id,
                'quantity' => 3,
                'importe' => 45,
            ]);

        $this->assertDatabaseHas('albaran_lineas', [
            'id' => $linea->id,
            'producto_id' => $productoNuevo->id,
            'quantity' => 3,
            'importe' => 45,
        ]);
    }

    public function test_cannot_update_without_auth(): void
    {
        $linea = AlbaranLinea::factory()->create([
            'producto_id' => $this->producto->id,
            'albaran_id' => $this->albaran->id,
        ]);

        $response = $this->putJson("/api/albaran-lineas/{$linea->id}", [
            'producto_id' => $this->producto->id,
            'quantity' => 2,
        ]);

        $response->assertStatus(401);
    } // Falla

    // =========================
    // TEST DELETE
    // =========================

    public function test_delete_returns_404_if_not_found(): void
    {
        $token = $this->loginAndGetToken();

        $response = $this->withToken($token)
            ->deleteJson('/api/albaran-lineas/99999');

        $response->assertStatus(404)
            ->assertJson([
                'message' => 'Linea no encontrada',
            ]);
    }

    public function test_delete_successfully(): void
    {
        $token = $this->loginAndGetToken();

        $linea = AlbaranLinea::factory()->create([
            'producto_id' => $this->producto->id,
        ]);

        $response = $this->withToken($token)
            ->deleteJson("/api/albaran-lineas/{$linea->id}");

        $response->assertStatus(204);

        $this->assertDatabaseMissing('albaran_lineas', [
            'id' => $linea->id,
        ]);
    }
}