<?php

namespace App\Http\Controllers;

use App\Models\Cliente;
use App\Models\Proveedor;
use App\Services\Estadisticas;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/**
 * Módulo de consultas / reportes del sistema.
 */
class ConsultaController extends Controller
{
    public const TIPOS = [
        'ventas_fecha' => 'Ventas por rango de fechas',
        'ventas_cliente' => 'Compras por cliente',
        'mas_vendidos' => 'Artículos más vendidos',
        'stock_bajo' => 'Artículos con stock bajo',
        'por_proveedor' => 'Artículos por proveedor',
        'ventas_forma_pago' => 'Ventas por forma de pago',
    ];

    public function index(Request $request, Estadisticas $estadisticas)
    {
        $request->validate([
            'tipo' => ['nullable', Rule::in(array_keys(self::TIPOS))],
            'desde' => ['nullable', 'date'],
            'hasta' => ['nullable', 'date'],
            'minimo' => ['nullable', 'integer', 'min:0'],
        ]);

        $tipo = $request->query('tipo', 'ventas_fecha');
        [$desde, $hasta] = Estadisticas::rango($request);
        $minimo = (int) ($request->query('minimo') ?? config('facturacion.stock_minimo'));
        $cliente = $request->query('cliente') ?: null;

        $resultado = match ($tipo) {
            'ventas_fecha' => ['dias' => $estadisticas->ventasPorFecha($desde, $hasta)],
            'ventas_cliente' => [
                'ranking' => $estadisticas->ventasPorCliente($cliente, $desde, $hasta),
                'facturas' => $cliente ? $estadisticas->facturasDeCliente($cliente, $desde, $hasta) : collect(),
                'documento' => $cliente,
            ],
            'mas_vendidos' => $estadisticas->masVendidos($desde, $hasta),
            'stock_bajo' => $estadisticas->stockBajo($minimo),
            'por_proveedor' => $estadisticas->porProveedor($request->query('proveedor') ?: null),
            'ventas_forma_pago' => $estadisticas->ventasPorFormaPago($desde, $hasta),
        };

        // Datos para la gráfica que acompaña a la consulta
        $grafica = match ($tipo) {
            'ventas_fecha' => $estadisticas->serieVentas($desde, $hasta),
            'mas_vendidos' => [
                'etiquetas' => $resultado->take(10)->pluck('descripcion')->all(),
                'valores' => $resultado->take(10)->map(fn ($r) => (int) $r->vendidas - (int) $r->devueltas)->all(),
            ],
            'ventas_forma_pago' => [
                'etiquetas' => $resultado->pluck('forma')->all(),
                'valores' => $resultado->pluck('total')->map(fn ($v) => (int) $v)->all(),
            ],
            'ventas_cliente' => [
                'etiquetas' => $resultado['ranking']->take(10)->map(fn ($r) => $r->Apellidos.', '.$r->Nombres)->all(),
                'valores' => $resultado['ranking']->take(10)->pluck('total')->map(fn ($v) => (int) $v)->all(),
            ],
            default => null,
        };

        return view('consultas.index', [
            'tipos' => self::TIPOS,
            'tipo' => $tipo,
            'desde' => $desde,
            'hasta' => $hasta,
            'minimo' => $minimo,
            'clientes' => Cliente::orderBy('Apellidos')->get(),
            'proveedores' => Proveedor::orderBy('Nombre_comercial')->get(),
            'resultado' => $resultado,
            'grafica' => $grafica,
        ]);
    }
}
