<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Cliente extends Model
{
    protected $table = 'cliente';
    protected $primaryKey = 'Documento';
    protected $keyType = 'string';
    public $incrementing = false;
    public $timestamps = false;

    protected $fillable = [
        'Documento', 'cod_tipo_documento', 'Nombres', 'Apellidos',
        'Direccion', 'cod_ciudad', 'Telefono',
    ];

    public function tipoDocumento(): BelongsTo
    {
        return $this->belongsTo(TipoDocumento::class, 'cod_tipo_documento', 'id_tipo_documento');
    }

    public function ciudad(): BelongsTo
    {
        return $this->belongsTo(Ciudad::class, 'cod_ciudad', 'Codigo_ciudad');
    }

    public function facturas(): HasMany
    {
        return $this->hasMany(Factura::class, 'cod_cliente', 'Documento');
    }

    public function getNombreCompletoAttribute(): string
    {
        return trim($this->Nombres.' '.$this->Apellidos);
    }

    /** Búsqueda por documento, nombres o apellidos. */
    public function scopeBuscar(Builder $query, ?string $texto): Builder
    {
        $texto = trim((string) $texto);
        if ($texto === '') {
            return $query;
        }

        return $query->where(function (Builder $q) use ($texto) {
            $q->where('Documento', 'like', "%{$texto}%")
              ->orWhere('Nombres', 'like', "%{$texto}%")
              ->orWhere('Apellidos', 'like', "%{$texto}%")
              ->orWhereRaw("CONCAT(Nombres, ' ', Apellidos) LIKE ?", ["%{$texto}%"]);
        });
    }
}
