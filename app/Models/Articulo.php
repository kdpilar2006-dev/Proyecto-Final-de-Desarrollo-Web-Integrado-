<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Articulo extends Model
{
    protected $table = 'articulo';
    protected $primaryKey = 'id_articulo';
    public $timestamps = false;

    protected $fillable = [
        'descripcion', 'precio_venta', 'precio_costo', 'stock',
        'cod_tipo_articulo', 'cod_proveedor', 'fecha_ingreso',
    ];

    protected $casts = [
        'precio_venta' => 'integer',
        'precio_costo' => 'integer',
        'stock' => 'integer',
    ];

    public function tipo(): BelongsTo
    {
        return $this->belongsTo(TipoArticulo::class, 'cod_tipo_articulo', 'id_tipoarticulo');
    }

    public function proveedor(): BelongsTo
    {
        return $this->belongsTo(Proveedor::class, 'cod_proveedor', 'No_documento');
    }

    public function detalles(): HasMany
    {
        return $this->hasMany(DetalleFactura::class, 'cod_articulo', 'id_articulo');
    }

    public function getStockBajoAttribute(): bool
    {
        return $this->stock <= config('facturacion.stock_minimo');
    }

    public function scopeBuscar(Builder $query, ?string $texto): Builder
    {
        $texto = trim((string) $texto);
        if ($texto === '') {
            return $query;
        }

        return $query->where(function (Builder $q) use ($texto) {
            $q->where('descripcion', 'like', "%{$texto}%");
            if (ctype_digit($texto)) {
                $q->orWhere('id_articulo', (int) $texto);
            }
        });
    }
}
