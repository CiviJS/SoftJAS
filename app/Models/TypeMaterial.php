<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes; 
use Illuminate\Support\Str; // Importante importar la fachada Str

class TypeMaterial extends Model
{
    use SoftDeletes;
    protected $table = 'type_materials';
    protected $fillable = ['name', 'description', 'slug'];

    /**
     * The "booted" method of the model.
     */
    protected static function booted(): void
    {
        static::creating(function (TypeMaterial $typeMaterial) {
            if (empty($typeMaterial->slug)) {
                $typeMaterial->slug = Str::slug($typeMaterial->name);
            }
        });
    }
    public function rawMaterials()
    {
        return $this->hasMany(RawMaterial::class, 'type_material_id');
    }
}