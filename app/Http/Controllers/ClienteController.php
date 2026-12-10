<?php

namespace App\Http\Controllers;

use App\Models\Ciudad;
use App\Models\Cliente;
use App\Models\TipoDocumento;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class ClienteController extends Controller
{
    /** Lista y búsqueda de clientes. */
    public function index(Request $request)
    {
        $buscar = $request->query('buscar');

        $clientes = Cliente::with(['tipoDocumento', 'ciudad'])
            ->withCount('facturas')
            ->buscar($buscar)
            ->when($request->filled('ciudad'), fn ($q) => $q->where('cod_ciudad', $request->query('ciudad')))
            ->orderBy('Apellidos')
            ->orderBy('Nombres')
            ->paginate(10)
            ->withQueryString();

        return view('clientes.index', [
            'clientes' => $clientes,
            'buscar' => $buscar,
            'ciudades' => Ciudad::orderBy('Nombre_ciudad')->get(),
        ]);
    }

    public function create()
    {
        return view('clientes.create', $this->catalogos() + ['cliente' => new Cliente()]);
    }

    public function store(Request $request)
    {
        $datos = $request->validate($this->reglas());
        Cliente::create($datos);

        return redirect()->route('clientes.index')
            ->with('ok', 'Cliente '.$datos['Nombres'].' '.$datos['Apellidos'].' registrado correctamente.');
    }

    /** Ficha del cliente con su historial de compras. */
    public function show(Cliente $cliente)
    {
        $cliente->load(['tipoDocumento', 'ciudad']);
        $facturas = $cliente->facturas()->with('formaPago')
            ->orderByDesc('Nnm_factura')->paginate(10);

        return view('clientes.show', [
            'cliente' => $cliente,
            'facturas' => $facturas,
            'totalComprado' => (int) $cliente->facturas()->sum('total_factura'),
        ]);
    }

    public function edit(Cliente $cliente)
    {
        return view('clientes.edit', $this->catalogos() + ['cliente' => $cliente]);
    }

    public function update(Request $request, Cliente $cliente)
    {
        $datos = $request->validate($this->reglas($cliente));
        unset($datos['Documento']); // la llave primaria no se modifica
        $cliente->update($datos);

        return redirect()->route('clientes.index')->with('ok', 'Cliente actualizado correctamente.');
    }

    public function destroy(Cliente $cliente)
    {
        try {
            $cliente->delete();
        } catch (QueryException $e) {
            return back()->with('error', 'No se puede eliminar el cliente porque tiene facturas registradas.');
        }

        return redirect()->route('clientes.index')->with('ok', 'Cliente eliminado.');
    }

    private function reglas(?Cliente $cliente = null): array
    {
        return [
            'Documento' => $cliente
                ? ['nullable']
                : ['required', 'string', 'max:15', 'regex:/^[A-Za-z0-9\-]+$/', Rule::unique('cliente', 'Documento')],
            'cod_tipo_documento' => ['required', 'integer', Rule::exists('tipo_de_documento', 'id_tipo_documento')],
            'Nombres' => ['required', 'string', 'max:30'],
            'Apellidos' => ['required', 'string', 'max:30'],
            'Direccion' => ['nullable', 'string', 'max:20'],
            'cod_ciudad' => ['required', 'integer', Rule::exists('ciudad', 'Codigo_ciudad')],
            'Telefono' => ['nullable', 'string', 'max:20', 'regex:/^[0-9 +\-()]+$/'],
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
