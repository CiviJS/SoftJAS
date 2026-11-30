<?php

namespace Tests\Unit\Models;

use App\Models\Machine;
use Tests\TestCase;

/**
 * Semáforos de mantenimiento y cambio de aceite (accesores de App\Models\Machine).
 * No necesitan base de datos: se evalúan sobre instancias en memoria.
 */
class MachineStatusTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        $this->travelTo(now()->setDate(2026, 11, 30)->setTime(10, 0));
    }

    private function machine(array $attrs): Machine
    {
        return new Machine(array_merge([
            'maintenance_frequency_days' => 30,
            'Oil_Change_frecuency_days' => 60,
        ], $attrs));
    }

    public function test_maintenance_is_pending_configuration_without_frequency()
    {
        $m = $this->machine(['maintenance_frequency_days' => 0, 'last_maintenance_at' => '2026-11-01']);

        $this->assertSame('configuracion_pendiente', $m->maintenance_status);
    }

    public function test_maintenance_without_history_is_overdue()
    {
        $m = $this->machine(['last_maintenance_at' => null]);

        $this->assertNull($m->days_until_next_maintenance);
        $this->assertSame('vencido', $m->maintenance_status);
    }

    public function test_maintenance_days_and_status_thresholds()
    {
        // Último 2026-11-30 + 30 días = 30 días restantes -> al día
        $this->assertSame(30, $this->machine(['last_maintenance_at' => '2026-11-30'])->days_until_next_maintenance);
        $this->assertSame('al_dia', $this->machine(['last_maintenance_at' => '2026-11-30'])->maintenance_status);

        // Exactamente 15 días restantes -> próximo
        $m = $this->machine(['last_maintenance_at' => '2026-11-15']);
        $this->assertSame(15, $m->days_until_next_maintenance);
        $this->assertSame('proximo', $m->maintenance_status);

        // Vence hoy (0 días) -> próximo, todavía no vencido
        $this->assertSame('proximo', $this->machine(['last_maintenance_at' => '2026-10-31'])->maintenance_status);

        // Un día de atraso -> vencido, con días negativos
        $m = $this->machine(['last_maintenance_at' => '2026-10-30']);
        $this->assertSame(-1, $m->days_until_next_maintenance);
        $this->assertSame('vencido', $m->maintenance_status);
    }

    public function test_oil_status_thresholds()
    {
        $this->assertNull($this->machine(['last_OilChange_at' => null])->days_until_change_oil);
        $this->assertSame('vencido', $this->machine(['last_OilChange_at' => null])->oil_status);

        $this->assertSame('al_dia', $this->machine(['last_OilChange_at' => '2026-11-20'])->oil_status);   // 50 días
        $this->assertSame('proximo', $this->machine(['last_OilChange_at' => '2026-10-15'])->oil_status);  // 14 días
        $this->assertSame('vencido', $this->machine(['last_OilChange_at' => '2026-09-01'])->oil_status);  // -30 días
        $this->assertSame(-30, $this->machine(['last_OilChange_at' => '2026-09-01'])->days_until_change_oil);
    }

    public function test_oil_frequency_defaults_to_180_days()
    {
        $m = $this->machine(['Oil_Change_frecuency_days' => null, 'last_OilChange_at' => '2026-11-30']);

        $this->assertSame(180, $m->days_until_change_oil);
    }

    public function test_status_and_type_lists_are_the_valid_values()
    {
        $this->assertSame(['activa', 'mantenimiento', 'inactiva'], Machine::STATUSES);
        $this->assertContains('extrusora', Machine::TYPES);
    }
}
