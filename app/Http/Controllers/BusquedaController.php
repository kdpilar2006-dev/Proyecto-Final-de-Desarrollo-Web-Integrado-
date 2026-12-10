<?php

namespace App\Http\Controllers;

use App\Models\Articulo;
use App\Models\Cliente;
use App\Models\Factura;
use App\Models\Proveedor;
use Illuminate\Http\Request;

/** Buscador general de la barra superior. */
class BusquedaController extends Controller
{
    public function __invoke(Request $request)
    {
        $q = trim((string) $request->query('q'));

        $resultados = [
            'clientes' => collect(), 'articulos' => collect(),
            'proveedores' => collect(), 'facturas' => collect(),
        ];

        if ($q !== '') {
            $resultados['clientes'] = Cliente::buscar($q)->orderBy('Apellidos')->limit(8)->get();
            $resultados['articulos'] = Articulo::buscar($q)->orderBy('descripcion')->limit(8)->get();
            $resultados['proveedores'] = Proveedor::buscar($q)->orderBy('Nombre_comercial')->limit(8)->get();
            $resultados['facturas'] = Factura::with('cliente')
                ->where('Nnm_factura', 'like', "%{$q}%")
                ->orWhereHas('cliente', fn ($c) => $c->buscar($q))
                ->orderByDesc('Nnm_factura')->limit(8)->get();
        }

        return view('busqueda', [
            'q' => $q,
            'resultados' => $resultados,
            'total' => collect($resultados)->sum(fn ($r) => $r->count()),
        ]);
    }
}
