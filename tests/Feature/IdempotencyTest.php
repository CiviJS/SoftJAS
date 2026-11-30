<?php

namespace Tests\Feature;

use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class IdempotencyTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        // El driver array sí soporta locks dentro del mismo proceso de prueba
        config(['cache.default' => 'array']);
    }

    private function payload(Product $product, string $key): array
    {
        return [
            'type' => 'entrada_pt',
            'id' => $product->id,
            'quantity' => 10,
            'destination_or_source' => 'Línea 1',
            'movement_date' => now()->toDateString(),
            'X-Idempotency-Key' => $key,
        ];
    }

    public function test_same_key_executes_the_operation_only_once(): void
    {
        $user = User::factory()->create();
        $product = Product::create(['name' => 'Funda', 'specification' => '32x65', 'stock_bultos' => 0]);
        $key = '6f1c1c62-5d8a-4a7e-9a52-3b1b2f0b9d11';

        $this->actingAs($user)->post(route('inventory.movements.store'), $this->payload($product, $key))
            ->assertRedirect(route('inventory.movements.index'));

        $this->actingAs($user)->post(route('inventory.movements.store'), $this->payload($product, $key))
            ->assertRedirect(route('inventory.movements.index'));

        $this->assertSame(10, $product->fresh()->stock_bultos);
        $this->assertSame(1, $product->movements()->count());
    }

    public function test_keys_are_isolated_per_user(): void
    {
        $product = Product::create(['name' => 'Funda', 'specification' => '32x65', 'stock_bultos' => 0]);
        $key = '6f1c1c62-5d8a-4a7e-9a52-3b1b2f0b9d22';

        $this->actingAs(User::factory()->create())->post(route('inventory.movements.store'), $this->payload($product, $key));
        $this->actingAs(User::factory()->create())->post(route('inventory.movements.store'), $this->payload($product, $key));

        // Cada usuario ejecutó su propia operación: la llave de uno no bloquea ni "responde" al otro
        $this->assertSame(20, $product->fresh()->stock_bultos);
    }

    public function test_failed_business_rule_does_not_burn_the_key(): void
    {
        $user = User::factory()->create();
        $product = Product::create(['name' => 'Funda', 'specification' => '32x65', 'stock_bultos' => 0]);
        $key = '6f1c1c62-5d8a-4a7e-9a52-3b1b2f0b9d33';

        $payload = array_merge($this->payload($product, $key), ['type' => 'salida_pt']);

        // Stock insuficiente -> error de negocio
        $this->actingAs($user)->post(route('inventory.movements.store'), $payload)->assertSessionHasErrors('error');

        $product->update(['stock_bultos' => 50]);

        // Con la misma llave el reintento corregido debe ejecutarse
        $this->actingAs($user)->post(route('inventory.movements.store'), $payload)
            ->assertRedirect(route('inventory.movements.index'));

        $this->assertSame(40, $product->fresh()->stock_bultos);
    }
}
