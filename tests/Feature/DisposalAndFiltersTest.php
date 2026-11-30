<?php

namespace Tests\Feature;

use App\Models\InventoryMovement;
use App\Models\Machine;
use App\Models\Product;
use App\Models\RawMaterial;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Tests\TestCase;

class DisposalAndFiltersTest extends TestCase
{
    use RefreshDatabase;

    private function material(int $unidades = 10): RawMaterial
    {
        return RawMaterial::factory()->create(['unidades' => $unidades, 'volumen_unitario' => 25, 'stock_total' => $unidades * 25]);
    }

    // ─── Desecho de materia prima ───

    public function test_disposal_form_loads()
    {
        $this->material();
        $this->actingAs(User::factory()->create())->get(route('raw-materials.create-disposal'))->assertOk()->assertSee('Motivo');
    }

    public function test_disposal_discounts_stock_and_records_reason()
    {
        $user = User::factory()->create();
        $material = $this->material(10);

        $this->actingAs($user)->post(route('raw-materials.store-disposal'), [
            'raw_material_id' => $material->id,
            'quantity' => 3,
            'reason' => 'danado',
            'notes' => 'Bultos rotos al descargar',
            'movement_date' => now()->toDateString(),
        ])->assertRedirect(route('raw-materials.index'));

        $material->refresh();
        $this->assertSame(7, $material->unidades);
        $this->assertEquals(175.0, (float) $material->stock_total);
        $this->assertDatabaseHas('inventory_movements', [
            'type' => 'desecho_mp', 'reason' => 'danado', 'cantidad' => 3, 'notes' => 'Bultos rotos al descargar',
        ]);
    }

    public function test_disposal_requires_reason_and_detail()
    {
        $material = $this->material();

        $this->actingAs(User::factory()->create())->post(route('raw-materials.store-disposal'), [
            'raw_material_id' => $material->id,
            'quantity' => 1,
            'movement_date' => now()->toDateString(),
        ])->assertSessionHasErrors(['reason', 'notes']);
    }

    public function test_disposal_cannot_exceed_stock()
    {
        $material = $this->material(2);

        $this->actingAs(User::factory()->create())->post(route('raw-materials.store-disposal'), [
            'raw_material_id' => $material->id,
            'quantity' => 5,
            'reason' => 'vencido',
            'notes' => 'Lote vencido',
            'movement_date' => now()->toDateString(),
        ])->assertSessionHasErrors('error');

        $this->assertSame(2, $material->fresh()->unidades);
    }

    public function test_annulling_a_disposal_returns_the_stock()
    {
        $user = User::factory()->create();
        $material = $this->material(10);
        $this->actingAs($user)->post(route('raw-materials.store-disposal'), [
            'raw_material_id' => $material->id, 'quantity' => 4, 'reason' => 'derrame',
            'notes' => 'Se volcó la caneca', 'movement_date' => now()->toDateString(),
        ]);

        $movement = InventoryMovement::where('type', 'desecho_mp')->firstOrFail();
        $this->actingAs($user)->post(route('inventory.movements.annul', $movement));

        $this->assertSame(10, $material->fresh()->unidades);
    }

    // ─── Kardex: filtros ───

    public function test_kardex_filters_by_group_item_and_search()
    {
        $user = User::factory()->create();
        $product = Product::create(['name' => 'Funda azul', 'specification' => '32x65', 'stock_bultos' => 0]);
        $material = $this->material(10);
        $base = ['destination_or_source' => 'Cliente Urabá', 'movement_date' => now()->toDateString()];

        $this->actingAs($user)->post(route('inventory.movements.store'), $base + ['type' => 'entrada_pt', 'id' => $product->id, 'quantity' => 20]);
        $this->actingAs($user)->post(route('inventory.movements.store'), $base + ['type' => 'salida_pt', 'id' => $product->id, 'quantity' => 5]);
        $this->actingAs($user)->post(route('inventory.movements.store'), ['type' => 'salida_mp', 'id' => $material->id, 'quantity' => 1, 'destination_or_source' => 'Extrusora 2', 'movement_date' => now()->toDateString()]);

        $entradas = $this->actingAs($user)->get(route('inventory.movements.index', ['grupo' => 'entradas']));
        $entradas->assertOk();
        $this->assertSame(1, $entradas->viewData('movements')->total());
        $this->assertSame(3, $entradas->viewData('counts')['todos']);

        $porProducto = $this->actingAs($user)->get(route('inventory.movements.index', ['producto' => $product->id]));
        $this->assertSame(2, $porProducto->viewData('movements')->total());
        $porProducto->assertSee('Kardex de');

        $busqueda = $this->actingAs($user)->get(route('inventory.movements.index', ['q' => 'Extrusora']));
        $this->assertSame(1, $busqueda->viewData('movements')->total());
    }

    public function test_listings_paginate_and_keep_filters_in_links()
    {
        $user = User::factory()->create();
        RawMaterial::factory()->count(15)->create(['brand' => 'Mobil']);

        $page = $this->actingAs($user)->get(route('raw-materials.index', ['q' => 'Mobil']));
        $page->assertOk();
        $this->assertSame(12, $page->viewData('materials')->count());
        $page->assertSee('page=2', false);
        $page->assertSee('q=Mobil', false);

        $this->actingAs($user)->get(route('raw-materials.index', ['q' => 'Mobil', 'page' => 2]))->assertOk();
    }

    public function test_other_listings_load_with_filters()
    {
        $user = User::factory()->create();
        Machine::factory()->count(3)->create();

        $this->actingAs($user)->get(route('machines.index', ['estado' => 'activa', 'q' => 'EXTRUSORA']))->assertOk();
        $this->actingAs($user)->get(route('machines.index', ['alerta' => 'vencidas']))->assertOk();
        $this->actingAs($user)->get(route('products.index', ['estado' => 'bajo']))->assertOk();
        $this->actingAs($user)->get(route('maintenances.index', ['tipo' => 'Preventivo']))->assertOk();
        $this->actingAs($user)->get(route('inventory.movements.create', ['tipo' => 'salida_pt']))->assertOk();
    }

    // ─── Foto de máquina ───

    public function test_machine_image_is_optimized_to_webp_and_served_with_cache()
    {
        $user = User::factory()->create();
        $machine = Machine::factory()->create();

        $upload = UploadedFile::fake()->image('extrusora.jpg', 3000, 2000);

        $this->actingAs($user)->put(route('machines.update', $machine), [
            'name' => $machine->name, 'brand' => 'Hyundai', 'status' => 'activa',
            'maintenance_frequency_days' => 90, 'Oil_Change_frecuency_days' => 120,
            'image' => $upload,
        ])->assertRedirect(route('machines.index'))->assertSessionHasNoErrors();

        $image = $machine->fresh()->image;
        $this->assertNotNull($image);
        $this->assertSame('image/webp', $image->mime);
        $this->assertSame(960, $image->width);   // lado largo reducido a 960 px
        $this->assertSame(640, $image->height);  // proporción conservada

        $response = $this->actingAs($user)->get($machine->fresh()->image_url);
        $response->assertOk();
        $response->assertHeader('Content-Type', 'image/webp');
        $this->assertStringContainsString('immutable', $response->headers->get('Cache-Control'));
        $this->assertSame($image->bytes, strlen($response->getContent()));

        // Segunda visita con ETag: 304 sin volver a enviar la imagen
        $this->actingAs($user)->get($machine->fresh()->image_url, ['If-None-Match' => '"' . $image->hash . '"'])->assertStatus(304);

        // El listado no carga los bytes de la imagen
        $this->actingAs($user)->get(route('machines.index'))->assertOk()->assertSee($machine->fresh()->image_url, false);
    }

    public function test_machine_image_can_be_removed_and_rejects_non_images()
    {
        $user = User::factory()->create();
        $machine = Machine::factory()->create();
        $payload = ['name' => $machine->name, 'brand' => 'X', 'status' => 'activa', 'maintenance_frequency_days' => 90, 'Oil_Change_frecuency_days' => 90];

        $this->actingAs($user)->put(route('machines.update', $machine), $payload + ['image' => UploadedFile::fake()->image('a.png', 200, 200)]);
        $this->assertNotNull($machine->fresh()->image);

        $this->actingAs($user)->put(route('machines.update', $machine), $payload + ['remove_image' => 1]);
        $this->assertNull($machine->fresh()->image);

        $this->actingAs($user)->put(route('machines.update', $machine), $payload + [
            'image' => UploadedFile::fake()->create('malware.php', 10, 'application/x-php'),
        ])->assertSessionHasErrors('image');
    }
}
