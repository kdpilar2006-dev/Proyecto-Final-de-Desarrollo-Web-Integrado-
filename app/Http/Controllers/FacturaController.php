<?php

namespace App\Http\Controllers;

use App\Models\Articulo;
use App\Models\Cliente;
use App\Models\DetalleFactura;
use App\Models\Factura;
use App\Models\FormaPago;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class FacturaController extends Controller
{
    /** Listado de facturas con filtros por fecha, cliente y número. */
    public function index(Request $request)
    {
        $request->validate([
            'desde' => ['nullable', 'date'],
            'hasta' => ['nullable', 'date'],
        ]);

        $consulta = Factura::with(['cliente', 'formaPago'])
            ->when($request->filled('numero'), fn ($q) => $q->where('Nnm_factura', 'like', '%'.$request->query('numero').'%'))
            ->when($request->filled('cliente'), function ($q) use ($request) {
                $q->whereHas('cliente', fn ($c) => $c->buscar($request->query('cliente')));
            })
            ->when($request->filled('desde'), fn ($q) => $q->where('Fecha_facturacion', '>=', $request->query('desde')))
            ->when($request->filled('hasta'), fn ($q) => $q->where('Fecha_facturacion', '<=', $request->query('hasta')));

        $totales = (clone $consulta)->toBase()
            ->selectRaw('COUNT(*) AS cantidad, COALESCE(SUM(total_factura),0) AS total, COALESCE(SUM(IVA),0) AS igv')
            ->first();

        $facturas = $consulta->orderByDesc('Nnm_factura')->paginate(15)->withQueryString();

        return view('facturas.index', compact('facturas', 'totales'));
    }

    /** Pantalla de venta (facturar). */
    public function create(Request $request)
    {
        return view('facturas.create', [
            'clientes' => Cliente::orderBy('Apellidos')->get(),
            'formasPago' => FormaPago::orderBy('id_formapago')->get(),
            'articulos' => Articulo::where('stock', '>', 0)->orderBy('descripcion')->get(),
            'clienteSeleccionado' => $request->query('cliente'),
            'hoy' => now(config('facturacion.zona_horaria'))->format('Y-m-d'),
        ]);
    }

    /**
     * Registra la venta:
     *  1. Valida los datos y el stock disponible.
     *  2. Calcula subtotal, IGV y total en el servidor (no se confía en el navegador).
     *  3. Guarda factura + detalle y descuenta el stock en una sola transacción.
     */
    public function store(Request $request)
    {
        $datos = $request->validate([
            'cod_cliente' => ['required', 'string', Rule::exists('cliente', 'Documento')],
            'Nombre_empleado' => ['required', 'string', 'max:30'],
            'Fecha_facturacion' => ['required', 'date_format:Y-m-d'],
            'cod_formapago' => ['required', 'integer', Rule::exists('forma_de_pago', 'id_formapago')],
            'items' => ['required', 'array', 'min:1'],
            'items.*.id_articulo' => ['required', 'integer', 'distinct', Rule::exists('articulo', 'id_articulo')],
            'items.*.cantidad' => ['required', 'integer', 'min:1', 'max:100000'],
        ], [
            'items.required' => 'Debe agregar al menos un artículo a la factura.',
            'items.min' => 'Debe agregar al menos un artículo a la factura.',
            'items.*.id_articulo.distinct' => 'Un artículo no puede repetirse en la misma factura; aumente la cantidad.',
        ]);

        $tasa = (float) config('facturacion.igv');

        $factura = DB::transaction(function () use ($datos, $tasa) {
            $ids = collect($datos['items'])->pluck('id_articulo')->map(fn ($id) => (int) $id);
            $articulos = Articulo::whereIn('id_articulo', $ids)->lockForUpdate()->get()->keyBy('id_articulo');

            $lineas = [];
            $subtotal = 0;
            $errores = [];

            foreach ($datos['items'] as $i => $item) {
                $articulo = $articulos[(int) $item['id_articulo']];
                $cantidad = (int) $item['cantidad'];

                if ($cantidad > $articulo->stock) {
                    $errores["items.$i.cantidad"] = "Stock insuficiente para «{$articulo->descripcion}». Disponible: {$articulo->stock}.";
                    continue;
                }

                $importe = $articulo->precio_venta * $cantidad;
                $subtotal += $importe;
                $lineas[] = [$articulo, $cantidad, $importe];
            }

            if ($errores) {
                throw ValidationException::withMessages($errores);
            }

            $igv = (int) round($subtotal * $tasa);

            $factura = Factura::create([
                'Nnm_factura' => Factura::siguienteNumero(),
                'cod_cliente' => $datos['cod_cliente'],
                'Nombre_empleado' => $datos['Nombre_empleado'],
                'Fecha_facturacion' => $datos['Fecha_facturacion'],
                'cod_formapago' => $datos['cod_formapago'],
                'total_factura' => $subtotal + $igv,
                'IVA' => $igv,
            ]);

            foreach ($lineas as [$articulo, $cantidad, $importe]) {
                DetalleFactura::create([
                    'cod_factura' => $factura->Nnm_factura,
                    'cod_articulo' => $articulo->id_articulo,
                    'cantidad' => $cantidad,
                    'total' => $importe,
                ]);
                $articulo->decrement('stock', $cantidad);
            }

            return $factura;
        });

        return redirect()->route('facturas.show', $factura)
            ->with('ok', "Factura {$factura->Nnm_factura} registrada correctamente.");
    }

    public function show(Factura $factura)
    {
        $factura->load(['cliente.tipoDocumento', 'cliente.ciudad', 'formaPago', 'detalles.articulo', 'devoluciones.articulo']);

        return view('facturas.show', compact('factura'));
    }

    /** Versión imprimible de la factura. */
    public function imprimir(Factura $factura)
    {
        $factura->load(['cliente.tipoDocumento', 'cliente.ciudad', 'formaPago', 'detalles.articulo']);

        return view('facturas.imprimir', compact('factura'));
    }
}
