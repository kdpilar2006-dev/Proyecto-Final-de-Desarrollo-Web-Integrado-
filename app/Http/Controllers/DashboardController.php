<?php

namespace App\Http\Controllers;

use App\Models\Articulo;
use App\Models\Cliente;
use App\Models\Factura;
use App\Services\Estadisticas;

class DashboardController extends Controller
{
    public function __invoke(Estadisticas $e)
    {
        $hoy = Estadisticas::hoy();
        $fechaHoy = $hoy->format('Y-m-d');
        $inicioMes = $hoy->copy()->startOfMonth()->format('Y-m-d');

        $semana = $e->serieVentas($hoy->copy()->subDays(6)->format('Y-m-d'), $fechaHoy);
        $categorias = $e->ventasPorCategoria($inicioMes, $fechaHoy);
        $formasPago = $e->ventasPorFormaPago($inicioMes, $fechaHoy);

        return view('dashboard', [
            'indicadores' => $e->indicadores(),
            'ventasHoy' => (int) Factura::where('Fecha_facturacion', $fechaHoy)->sum('total_factura'),
            'facturasHoy' => Factura::where('Fecha_facturacion', $fechaHoy)->count(),
            'totalClientes' => Cliente::count(),
            'totalArticulos' => Articulo::count(),
            'alertas' => Articulo::where('stock', '<=', config('facturacion.stock_minimo'))->count(),
            'stockBajo' => Articulo::where('stock', '<=', config('facturacion.stock_minimo'))->orderBy('stock')->limit(6)->get(),
            'ultimasFacturas' => Factura::with('cliente')->orderByDesc('Nnm_factura')->limit(6)->get(),
            'calendario' => $e->calendarioMes(),
            'mesActual' => ucfirst($hoy->locale('es')->translatedFormat('F Y')),
            'graficas' => [
                'semana' => ['etiquetas' => $semana['etiquetas'], 'valores' => $semana['total']],
                'categorias' => [
                    'etiquetas' => $categorias->pluck('categoria')->all(),
                    'valores' => $categorias->pluck('importe')->map(fn ($v) => (int) $v)->all(),
                ],
                'formasPago' => [
                    'etiquetas' => $formasPago->pluck('forma')->all(),
                    'valores' => $formasPago->pluck('total')->map(fn ($v) => (int) $v)->all(),
                ],
            ],
        ]);
    }
}
