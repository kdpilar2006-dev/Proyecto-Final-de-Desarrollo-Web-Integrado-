<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Llave primaria compuesta (cod_detallefactura, cod_detallearticulo)
 * que referencia a detalle_factura (cod_factura, cod_articulo).
 */
class Devolucion extends Model
{
    protected $table = 'devolucion';
    protected $primaryKey = null;
    public $incrementing = false;
    public $timestamps = false;

    protected $fillable = [
        'cod_detallefactura', 'cod_detallearticulo', 'Motivo', 'Fecha_devolucion', 'cantidad',
    ];

    protected $casts = ['cantidad' => 'integer'];

    public function factura(): BelongsTo
    {
        return $this->belongsTo(Factura::class, 'cod_detallefactura', 'Nnm_factura');
    }

    public function articulo(): BelongsTo
    {
        return $this->belongsTo(Articulo::class, 'cod_detallearticulo', 'id_articulo');
    }
}
