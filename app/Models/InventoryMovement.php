<?php

namespace App\Models;

use App\Models\Concerns\RecordsCreator;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class InventoryMovement extends Model
{
    use RecordsCreator;
    use HasFactory;
    use SoftDeletes;

    protected $table = 'inventory_movements';

    /** Tipos válidos y su etiqueta para la interfaz */
    public const TYPES = [
        'entrada_mp' => 'Ingreso de materia prima',
        'salida_mp' => 'Consumo de materia prima',
        'salida_mantenimiento' => 'Consumo en mantenimiento',
        'desecho_mp' => 'Desecho de materia prima',
        'entrada_pt' => 'Producción terminada',
        'salida_pt' => 'Despacho a cliente',
    ];

    /** Agrupaciones para los filtros del kardex */
    public const GROUPS = [
        'entradas' => ['entrada_mp', 'entrada_pt'],
        'salidas' => ['salida_mp', 'salida_mantenimiento', 'salida_pt'],
        'desechos' => ['desecho_mp'],
    ];

    /** Motivos de desecho de materia prima */
    public const DISPOSAL_REASONS = [
        'danado' => 'Dañado o roto',
        'vencido' => 'Vencido',
        'contaminado' => 'Contaminado',
        'fuera_especificacion' => 'Fuera de especificación',
        'derrame' => 'Derrame o pérdida',
        'otro' => 'Otro',
    ];

    protected $fillable = [
        'type',
        'reason',
        'movable_type',
        'movable_id',
        'volumen_unitario',
        'neto',
        'cantidad',
        'destination_or_source',
        'responsible_user',
        'notes',
        'movement_date',
    ];

    protected $casts = [
        'cantidad' => 'integer',
        'volumen_unitario' => 'decimal:2',
        'neto' => 'decimal:2',
        'movement_date' => 'date:Y-m-d',
    ];

    public function movable()
    {
        return $this->morphTo()->withTrashed();
    }

    /** Usuario que anuló el movimiento */
    public function annuller()
    {
        return $this->belongsTo(User::class, 'annulled_by')->withDefault(['name' => 'Sistema']);
    }

    /** Quién lo registró: el usuario del sistema o, en registros antiguos, el texto guardado */
    public function getRegisteredByAttribute(): string
    {
        return $this->created_by ? $this->creator->name : ($this->responsible_user ?: 'Sistema');
    }

    /**
     * Cantidad neta movida en la unidad del material (kg, l o ml).
     * Un ingreso por peso guarda el valor exacto en `neto`; el resto es cantidad × contenido.
     */
    public function getNetAmountAttribute(): float
    {
        return $this->neto !== null
            ? (float) $this->neto
            : $this->cantidad * (float) $this->volumen_unitario;
    }

    /** Ingreso registrado por peso total cuyo neto no coincide con bultos completos */
    public function isByWeight(): bool
    {
        return $this->neto !== null
            && abs((float) $this->neto - $this->cantidad * (float) $this->volumen_unitario) > 0.005;
    }

    public function getStatus(): bool
    {
        return !$this->trashed();
    }

    public function isInbound(): bool
    {
        return str_starts_with($this->type, 'entrada');
    }

    public function getTypeLabelAttribute(): string
    {
        return self::TYPES[$this->type] ?? str_replace('_', ' ', $this->type);
    }

    public function getReasonLabelAttribute(): ?string
    {
        return $this->reason ? (self::DISPOSAL_REASONS[$this->reason] ?? $this->reason) : null;
    }

    /** Movimientos de un material o producto concreto */
    public function scopeForItem(Builder $query, string $class, int $id): Builder
    {
        return $query->where('movable_type', $class)->where('movable_id', $id);
    }
}
