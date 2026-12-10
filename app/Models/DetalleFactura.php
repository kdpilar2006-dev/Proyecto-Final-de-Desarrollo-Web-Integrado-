<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Tabla con llave primaria compuesta (cod_factura, cod_articulo).
 * Eloquent se usa sólo para insertar y leer; las actualizaciones se
 * hacen con el Query Builder filtrando por ambas columnas.
 */
class DetalleFactura extends Model
{
    protected $table = 'detalle_factura';
    protected $primaryKey = null;
    public $incrementing = false;
    public $timestamps = false;

    protected $fillable = ['cod_factura', 'cod_articulo', 'cantidad', 'total'];

    protected $casts = [
        'cantidad' => 'integer',
        'total' => 'integer',
    ];

    public function factura(): BelongsTo
    {
        return $this->belongsTo(Factura::class, 'cod_factura', 'Nnm_factura');
    }

    public function articulo(): BelongsTo
    {
        return $this->belongsTo(Articulo::class, 'cod_articulo', 'id_articulo');
    }

    /** Precio unitario aplicado en la venta. */
    public function getPrecioUnitarioAttribute(): int
    {
        return $this->cantidad > 0 ? intdiv((int) $this->total, $this->cantidad) : 0;
    }
}
