<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/**
 * Datos de prueba: clientes, proveedores y artículos.
 * Se puede omitir quitando esta clase de DatabaseSeeder.
 */
class DatosDemoSeeder extends Seeder
{
    public function run(): void
    {
        $hoy = now(config('facturacion.zona_horaria'))->format('Y-m-d');

        DB::table('cliente')->insert([
            ['Documento' => '70123456', 'cod_tipo_documento' => 1, 'Nombres' => 'María Elena', 'Apellidos' => 'Quispe Rojas', 'Direccion' => 'Av. Grau 123', 'cod_ciudad' => 8, 'Telefono' => '943111222'],
            ['Documento' => '45678912', 'cod_tipo_documento' => 1, 'Nombres' => 'Carlos Alberto', 'Apellidos' => 'Díaz Torres', 'Direccion' => 'Jr. Lima 450', 'cod_ciudad' => 1, 'Telefono' => '987654321'],
            ['Documento' => '20601234567', 'cod_tipo_documento' => 2, 'Nombres' => 'Comercial Andina', 'Apellidos' => 'S.A.C.', 'Direccion' => 'Av. Pardo 890', 'cod_ciudad' => 8, 'Telefono' => '043321654'],
        ]);

        DB::table('proveedor')->insert([
            ['No_documento' => '20100070970', 'cod_tipo_documento' => 2, 'Nombre' => 'Jorge', 'Apellido' => 'Salazar', 'Nombre_comercial' => 'Distrib. del Norte', 'direccion' => 'Panamericana km 5', 'cod_ciudad' => 3, 'Telefono' => '044223344'],
            ['No_documento' => '20512345678', 'cod_tipo_documento' => 2, 'Nombre' => 'Lucía', 'Apellido' => 'Paredes', 'Nombre_comercial' => 'Tecno Import', 'direccion' => 'Av. Arequipa 1020', 'cod_ciudad' => 1, 'Telefono' => '014567890'],
        ]);

        DB::table('articulo')->insert([
            ['descripcion' => 'Arroz extra 5 kg', 'precio_venta' => 25, 'precio_costo' => 19, 'stock' => 60, 'cod_tipo_articulo' => 1, 'cod_proveedor' => '20100070970', 'fecha_ingreso' => $hoy],
            ['descripcion' => 'Aceite vegetal 1 L', 'precio_venta' => 10, 'precio_costo' => 7, 'stock' => 80, 'cod_tipo_articulo' => 1, 'cod_proveedor' => '20100070970', 'fecha_ingreso' => $hoy],
            ['descripcion' => 'Gaseosa 3 L', 'precio_venta' => 12, 'precio_costo' => 8, 'stock' => 40, 'cod_tipo_articulo' => 2, 'cod_proveedor' => '20100070970', 'fecha_ingreso' => $hoy],
            ['descripcion' => 'Detergente 2 kg', 'precio_venta' => 22, 'precio_costo' => 16, 'stock' => 4, 'cod_tipo_articulo' => 3, 'cod_proveedor' => '20100070970', 'fecha_ingreso' => $hoy],
            ['descripcion' => 'Cuaderno A4 100 hojas', 'precio_venta' => 8, 'precio_costo' => 5, 'stock' => 120, 'cod_tipo_articulo' => 4, 'cod_proveedor' => '20512345678', 'fecha_ingreso' => $hoy],
            ['descripcion' => 'Mouse inalámbrico', 'precio_venta' => 45, 'precio_costo' => 30, 'stock' => 15, 'cod_tipo_articulo' => 5, 'cod_proveedor' => '20512345678', 'fecha_ingreso' => $hoy],
            ['descripcion' => 'Memoria USB 32 GB', 'precio_venta' => 35, 'precio_costo' => 22, 'stock' => 3, 'cod_tipo_articulo' => 5, 'cod_proveedor' => '20512345678', 'fecha_ingreso' => $hoy],
        ]);
    }
}
