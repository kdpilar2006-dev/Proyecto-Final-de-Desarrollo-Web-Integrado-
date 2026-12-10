<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/**
 * Datos de las tablas de catálogo (tipos de documento, ciudades,
 * tipos de artículo y formas de pago).
 */
class CatalogosSeeder extends Seeder
{
    public function run(): void
    {
        DB::table('tipo_de_documento')->insert([
            ['id_tipo_documento' => 1, 'Descripcion' => 'DNI'],
            ['id_tipo_documento' => 2, 'Descripcion' => 'RUC'],
            ['id_tipo_documento' => 3, 'Descripcion' => 'C.E.'],
            ['id_tipo_documento' => 4, 'Descripcion' => 'Pasaporte'],
        ]);

        DB::table('ciudad')->insert([
            ['Codigo_ciudad' => 1, 'Nombre_ciudad' => 'Lima'],
            ['Codigo_ciudad' => 2, 'Nombre_ciudad' => 'Arequipa'],
            ['Codigo_ciudad' => 3, 'Nombre_ciudad' => 'Trujillo'],
            ['Codigo_ciudad' => 4, 'Nombre_ciudad' => 'Chiclayo'],
            ['Codigo_ciudad' => 5, 'Nombre_ciudad' => 'Piura'],
            ['Codigo_ciudad' => 6, 'Nombre_ciudad' => 'Cusco'],
            ['Codigo_ciudad' => 7, 'Nombre_ciudad' => 'Huancayo'],
            ['Codigo_ciudad' => 8, 'Nombre_ciudad' => 'Chimbote'],
        ]);

        DB::table('tipo_articulo')->insert([
            ['id_tipoarticulo' => 1, 'descripcion_articulo' => 'Abarrotes'],
            ['id_tipoarticulo' => 2, 'descripcion_articulo' => 'Bebidas'],
            ['id_tipoarticulo' => 3, 'descripcion_articulo' => 'Limpieza'],
            ['id_tipoarticulo' => 4, 'descripcion_articulo' => 'Útiles de oficina'],
            ['id_tipoarticulo' => 5, 'descripcion_articulo' => 'Tecnología'],
        ]);

        DB::table('forma_de_pago')->insert([
            ['id_formapago' => 1, 'Descripcion_formapago' => 'Efectivo'],
            ['id_formapago' => 2, 'Descripcion_formapago' => 'Tarjeta de débito'],
            ['id_formapago' => 3, 'Descripcion_formapago' => 'Tarjeta de crédito'],
            ['id_formapago' => 4, 'Descripcion_formapago' => 'Transferencia'],
            ['id_formapago' => 5, 'Descripcion_formapago' => 'Yape / Plin'],
        ]);
    }
}
