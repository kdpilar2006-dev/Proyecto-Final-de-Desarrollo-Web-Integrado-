<?php

namespace App\Services;

use App\Models\Articulo;
use App\Models\Proveedor;
use Carbon\Carbon;
use Carbon\CarbonPeriod;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Consultas agregadas del sistema. Las usan:
 *  - ConsultaController (pantalla de consultas)
 *  - EstadisticaController y DashboardController (gráficas)
 *  - Reportes (exportación a PDF y Excel)
 *
 * Las fechas del modelo son VARCHAR con formato AAAA-MM-DD, por eso
 * los rangos se comparan como texto.
 */
class Estadisticas
{
    public const PERIODOS = [
        '7d' => 'Últimos 7 días',
        '30d' => 'Últimos 30 días',
        'mes' => 'Este mes',
        'mes_anterior' => 'Mes anterior',
        'anio' => 'Este año',
    ];

    public static function zona(): string
    {
        return config('facturacion.zona_horaria');
    }

    public static function hoy(): Carbon
    {
        return now(self::zona())->startOfDay();
    }

    /**
     * Devuelve [desde, hasta] (AAAA-MM-DD) a partir de la petición.
     * Acepta ?periodo=7d|30d|mes|mes_anterior|anio o ?desde=&hasta=.
     */
    public static function rango(Request $request, string $porDefecto = 'mes'): array
    {
        $hoy = self::hoy();
        $periodo = $request->query('periodo');

        if (! $request->filled('desde') && ! $request->filled('hasta') && ! $periodo) {
            $periodo = $porDefecto;
        }

        if ($periodo && isset(self::PERIODOS[$periodo])) {
            [$desde, $hasta] = match ($periodo) {
                '7d' => [$hoy->copy()->subDays(6), $hoy],
                '30d' => [$hoy->copy()->subDays(29), $hoy],
                'mes' => [$hoy->copy()->startOfMonth(), $hoy],
                'mes_anterior' => [$hoy->copy()->subMonthNoOverflow()->startOfMonth(), $hoy->copy()->subMonthNoOverflow()->endOfMonth()],
                'anio' => [$hoy->copy()->startOfYear(), $hoy],
            };

            return [$desde->format('Y-m-d'), $hasta->format('Y-m-d')];
        }

        $desde = self::fechaValida($request->query('desde')) ?? $hoy->copy()->startOfMonth()->format('Y-m-d');
        $hasta = self::fechaValida($request->query('hasta')) ?? $hoy->format('Y-m-d');

        return $desde <= $hasta ? [$desde, $hasta] : [$hasta, $desde];
    }

    private static function fechaValida(?string $fecha): ?string
    {
        if (! $fecha || ! preg_match('/^\d{4}-\d{2}-\d{2}$/', $fecha)) {
            return null;
        }
        [$a, $m, $d] = array_map('intval', explode('-', $fecha));

        return checkdate($m, $d, $a) ? $fecha : null;
    }

    /* ----------------------------------------------------------------
     |  Ventas
     * ---------------------------------------------------------------- */

    /** Totales por día dentro del rango (sólo días con ventas). */
    public function ventasPorFecha(string $desde, string $hasta): Collection
    {
        return DB::table('factura')
            ->whereBetween('Fecha_facturacion', [$desde, $hasta])
            ->groupBy('Fecha_facturacion')
            ->orderBy('Fecha_facturacion')
            ->selectRaw('Fecha_facturacion AS fecha, COUNT(*) AS facturas,
                         SUM(total_factura - IVA) AS subtotal, SUM(IVA) AS igv, SUM(total_factura) AS total')
            ->get();
    }

    /**
     * Serie continua para gráficas: rellena con 0 los días sin ventas.
     * Si el rango supera 62 días agrupa por mes.
     */
    public function serieVentas(string $desde, string $hasta): array
    {
        $inicio = Carbon::parse($desde);
        $fin = Carbon::parse($hasta);
        $porMes = $inicio->diffInDays($fin) > 62;

        $expresion = $porMes ? 'SUBSTRING(Fecha_facturacion, 1, 7)' : 'Fecha_facturacion';

        $datos = DB::table('factura')
            ->whereBetween('Fecha_facturacion', [$desde, $hasta])
            ->groupByRaw($expresion)
            ->selectRaw("$expresion AS clave, COUNT(*) AS facturas,
                         SUM(total_factura - IVA) AS subtotal, SUM(IVA) AS igv, SUM(total_factura) AS total")
            ->get()
            ->keyBy('clave');

        $serie = ['etiquetas' => [], 'fechas' => [], 'subtotal' => [], 'igv' => [], 'total' => [], 'facturas' => [],
                  'agrupacion' => $porMes ? 'mes' : 'día'];

        $periodo = $porMes
            ? CarbonPeriod::create($inicio->copy()->startOfMonth(), '1 month', $fin->copy()->startOfMonth())
            : CarbonPeriod::create($inicio, '1 day', $fin);

        foreach ($periodo as $fecha) {
            $clave = $porMes ? $fecha->format('Y-m') : $fecha->format('Y-m-d');
            $fila = $datos->get($clave);

            $serie['fechas'][] = $clave;
            $serie['etiquetas'][] = $porMes
                ? ucfirst($fecha->locale('es')->translatedFormat('M Y'))
                : $fecha->locale('es')->translatedFormat('d M');
            $serie['subtotal'][] = (int) ($fila->subtotal ?? 0);
            $serie['igv'][] = (int) ($fila->igv ?? 0);
            $serie['total'][] = (int) ($fila->total ?? 0);
            $serie['facturas'][] = (int) ($fila->facturas ?? 0);
        }

        return $serie;
    }

    public function ventasPorCliente(?string $documento, string $desde, string $hasta): Collection
    {
        return DB::table('factura AS f')
            ->join('cliente AS c', 'c.Documento', '=', 'f.cod_cliente')
            ->whereBetween('f.Fecha_facturacion', [$desde, $hasta])
            ->when($documento, fn ($q) => $q->where('f.cod_cliente', $documento))
            ->groupBy('c.Documento', 'c.Nombres', 'c.Apellidos')
            ->orderByDesc('total')
            ->selectRaw('c.Documento, c.Nombres, c.Apellidos, COUNT(*) AS facturas, SUM(f.total_factura) AS total')
            ->get();
    }

    public function facturasDeCliente(string $documento, string $desde, string $hasta): Collection
    {
        return DB::table('factura AS f')
            ->join('forma_de_pago AS p', 'p.id_formapago', '=', 'f.cod_formapago')
            ->where('f.cod_cliente', $documento)
            ->whereBetween('f.Fecha_facturacion', [$desde, $hasta])
            ->orderByDesc('f.Nnm_factura')
            ->select('f.*', 'p.Descripcion_formapago')
            ->get();
    }

    public function ventasPorFormaPago(string $desde, string $hasta): Collection
    {
        return DB::table('factura AS f')
            ->join('forma_de_pago AS p', 'p.id_formapago', '=', 'f.cod_formapago')
            ->whereBetween('f.Fecha_facturacion', [$desde, $hasta])
            ->groupBy('p.id_formapago', 'p.Descripcion_formapago')
            ->orderByDesc('total')
            ->selectRaw('p.Descripcion_formapago AS forma, COUNT(*) AS facturas, SUM(f.total_factura) AS total')
            ->get();
    }

    /** Importe vendido por categoría (tipo de artículo). */
    public function ventasPorCategoria(string $desde, string $hasta): Collection
    {
        return DB::table('detalle_factura AS d')
            ->join('factura AS f', 'f.Nnm_factura', '=', 'd.cod_factura')
            ->join('articulo AS a', 'a.id_articulo', '=', 'd.cod_articulo')
            ->join('tipo_articulo AS t', 't.id_tipoarticulo', '=', 'a.cod_tipo_articulo')
            ->whereBetween('f.Fecha_facturacion', [$desde, $hasta])
            ->groupBy('t.id_tipoarticulo', 't.descripcion_articulo')
            ->orderByDesc('importe')
            ->selectRaw('t.descripcion_articulo AS categoria, SUM(d.cantidad) AS unidades, SUM(d.total) AS importe')
            ->get();
    }

    /* ----------------------------------------------------------------
     |  Artículos vendidos y devueltos
     * ---------------------------------------------------------------- */

    /** Ranking de artículos vendidos (descontando devoluciones). */
    public function masVendidos(string $desde, string $hasta, int $limite = 20): Collection
    {
        return DB::table('detalle_factura AS d')
            ->join('factura AS f', 'f.Nnm_factura', '=', 'd.cod_factura')
            ->join('articulo AS a', 'a.id_articulo', '=', 'd.cod_articulo')
            ->leftJoin('devolucion AS v', function ($j) {
                $j->on('v.cod_detallefactura', '=', 'd.cod_factura')
                  ->on('v.cod_detallearticulo', '=', 'd.cod_articulo');
            })
            ->whereBetween('f.Fecha_facturacion', [$desde, $hasta])
            ->groupBy('a.id_articulo', 'a.descripcion', 'a.stock')
            ->orderByDesc('vendidas')
            ->selectRaw('a.id_articulo, a.descripcion, a.stock,
                         SUM(d.cantidad) AS vendidas,
                         COALESCE(SUM(v.cantidad),0) AS devueltas,
                         SUM(d.total) AS importe')
            ->limit($limite)
            ->get();
    }

    /** Artículos con más unidades devueltas en el rango (por fecha de devolución). */
    public function masDevueltos(string $desde, string $hasta, int $limite = 10): Collection
    {
        return DB::table('devolucion AS v')
            ->join('articulo AS a', 'a.id_articulo', '=', 'v.cod_detallearticulo')
            ->whereBetween('v.Fecha_devolucion', [$desde, $hasta])
            ->groupBy('a.id_articulo', 'a.descripcion')
            ->orderByDesc('unidades')
            ->selectRaw('a.id_articulo, a.descripcion, SUM(v.cantidad) AS unidades, COUNT(*) AS devoluciones')
            ->limit($limite)
            ->get();
    }

    public function devolucionesPorMotivo(string $desde, string $hasta): Collection
    {
        return DB::table('devolucion')
            ->whereBetween('Fecha_devolucion', [$desde, $hasta])
            ->groupBy('Motivo')
            ->orderByDesc('unidades')
            ->selectRaw('Motivo AS motivo, SUM(cantidad) AS unidades, COUNT(*) AS devoluciones')
            ->get();
    }

    /* ----------------------------------------------------------------
     |  Inventario
     * ---------------------------------------------------------------- */

    public function stockBajo(int $minimo)
    {
        return Articulo::with(['proveedor', 'tipo'])
            ->where('stock', '<=', $minimo)
            ->orderBy('stock')
            ->get();
    }

    public function porProveedor(?string $proveedor)
    {
        return Proveedor::with(['articulos' => fn ($q) => $q->orderBy('descripcion')])
            ->when($proveedor, fn ($q) => $q->where('No_documento', $proveedor))
            ->orderBy('Nombre_comercial')
            ->get();
    }

    /** Unidades, valor y artículos con stock bajo por categoría. */
    public function stockPorCategoria(): Collection
    {
        return DB::table('tipo_articulo AS t')
            ->leftJoin('articulo AS a', 'a.cod_tipo_articulo', '=', 't.id_tipoarticulo')
            ->groupBy('t.id_tipoarticulo', 't.descripcion_articulo')
            ->orderBy('t.descripcion_articulo')
            ->selectRaw('t.descripcion_articulo AS categoria,
                         COUNT(a.id_articulo) AS articulos,
                         COALESCE(SUM(a.stock),0) AS unidades,
                         COALESCE(SUM(a.stock * a.precio_costo),0) AS valor,
                         SUM(CASE WHEN a.stock <= ? THEN 1 ELSE 0 END) AS bajos', [config('facturacion.stock_minimo')])
            ->get();
    }

    /** Stock de cada artículo, del menor al mayor. */
    public function stockPorArticulo(int $limite = 25): Collection
    {
        return DB::table('articulo')
            ->orderBy('stock')
            ->orderBy('descripcion')
            ->limit($limite)
            ->get(['id_articulo', 'descripcion', 'stock']);
    }

    /* ----------------------------------------------------------------
     |  Indicadores del panel principal
     * ---------------------------------------------------------------- */

    public function indicadores(): array
    {
        $hoy = self::hoy();
        $inicioMes = $hoy->copy()->startOfMonth()->format('Y-m-d');
        $fechaHoy = $hoy->format('Y-m-d');
        $minimo = config('facturacion.stock_minimo');

        $ventasMes = (int) DB::table('factura')->whereBetween('Fecha_facturacion', [$inicioMes, $fechaHoy])->sum('total_factura');
        $meta = max(1, (int) config('facturacion.meta_mensual'));

        $totalArticulos = DB::table('articulo')->count();
        $articulosOk = DB::table('articulo')->where('stock', '>', $minimo)->count();

        $totalClientes = DB::table('cliente')->count();
        $clientesActivos = DB::table('factura')->whereBetween('Fecha_facturacion', [$inicioMes, $fechaHoy])
            ->distinct()->count('cod_cliente');

        return [
            'ventasMes' => $ventasMes,
            'meta' => $meta,
            'pctMeta' => min(100, (int) round($ventasMes * 100 / $meta)),
            'totalArticulos' => $totalArticulos,
            'articulosOk' => $articulosOk,
            'pctStock' => $totalArticulos ? (int) round($articulosOk * 100 / $totalArticulos) : 0,
            'totalClientes' => $totalClientes,
            'clientesActivos' => $clientesActivos,
            'pctClientes' => $totalClientes ? (int) round($clientesActivos * 100 / $totalClientes) : 0,
        ];
    }

    /** Ventas por día del mes actual para el calendario: ['2026-11-03' => 450, ...] */
    public function calendarioMes(): array
    {
        $hoy = self::hoy();

        return DB::table('factura')
            ->whereBetween('Fecha_facturacion', [$hoy->copy()->startOfMonth()->format('Y-m-d'), $hoy->copy()->endOfMonth()->format('Y-m-d')])
            ->groupBy('Fecha_facturacion')
            ->selectRaw('Fecha_facturacion AS fecha, SUM(total_factura) AS total')
            ->pluck('total', 'fecha')
            ->map(fn ($v) => (int) $v)
            ->all();
    }
}
