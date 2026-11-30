<?php

namespace Tests\Feature;

use App\Http\Middleware\SecurityHeaders;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Tests\TestCase;

class MiddlewareTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        config(['cache.default' => 'array']);
    }

    private function productPayload(Product $product, ?string $key): array
    {
        return array_filter([
            'type' => 'entrada_pt', 'id' => $product->id, 'quantity' => 5,
            'destination_or_source' => 'Línea 1', 'movement_date' => now()->toDateString(),
            'X-Idempotency-Key' => $key,
        ], fn ($v) => $v !== null);
    }

    // ─── SecurityHeaders ───

    public function test_hsts_only_in_production_over_https()
    {
        $middleware = new SecurityHeaders();
        $next = fn () => response('ok');

        $this->assertFalse($middleware->handle(Request::create('https://softjas.test/'), $next)->headers->has('Strict-Transport-Security'));

        $this->app->detectEnvironment(fn () => 'production');
        $this->assertFalse($middleware->handle(Request::create('http://softjas.test/'), $next)->headers->has('Strict-Transport-Security'));
        $this->assertStringContainsString('max-age=31536000', $middleware->handle(Request::create('https://softjas.test/'), $next)->headers->get('Strict-Transport-Security'));
    }

    public function test_headers_are_applied_to_authenticated_pages_too()
    {
        $this->actingAs(User::factory()->create())->get(route('dashboard'))
            ->assertHeader('X-Frame-Options', 'DENY')
            ->assertHeader('Permissions-Policy');
    }

    // ─── IdempotencyMiddleware ───

    public function test_requests_without_key_are_processed_normally_every_time()
    {
        $user = User::factory()->create();
        $product = Product::create(['name' => 'P', 'specification' => 'x']);

        $this->actingAs($user)->post(route('inventory.movements.store'), $this->productPayload($product, null));
        $this->actingAs($user)->post(route('inventory.movements.store'), $this->productPayload($product, null));

        $this->assertSame(10, $product->fresh()->stock_bultos);
    }

    public function test_malformed_keys_are_ignored()
    {
        $user = User::factory()->create();
        $product = Product::create(['name' => 'P', 'specification' => 'x']);

        foreach (['corta', str_repeat('a', 65), 'con espacios y ;DROP'] as $badKey) {
            $this->actingAs($user)->post(route('inventory.movements.store'), $this->productPayload($product, $badKey));
        }

        // Cada petición se ejecutó: una llave inválida no activa la deduplicación
        $this->assertSame(15, $product->fresh()->stock_bultos);
    }

    public function test_key_in_header_is_honored_and_replay_keeps_success_message()
    {
        $user = User::factory()->create();
        $product = Product::create(['name' => 'P', 'specification' => 'x']);
        $headers = ['X-Idempotency-Key' => '11111111-2222-3333-4444-555555555555'];

        $this->actingAs($user)->post(route('inventory.movements.store'), $this->productPayload($product, null), $headers);
        $replay = $this->actingAs($user)->post(route('inventory.movements.store'), $this->productPayload($product, null), $headers);

        $replay->assertRedirect(route('inventory.movements.index'));
        $replay->assertSessionHas('success');
        $this->assertSame(5, $product->fresh()->stock_bultos);
    }

    public function test_concurrent_duplicate_is_rejected_while_lock_is_held()
    {
        $user = User::factory()->create();
        $product = Product::create(['name' => 'P', 'specification' => 'x']);
        $key = '99999999-2222-3333-4444-555555555555';

        // Simula otra petición con la misma llave todavía en curso
        $lock = Cache::lock('lock:idempotency:' . $user->id . ':' . $key, 10);
        $this->assertTrue($lock->get());

        $response = $this->actingAs($user)->from(route('inventory.movements.create'))
            ->post(route('inventory.movements.store'), $this->productPayload($product, $key));

        $response->assertRedirect(route('inventory.movements.create'));
        $response->assertSessionHas('error');
        $this->assertSame(0, $product->fresh()->stock_bultos);
        $lock->release();
    }

    public function test_validation_error_releases_the_key()
    {
        $user = User::factory()->create();
        $product = Product::create(['name' => 'P', 'specification' => 'x']);
        $key = '77777777-2222-3333-4444-555555555555';

        $invalid = array_merge($this->productPayload($product, $key), ['quantity' => 0]);
        $this->actingAs($user)->post(route('inventory.movements.store'), $invalid)->assertSessionHasErrors('quantity');

        $this->actingAs($user)->post(route('inventory.movements.store'), $this->productPayload($product, $key))
            ->assertRedirect(route('inventory.movements.index'));
        $this->assertSame(5, $product->fresh()->stock_bultos);
    }

    public function test_get_requests_are_never_intercepted()
    {
        $this->actingAs(User::factory()->create())
            ->get(route('inventory.movements.index', ['X-Idempotency-Key' => '11111111-2222-3333-4444-555555555555']))
            ->assertOk();
    }
}
