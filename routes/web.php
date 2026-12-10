<?php

use App\Http\Controllers\ArticuloController;
use App\Http\Controllers\BusquedaController;
use App\Http\Controllers\CatalogoController;
use App\Http\Controllers\ClienteController;
use App\Http\Controllers\ConsultaController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\DevolucionController;
use App\Http\Controllers\EstadisticaController;
use App\Http\Controllers\ExportacionController;
use App\Http\Controllers\FacturaController;
use App\Http\Controllers\ProveedorController;
use Illuminate\Support\Facades\Route;

Route::get('/', DashboardController::class)->name('dashboard');

// Buscador general (barra superior)
Route::get('buscar', BusquedaController::class)->name('buscar');

// Registro, búsqueda y lista de clientes
Route::resource('clientes', ClienteController::class)
    ->parameters(['clientes' => 'cliente']);

// Registro y lista de proveedores
Route::resource('proveedores', ProveedorController::class)
    ->parameters(['proveedores' => 'proveedor']);

// Actualizar stock (inventario) — antes del resource para no chocar con articulos/{articulo}
Route::get('articulos/stock', [ArticuloController::class, 'stock'])->name('articulos.stock');
Route::put('articulos/{articulo}/stock', [ArticuloController::class, 'actualizarStock'])
    ->whereNumber('articulo')->name('articulos.stock.update');

// Registro y lista de artículos
Route::resource('articulos', ArticuloController::class)
    ->parameters(['articulos' => 'articulo'])
    ->where(['articulo' => '[0-9]+']);

// Realizar venta (facturar)
Route::get('facturas/{factura}/imprimir', [FacturaController::class, 'imprimir'])->name('facturas.imprimir');
Route::get('facturas/{factura}/pdf', [ExportacionController::class, 'facturaPdf'])->name('facturas.pdf');
Route::resource('facturas', FacturaController::class)
    ->parameters(['facturas' => 'factura'])
    ->only(['index', 'create', 'store', 'show']);

// Devoluciones
Route::resource('devoluciones', DevolucionController::class)
    ->parameters(['devoluciones' => 'devolucion'])
    ->only(['index', 'create', 'store']);

// Consultas
Route::get('consultas', [ConsultaController::class, 'index'])->name('consultas.index');

// Catálogos (ciudades, tipos de documento, tipos de artículo, formas de pago)
Route::get('catalogos', [CatalogoController::class, 'index'])->name('catalogos.index');
Route::post('catalogos/{tabla}', [CatalogoController::class, 'store'])->name('catalogos.store');
Route::delete('catalogos/{tabla}/{id}', [CatalogoController::class, 'destroy'])
    ->whereNumber('id')->name('catalogos.destroy');

// Gráficas
Route::get('estadisticas', [EstadisticaController::class, 'index'])->name('estadisticas.index');

// Exportación a PDF (dompdf) y Excel (maatwebsite/excel) de cualquier reporte
Route::get('exportar/{reporte}/{formato}', [ExportacionController::class, 'exportar'])
    ->where('formato', 'pdf|excel')
    ->name('exportar');
