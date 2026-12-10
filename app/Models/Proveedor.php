<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Proveedor extends Model
{
    protected $table = 'proveedor';
    protected $primaryKey = 'No_documento';
    protected $keyType = 'string';
    public $incrementing = false;
    public $timestamps = false;

    protected $fillable = [
        'No_documento', 'cod_tipo_documento', 'Nombre', 'Apellido',
        'Nombre_comercial', 'direccion', 'cod_ciudad', 'Telefono',
    ];

    public function tipoDocumento(): BelongsTo
    {
        return $this->belongsTo(TipoDocumento::class, 'cod_tipo_documento', 'id_tipo_documento');
    }

    public function ciudad(): BelongsTo
    {
        return $this->belongsTo(Ciudad::class, 'cod_ciudad', 'Codigo_ciudad');
    }

    public function articulos(): HasMany
    {
        return $this->hasMany(Articulo::class, 'cod_proveedor', 'No_documento');
    }

    public function scopeBuscar(Builder $query, ?string $texto): Builder
    {
        $texto = trim((string) $texto);
        if ($texto === '') {
            return $query;
        }

        return $query->where(function (Builder $q) use ($texto) {
            $q->where('No_documento', 'like', "%{$texto}%")
              ->orWhere('Nombre_comercial', 'like', "%{$texto}%")
              ->orWhere('Nombre', 'like', "%{$texto}%")
              ->orWhere('Apellido', 'like', "%{$texto}%");
        });
    }
}
