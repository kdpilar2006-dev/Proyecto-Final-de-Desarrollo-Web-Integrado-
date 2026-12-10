<?php

namespace App\Http\Controllers;

use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * Mantenimiento de las tablas de catálogo: ciudades, tipos de documento,
 * tipos de artículo y formas de pago.
 */
class CatalogoController extends Controller
{
    /** tabla => [llave primaria, columna descripción, longitud máx., título] */
    private const CATALOGOS = [
        'ciudad' => ['Codigo_ciudad', 'Nombre_ciudad', 30, 'Ciudades'],
        'tipo_de_documento' => ['id_tipo_documento', 'Descripcion', 10, 'Tipos de documento'],
        'tipo_articulo' => ['id_tipoarticulo', 'descripcion_articulo', 30, 'Tipos de artículo'],
        'forma_de_pago' => ['id_formapago', 'Descripcion_formapago', 20, 'Formas de pago'],
    ];

    public function index()
    {
        $catalogos = [];
        foreach (self::CATALOGOS as $tabla => [$pk, $columna, $max, $titulo]) {
            $catalogos[$tabla] = [
                'titulo' => $titulo,
                'max' => $max,
                'items' => DB::table($tabla)->orderBy($columna)
                    ->get([$pk.' AS id', $columna.' AS descripcion']),
            ];
        }

        return view('catalogos.index', compact('catalogos'));
    }

    public function store(Request $request, string $tabla)
    {
        [$pk, $columna, $max, $titulo] = $this->config($tabla);

        $datos = $request->validate([
            'descripcion' => ['required', 'string', "max:$max", "unique:$tabla,$columna"],
        ]);

        DB::table($tabla)->insert([$columna => $datos['descripcion']]);

        return redirect()->route('catalogos.index')->with('ok', "Registro agregado a {$titulo}.");
    }

    public function destroy(string $tabla, int $id)
    {
        [$pk, , , $titulo] = $this->config($tabla);

        try {
            DB::table($tabla)->where($pk, $id)->delete();
        } catch (QueryException $e) {
            return back()->with('error', "No se puede eliminar: el registro de {$titulo} está en uso.");
        }

        return redirect()->route('catalogos.index')->with('ok', 'Registro eliminado.');
    }

    private function config(string $tabla): array
    {
        abort_unless(isset(self::CATALOGOS[$tabla]), 404);

        return self::CATALOGOS[$tabla];
    }
}
