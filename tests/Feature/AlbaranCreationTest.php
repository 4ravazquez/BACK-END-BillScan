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

    /*  protected function setUp(): void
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
     } */

    protected function setUp(): void
    {
        parent::setUp();

        $this->empresa = Empresa::factory()->create();
        $this->producto = Producto::factory()->create();
    }

    private function loginAndGetToken(): string
    {
        $user = User::factory()->create([
            'password' => bcrypt('password'),
            'empresa_id' => $this->empresa->id,
        ]);

        return $this->postJson('/api/login', [
            'email' => $user->email,
            'password' => 'password',
        ])->json('token');
    }

    // =========================
    // TEST GET
    // =========================

    public function test_index_returns_albaranes(): void
    {
        $token = $this->loginAndGetToken();

        Albaran::factory()->create([
            'date' => now(),
            'empresa_id' => $this->empresa->id,
            'bill_number' => 'ALB-873',
        ]);

        $response = $this->withToken($token)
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
        $token = $this->loginAndGetToken();

        $response = $this->withToken($token)
            ->getJson('/api/albaranes/99999');

        $response->assertStatus(404)
            ->assertJson([
                'message' => 'Albaran no encontrado',
            ]);
    }

    public function test_show_returns_albaran(): void
    {
        $token = $this->loginAndGetToken();

        $albaran = Albaran::factory()->create([
            'date' => now(),
            'empresa_id' => $this->empresa->id,
            'bill_number' => 'ALB-873',
        ]);

        $response = $this->withToken($token)
            ->getJson("/api/albaranes/{$albaran->id}");

        $response->assertStatus(200)
            ->assertJson([
                'id' => $albaran->id,
                'empresa_id' => $this->empresa->id,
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
    }

    public function test_can_create_albaran_successfully(): void
    {
        $token = $this->loginAndGetToken();

        $response = $this->withToken($token)
            ->postJson('/api/albaranes', [
                'bill_number' => 'ALB-873',
            ]);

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
            'bill_number' => 'ALB-873',
        ]);
    }

    // =========================
    // TEST UPDATE
    // =========================

    public function test_update_returns_404_if_not_found(): void
    {
        $token = $this->loginAndGetToken();

        $response = $this->withToken($token)
            ->putJson('/api/albaranes/99999', [
                'bill_number' => 'ALB-873',
            ]);

        $response->assertStatus(404)
            ->assertJson([
                'message' => 'Albaran no encontrado',
            ]);
    }

    public function test_update_successfully(): void
    {
        $token = $this->loginAndGetToken();

        $albaran = Albaran::factory()->create([
            'empresa_id' => $this->empresa->id,
            'bill_number' => 'OLD-NUMBER',
        ]);

        $response = $this->withToken($token)
            ->putJson("/api/albaranes/{$albaran->id}", [
                'bill_number' => 'NEW-NUMBER',
            ]);

        $response->assertStatus(200)
            ->assertJsonPath('bill_number', 'NEW-NUMBER');

        $this->assertDatabaseHas('albaranes', [
            'id' => $albaran->id,
            'bill_number' => 'NEW-NUMBER',
        ]);
    }

    // =========================
    // TEST DELETE
    // =========================

    public function test_delete_returns_404_if_not_found(): void
    {
        $token = $this->loginAndGetToken();

        $response = $this->withToken($token)
            ->deleteJson('/api/albaranes/99999');

        $response->assertStatus(404);
    }

    public function test_delete_successfully(): void
    {
        $token = $this->loginAndGetToken();

        $albaran = Albaran::factory()->create([
            'empresa_id' => $this->empresa->id,
        ]);

        // Creamos líneas asociadas (caso real)
        AlbaranLinea::factory()->create([
            'albaran_id' => $albaran->id,
            'producto_id' => $this->producto->id,
        ]);

        $response = $this->withToken($token)
            ->deleteJson("/api/albaranes/{$albaran->id}");

        $response->assertStatus(204);

        $this->assertDatabaseMissing('albaranes', [
            'id' => $albaran->id,
        ]);
    }
}