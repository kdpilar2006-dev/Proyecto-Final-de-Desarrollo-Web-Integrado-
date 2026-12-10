<?php

namespace App\Http\Controllers;

use App\Models\Ciudad;
use App\Models\Proveedor;
use App\Models\TipoDocumento;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class ProveedorController extends Controller
{
    public function index(Request $request)
    {
        $buscar = $request->query('buscar');

        $proveedores = Proveedor::with(['tipoDocumento', 'ciudad'])
            ->withCount('articulos')
            ->buscar($buscar)
            ->orderBy('Nombre_comercial')
            ->paginate(10)
            ->withQueryString();

        return view('proveedores.index', compact('proveedores', 'buscar'));
    }

    public function create()
    {
        return view('proveedores.create', $this->catalogos() + ['proveedor' => new Proveedor()]);
    }

    public function store(Request $request)
    {
        $datos = $request->validate($this->reglas());
        Proveedor::create($datos);

        return redirect()->route('proveedores.index')
            ->with('ok', 'Proveedor '.$datos['Nombre_comercial'].' registrado correctamente.');
    }

    /** Ficha del proveedor con los artículos que suministra. */
    public function show(Proveedor $proveedor)
    {
        $proveedor->load(['tipoDocumento', 'ciudad', 'articulos.tipo']);

        return view('proveedores.show', compact('proveedor'));
    }

    public function edit(Proveedor $proveedor)
    {
        return view('proveedores.edit', $this->catalogos() + ['proveedor' => $proveedor]);
    }

    public function update(Request $request, Proveedor $proveedor)
    {
        $datos = $request->validate($this->reglas($proveedor));
        unset($datos['No_documento']);
        $proveedor->update($datos);

        return redirect()->route('proveedores.index')->with('ok', 'Proveedor actualizado correctamente.');
    }

    public function destroy(Proveedor $proveedor)
    {
        try {
            $proveedor->delete();
        } catch (QueryException $e) {
            return back()->with('error', 'No se puede eliminar el proveedor porque tiene artículos asociados.');
        }

        return redirect()->route('proveedores.index')->with('ok', 'Proveedor eliminado.');
    }

    private function reglas(?Proveedor $proveedor = null): array
    {
        return [
            'No_documento' => $proveedor
                ? ['nullable']
                : ['required', 'string', 'max:20', 'regex:/^[A-Za-z0-9\-]+$/', Rule::unique('proveedor', 'No_documento')],
            'cod_tipo_documento' => ['required', 'integer', Rule::exists('tipo_de_documento', 'id_tipo_documento')],
            'Nombre' => ['required', 'string', 'max:20'],
            'Apellido' => ['required', 'string', 'max:20'],
            'Nombre_comercial' => ['required', 'string', 'max:20'],
            'direccion' => ['nullable', 'string', 'max:20'],
            'cod_ciudad' => ['required', 'integer', Rule::exists('ciudad', 'Codigo_ciudad')],
            'Telefono' => ['nullable', 'string', 'max:15', 'regex:/^[0-9 +\-()]+$/'],
        ];
    }

    private function catalogos(): array
    {
        return [
            'tiposDocumento' => TipoDocumento::orderBy('id_tipo_documento')->get(),
            'ciudades' => Ciudad::orderBy('Nombre_ciudad')->get(),
        ];
    }
}
