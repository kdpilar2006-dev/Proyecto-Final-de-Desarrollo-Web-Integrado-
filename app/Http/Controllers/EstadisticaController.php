<?php

namespace App\Http\Controllers;

use App\Services\Estadisticas;
use Illuminate\Http\Request;

/**
 * Página de gráficas (Chart.js):
 *  - Ventas en el tiempo (subtotal + IGV y número de facturas)
 *  - Ventas por forma de pago
 *  - Ventas por categoría
 *  - Stock por categoría y por artículo
 *  - Artículos más vendidos y más devueltos, motivos de devolución
 */
class EstadisticaController extends Controller
{
    public function index(Request $request, Estadisticas $e)
    {
        [$desde, $hasta] = Estadisticas::rango($request, '30d');
        $minimo = (int) config('facturacion.stock_minimo');

        $serie = $e->serieVentas($desde, $hasta);
        $formasPago = $e->ventasPorFormaPago($desde, $hasta);
        $categoriasVenta = $e->ventasPorCategoria($desde, $hasta);
        $stockCategoria = $e->stockPorCategoria();
        $stockArticulo = $e->stockPorArticulo(20);
        $vendidos = $e->masVendidos($desde, $hasta, 10);
        $devueltos = $e->masDevueltos($desde, $hasta, 10);
        $motivos = $e->devolucionesPorMotivo($desde, $hasta);

        $totalVentas = array_sum($serie['total']);
        $totalFacturas = array_sum($serie['facturas']);

        $graficas = [
            'ventas' => $serie,
            'formasPago' => [
                'etiquetas' => $formasPago->pluck('forma')->all(),
                'valores' => $formasPago->pluck('total')->map(fn ($v) => (int) $v)->all(),
            ],
            'categoriasVenta' => [
                'etiquetas' => $categoriasVenta->pluck('categoria')->all(),
                'valores' => $categoriasVenta->pluck('importe')->map(fn ($v) => (int) $v)->all(),
            ],
            'stockCategoria' => [
                'etiquetas' => $stockCategoria->pluck('categoria')->all(),
                'unidades' => $stockCategoria->pluck('unidades')->map(fn ($v) => (int) $v)->all(),
                'bajos' => $stockCategoria->pluck('bajos')->map(fn ($v) => (int) $v)->all(),
            ],
            'stockArticulo' => [
                'etiquetas' => $stockArticulo->pluck('descripcion')->all(),
                'valores' => $stockArticulo->pluck('stock')->map(fn ($v) => (int) $v)->all(),
                'minimo' => $minimo,
            ],
            'vendidos' => [
                'etiquetas' => $vendidos->pluck('descripcion')->all(),
                'valores' => $vendidos->map(fn ($r) => (int) $r->vendidas - (int) $r->devueltas)->all(),
            ],
            'devueltos' => [
                'etiquetas' => $devueltos->pluck('descripcion')->all(),
                'valores' => $devueltos->pluck('unidades')->map(fn ($v) => (int) $v)->all(),
            ],
            'motivos' => [
                'etiquetas' => $motivos->pluck('motivo')->all(),
                'valores' => $motivos->pluck('unidades')->map(fn ($v) => (int) $v)->all(),
            ],
        ];

        return view('estadisticas.index', [
            'desde' => $desde,
            'hasta' => $hasta,
            'periodo' => $request->query('periodo', $request->filled('desde') ? null : '30d'),
            'periodos' => Estadisticas::PERIODOS,
            'graficas' => $graficas,
            'resumen' => [
                'ventas' => $totalVentas,
                'facturas' => $totalFacturas,
                'ticket' => $totalFacturas ? (int) round($totalVentas / $totalFacturas) : 0,
                'igv' => array_sum($serie['igv']),
                'unidadesDevueltas' => (int) $motivos->sum('unidades'),
            ],
        ]);
    }
}
