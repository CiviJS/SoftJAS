<?php

namespace Tests\Unit\Models;

use App\Models\InventoryMovement;
use App\Models\Machine;
use App\Models\MachineImage;
use App\Models\Product;
use App\Models\RawMaterial;
use App\Models\TypeMaterial;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ModelHelpersTest extends TestCase
{
    use RefreshDatabase;

    public function test_type_material_generates_slug_when_missing()
    {
        $type = TypeMaterial::create(['name' => 'Pigmentos y Masterbatch']);

        $this->assertSame('pigmentos-y-masterbatch', $type->slug);
    }

    public function test_type_material_keeps_explicit_slug()
    {
        $this->assertSame('mi-slug', TypeMaterial::create(['name' => 'X', 'slug' => 'mi-slug'])->slug);
    }

    public function test_movement_labels_and_direction()
    {
        $in = new InventoryMovement(['type' => 'entrada_pt']);
        $out = new InventoryMovement(['type' => 'salida_mantenimiento']);
        $waste = new InventoryMovement(['type' => 'desecho_mp', 'reason' => 'vencido']);
        $unknown = new InventoryMovement(['type' => 'ajuste_raro']);

        $this->assertTrue($in->isInbound());
        $this->assertFalse($out->isInbound());
        $this->assertFalse($waste->isInbound());

        $this->assertSame('Producción terminada', $in->type_label);
        $this->assertSame('Desecho de materia prima', $waste->type_label);
        $this->assertSame('ajuste raro', $unknown->type_label);

        $this->assertSame('Vencido', $waste->reason_label);
        $this->assertNull($in->reason_label);
    }

    public function test_every_group_type_is_a_known_type()
    {
        foreach (InventoryMovement::GROUPS as $types) {
            foreach ($types as $type) {
                $this->assertArrayHasKey($type, InventoryMovement::TYPES);
            }
        }
    }

    public function test_for_item_scope_and_polymorphic_relation_with_trashed_items()
    {
        $material = RawMaterial::factory()->create();
        $product = Product::create(['name' => 'Funda', 'specification' => 'x']);
        $base = ['cantidad' => 1, 'destination_or_source' => 'X', 'movement_date' => now()->toDateString()];

        $material->movements()->create($base + ['type' => 'entrada_mp']);
        $product->movements()->create($base + ['type' => 'entrada_pt']);

        $this->assertSame(1, InventoryMovement::forItem(RawMaterial::class, $material->id)->count());
        $this->assertSame(1, InventoryMovement::forItem(Product::class, $product->id)->count());

        // Un material desactivado sigue apareciendo en su historial
        $material->delete();
        $movement = InventoryMovement::forItem(RawMaterial::class, $material->id)->first();
        $this->assertSame($material->name, $movement->movable->name);
    }

    public function test_machine_image_url_is_versioned_and_hides_bytes()
    {
        $machine = Machine::factory()->create();
        $this->assertNull($machine->image_url);

        MachineImage::create([
            'machine_id' => $machine->id, 'data' => base64_encode('x'), 'width' => 1, 'height' => 1, 'bytes' => 1, 'hash' => 'abc123',
        ]);

        $fresh = $machine->fresh();
        $this->assertStringContainsString('v=abc123', $fresh->image_url);
        // La relación nunca trae la columna con los bytes
        $this->assertArrayNotHasKey('data', $fresh->image->getAttributes());
    }

    public function test_user_password_is_hashed_and_hidden()
    {
        $user = \App\Models\User::factory()->create(['password' => 'texto-plano']);

        $this->assertNotSame('texto-plano', $user->getAttributes()['password']);
        $this->assertArrayNotHasKey('password', $user->toArray());
    }
}
