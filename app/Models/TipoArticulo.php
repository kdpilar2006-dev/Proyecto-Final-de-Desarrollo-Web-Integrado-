<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class TipoArticulo extends Model
{
    protected $table = 'tipo_articulo';
    protected $primaryKey = 'id_tipoarticulo';
    public $timestamps = false;
    protected $fillable = ['descripcion_articulo'];

    public function articulos(): HasMany
    {
        return $this->hasMany(Articulo::class, 'cod_tipo_articulo', 'id_tipoarticulo');
    }
}
