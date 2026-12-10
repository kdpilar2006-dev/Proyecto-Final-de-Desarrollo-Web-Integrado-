<?php

namespace App\Http\Controllers;

use App\Models\Articulo;
use App\Models\Proveedor;
use App\Models\TipoArticulo;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class ArticuloController extends Controller
{
    /** Lista de artículos con filtros e inventario valorizado. */
    public function index(Request $request)
    {
        $consulta = Articulo::with(['tipo', 'proveedor'])
            ->buscar($request->query('buscar'))
            ->when($request->filled('tipo'), fn ($q) => $q->where('cod_tipo_articulo', $request->query('tipo')))
            ->when($request->filled('proveedor'), fn ($q) => $q->where('cod_proveedor', $request->query('proveedor')))
            ->when($request->boolean('stock_bajo'), fn ($q) => $q->where('stock', '<=', config('facturacion.stock_minimo')));

        $resumen = (clone $consulta)->toBase()
            ->selectRaw('COUNT(*) AS articulos, COALESCE(SUM(stock),0) AS unidades,
                         COALESCE(SUM(stock * precio_costo),0) AS valor_costo,
                         COALESCE(SUM(stock * precio_venta),0) AS valor_venta')
            ->first();

        $articulos = $consulta->orderBy('descripcion')->paginate(10)->withQueryString();

        return view('articulos.index', [
            'articulos' => $articulos,
            'resumen' => $resumen,
            'tipos' => TipoArticulo::orderBy('descripcion_articulo')->get(),
            'proveedores' => Proveedor::orderBy('Nombre_comercial')->get(),
        ]);
    }

    public function create()
    {
        return view('articulos.create', $this->catalogos() + ['articulo' => new Articulo(['stock' => 0])]);
    }

    public function store(Request $request)
    {
        $datos = $request->validate($this->reglas(true));
        $datos['fecha_ingreso'] = $this->hoy();
        $articulo = Articulo::create($datos);

        return redirect()->route('articulos.index')
            ->with('ok', "Artículo «{$articulo->descripcion}» registrado con código {$articulo->id_articulo}.");
    }

    public function show(Articulo $articulo)
    {
        return redirect()->route('articulos.edit', $articulo);
    }

    public function edit(Articulo $articulo)
    {
        return view('articulos.edit', $this->catalogos() + ['articulo' => $articulo]);
    }

    /** Actualiza los datos del artículo (el stock se maneja en "Actualizar stock"). */
    public function update(Request $request, Articulo $articulo)
    {
        $datos = $request->validate($this->reglas(false));
        $articulo->update($datos);

        return redirect()->route('articulos.index')->with('ok', 'Artículo actualizado correctamente.');
    }

    public function destroy(Articulo $articulo)
    {
        try {
            $articulo->delete();
        } catch (QueryException $e) {
            return back()->with('error', 'No se puede eliminar el artículo porque figura en facturas.');
        }

        return redirect()->route('articulos.index')->with('ok', 'Artículo eliminado.');
    }

    /** Formulario de actualización de stock (inventario). */
    public function stock(Request $request)
    {
        $articulos = Articulo::with('proveedor')
            ->buscar($request->query('buscar'))
            ->orderBy('descripcion')
            ->paginate(15)
            ->withQueryString();

        $seleccionado = $request->filled('articulo') ? Articulo::find($request->query('articulo')) : null;

        return view('articulos.stock', compact('articulos', 'seleccionado'));
    }

    /**
     * Actualiza las existencias:
     *  - ingreso: suma unidades (compra / entrada de mercadería)
     *  - salida:  resta unidades (merma, pérdida, consumo interno)
     *  - ajuste:  fija el stock al valor contado físicamente
     */
    public function actualizarStock(Request $request, Articulo $articulo)
    {
        $datos = $request->validate([
            'operacion' => ['required', Rule::in(['ingreso', 'salida', 'ajuste'])],
            'cantidad' => ['required', 'integer', 'min:0', 'max:1000000'],
            'precio_costo' => ['nullable', 'integer', 'min:0'],
        ]);

        DB::transaction(function () use ($datos, $articulo) {
            $art = Articulo::whereKey($articulo->id_articulo)->lockForUpdate()->first();
            $cantidad = (int) $datos['cantidad'];

            switch ($datos['operacion']) {
                case 'ingreso':
                    if ($cantidad < 1) {
                        throw ValidationException::withMessages(['cantidad' => 'La cantidad de ingreso debe ser mayor a 0.']);
                    }
                    $art->stock += $cantidad;
                    $art->fecha_ingreso = $this->hoy();
                    if (! empty($datos['precio_costo'])) {
                        $art->precio_costo = (int) $datos['precio_costo'];
                    }
                    break;
                case 'salida':
                    if ($cantidad < 1 || $cantidad > $art->stock) {
                        throw ValidationException::withMessages([
                            'cantidad' => "La salida debe estar entre 1 y el stock actual ({$art->stock}).",
                        ]);
                    }
                    $art->stock -= $cantidad;
                    break;
                case 'ajuste':
                    $art->stock = $cantidad;
                    break;
            }

            $art->save();
        });

        $articulo->refresh();

        return redirect()->route('articulos.stock', ['articulo' => $articulo->id_articulo])
            ->with('ok', "Stock de «{$articulo->descripcion}» actualizado. Stock actual: {$articulo->stock}.");
    }

    private function reglas(bool $nuevo): array
    {
        $reglas = [
            'descripcion' => ['required', 'string', 'max:30'],
            'precio_costo' => ['required', 'integer', 'min:0', 'max:99999999'],
            'precio_venta' => ['required', 'integer', 'min:0', 'max:99999999', 'gte:precio_costo'],
            'cod_tipo_articulo' => ['required', 'integer', Rule::exists('tipo_articulo', 'id_tipoarticulo')],
            'cod_proveedor' => ['required', 'string', Rule::exists('proveedor', 'No_documento')],
        ];

        if ($nuevo) {
            $reglas['stock'] = ['required', 'integer', 'min:0', 'max:1000000'];
        }

        return $reglas;
    }

    private function catalogos(): array
    {
        return [
            'tipos' => TipoArticulo::orderBy('descripcion_articulo')->get(),
            'proveedores' => Proveedor::orderBy('Nombre_comercial')->get(),
        ];
    }

    private function hoy(): string
    {
        return now(config('facturacion.zona_horaria'))->format('Y-m-d');
    }
}
