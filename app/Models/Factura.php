<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Factura extends Model
{
    protected $table = 'factura';
    protected $primaryKey = 'Nnm_factura';
    protected $keyType = 'string';
    public $incrementing = false;
    public $timestamps = false;

    protected $fillable = [
        'Nnm_factura', 'cod_cliente', 'Nombre_empleado', 'Fecha_facturacion',
        'cod_formapago', 'total_factura', 'IVA',
    ];

    protected $casts = [
        'total_factura' => 'integer',
        'IVA' => 'integer',
    ];

    public function cliente(): BelongsTo
    {
        return $this->belongsTo(Cliente::class, 'cod_cliente', 'Documento');
    }

    public function formaPago(): BelongsTo
    {
        return $this->belongsTo(FormaPago::class, 'cod_formapago', 'id_formapago');
    }

    public function detalles(): HasMany
    {
        return $this->hasMany(DetalleFactura::class, 'cod_factura', 'Nnm_factura');
    }

    public function devoluciones(): HasMany
    {
        return $this->hasMany(Devolucion::class, 'cod_detallefactura', 'Nnm_factura');
    }

    /** Subtotal (valor de venta sin impuesto). */
    public function getSubtotalAttribute(): int
    {
        return (int) $this->total_factura - (int) $this->IVA;
    }

    /**
     * Genera el siguiente número de factura con el formato SERIE-00000001.
     * Debe llamarse dentro de una transacción.
     */
    public static function siguienteNumero(): string
    {
        $serie = config('facturacion.serie');

        $ultimo = static::where('Nnm_factura', 'like', $serie.'-%')
            ->orderByDesc('Nnm_factura')
            ->lockForUpdate()
            ->value('Nnm_factura');

        $correlativo = $ultimo ? ((int) substr($ultimo, strlen($serie) + 1)) + 1 : 1;

        return sprintf('%s-%08d', $serie, $correlativo);
    }
}
