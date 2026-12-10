<?php

namespace App\Http\Controllers;

use App\Models\Articulo;
use App\Models\Devolucion;
use App\Models\Factura;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class DevolucionController extends Controller
{
    public function index(Request $request)
    {
        $request->validate([
            'desde' => ['nullable', 'date'],
            'hasta' => ['nullable', 'date'],
        ]);

        $devoluciones = Devolucion::with(['factura.cliente', 'articulo'])
            ->when($request->filled('factura'), fn ($q) => $q->where('cod_detallefactura', 'like', '%'.$request->query('factura').'%'))
            ->when($request->filled('desde'), fn ($q) => $q->where('Fecha_devolucion', '>=', $request->query('desde')))
            ->when($request->filled('hasta'), fn ($q) => $q->where('Fecha_devolucion', '<=', $request->query('hasta')))
            ->orderByDesc('Fecha_devolucion')
            ->orderByDesc('cod_detallefactura')
            ->paginate(15)
            ->withQueryString();

        return view('devoluciones.index', compact('devoluciones'));
    }

    /** Busca la factura y muestra sus líneas con la cantidad que aún se puede devolver. */
    public function create(Request $request)
    {
        $factura = null;
        $lineas = collect();

        if ($request->filled('factura')) {
            $factura = Factura::with(['cliente', 'detalles.articulo'])->find(trim($request->query('factura')));

            if (! $factura) {
                return redirect()->route('devoluciones.create')
                    ->withInput()
                    ->with('error', 'No existe la factura '.$request->query('factura').'.');
            }

            $devueltas = Devolucion::where('cod_detallefactura', $factura->Nnm_factura)
                ->get()->keyBy('cod_detallearticulo');

            $lineas = $factura->detalles->map(function ($detalle) use ($devueltas) {
                $devuelto = (int) optional($devueltas->get($detalle->cod_articulo))->cantidad;

                return (object) [
                    'detalle' => $detalle,
                    'devuelto' => $devuelto,
                    'disponible' => $detalle->cantidad - $devuelto,
                ];
            });
        }

        return view('devoluciones.create', [
            'factura' => $factura,
            'lineas' => $lineas,
            'hoy' => now(config('facturacion.zona_horaria'))->format('Y-m-d'),
        ]);
    }

    /**
     * Registra la devolución de un artículo de una factura y regresa
     * las unidades al stock. Como la llave primaria es (factura, artículo),
     * si el artículo ya tenía una devolución se acumula la cantidad.
     */
    public function store(Request $request)
    {
        $datos = $request->validate([
            'cod_detallefactura' => ['required', 'string', Rule::exists('factura', 'Nnm_factura')],
            'cod_detallearticulo' => ['required', 'integer'],
            'cantidad' => ['required', 'integer', 'min:1'],
            'Motivo' => ['required', 'string', 'max:15'],
            'Fecha_devolucion' => ['required', 'date_format:Y-m-d'],
        ]);

        DB::transaction(function () use ($datos) {
            $clave = [
                'cod_detallefactura' => $datos['cod_detallefactura'],
                'cod_detallearticulo' => (int) $datos['cod_detallearticulo'],
            ];

            $detalle = DB::table('detalle_factura')
                ->where('cod_factura', $clave['cod_detallefactura'])
                ->where('cod_articulo', $clave['cod_detallearticulo'])
                ->lockForUpdate()
                ->first();

            if (! $detalle) {
                throw ValidationException::withMessages(['cod_detallearticulo' => 'El artículo no pertenece a la factura.']);
            }

            $previa = DB::table('devolucion')->where($clave)->lockForUpdate()->first();
            $yaDevuelto = $previa ? (int) $previa->cantidad : 0;
            $cantidad = (int) $datos['cantidad'];

            if ($yaDevuelto + $cantidad > $detalle->cantidad) {
                throw ValidationException::withMessages([
                    'cantidad' => 'Solo se pueden devolver '.($detalle->cantidad - $yaDevuelto).' unidad(es) de este artículo.',
                ]);
            }

            if ($previa) {
                DB::table('devolucion')->where($clave)->update([
                    'cantidad' => $yaDevuelto + $cantidad,
                    'Motivo' => $datos['Motivo'],
                    'Fecha_devolucion' => $datos['Fecha_devolucion'],
                ]);
            } else {
                Devolucion::create($clave + [
                    'cantidad' => $cantidad,
                    'Motivo' => $datos['Motivo'],
                    'Fecha_devolucion' => $datos['Fecha_devolucion'],
                ]);
            }

            Articulo::whereKey($clave['cod_detallearticulo'])->increment('stock', $cantidad);
        });

        return redirect()->route('devoluciones.create', ['factura' => $datos['cod_detallefactura']])
            ->with('ok', "Devolución registrada: {$datos['cantidad']} unidad(es) regresaron al stock.");
    }
}
