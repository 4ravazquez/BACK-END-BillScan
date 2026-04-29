<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Foundation\Testing\WithFaker;
use Tests\TestCase;
use App\Models\User;
use App\Models\Producto;

class ProductCreationTest extends TestCase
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
    /**
     * A basic feature test example.
     */

    // Test GET

    public function test_index_returns_products_structure(): void {
        $token = $this->loginAndGetToken();

        Producto::factory()->create([
            'name' => 'Producto test',
            'barcode' => '1234567890123',
            'price' => 10,
        ]);

        $response = $this->withToken($token)->getJson('/api/products');

        $response->assertStatus(200)
                 ->assertJsonStructure([
                    '*' => [
                        'id',
                        'name',
                        'barcode',
                        'price',
                        'description',
                    ]
                ]);
    }

    public function test_show_returns_404_if_product_not_found(): void {
        $token = $this->loginAndGetToken();

        $response = $this->withToken($token)->getJson('/api/products/99999');

        $response->assertStatus(404)
                 ->assertJson([
                    'message' => 'Producto no encontrado',
                ]);
    }

    public function test_show_returns_product(): void {
        $token = $this->loginAndGetToken();

        $producto = Producto::factory()->create([
            'name' => 'Producto test',
            'barcode' => '1234567890123',
            'price' => 10,
        ]);

        $response = $this->withToken($token)->getJson("/api/products/{$producto->id}");

        $response->assertStatus(200)
                 ->assertJson([
                    'id' => $producto->id,
                    'name' => 'Producto test',
                    'barcode' => '1234567890123',
                    'price' => 10,
                 ]);
    }

    // Test CREATE
    
    public function test_cant_access_create_product_if_user_isnt_logged(): void
    {
        $response = $this->post('/api/products');

        $response->assertStatus(401);
    }

    public function test_user_can_not_create_product_with_empty_body(): void {
        $token = $this->loginAndGetToken();

        $response = $this->withToken($token)->postJson('/api/products', []);
        $response->assertStatus(422);
    }

    public function test_user_can_not_create_product_without_all_required_inputs(): void {
        $token = $this->loginAndGetToken();

        $response = $this->withToken($token)->postJson('/api/products', [
            
        ]);
        
        $response->assertStatus(422)
                 ->assertJsonValidationErrors([
                    'name',
                    'price',
                    'barcode'
                ]);
        /* $content = $response->getOriginalContent()->getData()['content']; */
    } 

    public function test_barcode_must_have_exactly_13_characters(): void {
        $token = $this->loginAndGetToken();

        $response = $this->withToken($token)->postJson('/api/products', [
            'name' => 'Producto test',
            /* 'barcode' => '123456789', */ // menos de 13
            'price' => 10,
            'description' => 'Algo',
        ]);

        $response->assertStatus(422)
                 ->assertJsonValidationErrors(['barcode']); // Opción para comprobar que el error exacto es que tiene que tener 13 caracteres
    }

    public function test_price_must_be_numeric(): void {
        $token = $this->loginAndGetToken();

        $response = $this->withToken($token)->postJson('/api/products', [
            'name' => 'Producto test',
            'barcode' => '1234567890123',
            'price' => 'abc', // no numérico
            'description' => 'Algo',
        ]);

        $response->assertStatus(422)
                ->assertJsonValidationErrors(['price']); // Buscar error exacto
    }

    public function test_price_must_be_positive(): void {
        $token = $this->loginAndGetToken();

        $response = $this->withToken($token)->postJson('/api/products', [
            'name' => 'Producto test',
            'barcode' => '1234567890123',
            'price' => -5, // negativo
            'description' => 'Algo',
        ]);

        $response->assertStatus(422)
                 ->assertJsonValidationErrors(['price']); // Error exacto
    }

    public function test_cannot_create_product_with_existing_barcode(): void {
        $token = $this->loginAndGetToken();

        $producto = Producto::factory()->create([
            'name' => 'Producto test',
            'barcode' => '1234567890123',
            'price' => 10,
        ]);

        $listAllProducts = $this->getJson('/api/products');
        $listAllProducts->assertStatus(200);
        $ProductBarcode = $listAllProducts[0]->get('barcode');
        $this->assertNotNull($listAllProducts[0]->get('id'));

        $response = $this->withToken($token)->postJson('/api/products', [
            'name' => 'Producto test',
            'barcode' => $ProductBarcode,
            'price' => 10.00, 
        ]);

        $response->assertStatus(400)
                 ->assertJson(['message' => 'Este producto ya existe']);
    } // Revisar que en listAllProducts tiene que devolver un array de un producto. El que devuelva con el indice 0 cojo el barcode. Y lo uso para crearlo.

    public function test_user_can_create_product_successfully(): void {
        $token = $this->loginAndGetToken();

        $data = [
            'name' => 'Producto test',
            'barcode' => '1234567890123',
            'price' => 10.5,
            'description' => 'Producto de prueba',
        ];

        $response = $this->withToken($token)->postJson('/api/products', $data);

        $response->assertStatus(201)
                 ->assertJsonStructure([
                        'id',
                        'name',
                        'barcode',
                        'price',
                        'description',
                 ]);

        $this->assertDatabaseHas('productos', [
            'name' => 'Producto test',
            'barcode' => '1234567890123',
            'price' => 10.5,
            'description' => 'Producto de prueba',
        ]);
    }

    // Test PUT - PATCH

    public function test_update_returns_404_if_product_does_not_exist(): void {
        $token = $this->loginAndGetToken();

        $response = $this->withToken($token)->putJson('/api/products/99999', [
            'name' => 'Nuevo nombre',
            'price' => 10,
        ]);

        $response->assertStatus(404)
                ->assertJson([
                    'message' => 'Producto no encontrado',
                ]);
    }

    public function test_update_fails_validation_when_required_fields_are_missing(): void {
        $token = $this->loginAndGetToken();

        $producto = Producto::factory()->create();

        $response = $this->withToken($token)->putJson("/api/products/{$producto->id}", [
            'price' => 10,
            // falta name
        ]);

        $response->assertStatus(422)
                 ->assertJsonValidationErrors(['name']);
    }

    public function test_update_fails_when_price_is_invalid(): void {
        $token = $this->loginAndGetToken();

        $producto = Producto::factory()->create();

        $response = $this->withToken($token)->putJson("/api/products/{$producto->id}", [
            'name' => 'Nombre válido',
            'price' => 'abc', // debe ser numerico
        ]);

        $response->assertStatus(422)
                 ->assertJsonValidationErrors(['price']);
    }

    public function test_update_fails_when_price_is_negative(): void {
        $token = $this->loginAndGetToken();

        $producto = Producto::factory()->create();

        $response = $this->withToken($token)->putJson("/api/products/{$producto->id}", [
            'name' => 'Producto válido',
            'price' => -10,
        ]);

        $response->assertStatus(422)
                 ->assertJsonValidationErrors(['price']);
    }

    public function test_update_product_successfully(): void {
        $token = $this->loginAndGetToken();

        $producto = Producto::factory()->create([
            'name' => 'Original',
            'price' => 5,
        ]);

        $response = $this->withToken($token)->putJson("/api/products/{$producto->id}", [
            'name' => 'Actualizado',
            'price' => 12.99,
        ]);

        $response->assertStatus(201)
                 ->assertJsonPath('name', 'Actualizado')
                 ->assertJsonPath('price', 12.99);

        $this->assertDatabaseHas('productos', [
            'id' => $producto->id,
            'name' => 'Actualizado',
            'price' => 12.99,
        ]);
    }

    // Test DELETE
    public function test_delete_returns_404_if_product_does_not_exist(): void {
        $token = $this->loginAndGetToken();

        $response = $this->withToken($token)->deleteJson('/api/products/99999');

        $response->assertStatus(404)
                ->assertJson([
                    'message' => 'Producto no encontrado',
                ]);
    }

    public function test_delete_product_successfully(): void {
        $token = $this->loginAndGetToken();

        $producto = Producto::factory()->create();

        $response = $this->withToken($token)->deleteJson("/api/products/{$producto->id}");

        $response->assertStatus(204);

        $this->assertDatabaseMissing('productos', [
            'id' => $producto->id,
        ]);
    }
}

