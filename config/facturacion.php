<?php

return [
    // Tasa del impuesto (IGV en Perú = 18%). Se guarda en la columna IVA de la factura.
    'igv' => (float) env('FACTURACION_IGV', 0.18),

    // Serie usada para numerar las facturas: F001-00000001
    'serie' => env('FACTURACION_SERIE', 'F001'),

    // Artículos con stock menor o igual a este valor se consideran "stock bajo".
    'stock_minimo' => (int) env('FACTURACION_STOCK_MINIMO', 5),

    // Meta de ventas mensual (S/) usada en el indicador del panel principal.
    'meta_mensual' => (int) env('FACTURACION_META_MENSUAL', 5000),

    'moneda' => 'S/',

    'zona_horaria' => 'America/Lima',

    'empresa' => [
        'nombre' => env('EMPRESA_NOMBRE', 'Almacén Pedro P. Díaz'),
        'ruc' => env('EMPRESA_RUC', '20123456789'),
        'direccion' => env('EMPRESA_DIRECCION', 'Chimbote - Áncash'),
    ],
];
