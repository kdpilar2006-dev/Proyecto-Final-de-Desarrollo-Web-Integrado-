<?php

namespace App\Reportes;

use App\Http\Controllers\ConsultaController;
use App\Models\Articulo;
use App\Models\Cliente;
use App\Models\Devolucion;
use App\Models\Factura;
use App\Models\Proveedor;
use App\Services\Estadisticas;
use Illuminate\Http\Request;

/**
 * Construye cada reporte exportable aplicando los mismos filtros
 * que la pantalla desde la que se exporta (se reciben por query string).
 */
class Reportes
{
    public const DISPONIBLES = [
        'clientes', 'proveedores', 'articulos', 'facturas', 'devoluciones', 'factura',
        'ventas_fecha', 'ventas_cliente', 'mas_vendidos', 'stock_bajo', 'por_proveedor', 'ventas_forma_pago',
        'stock_categoria', 'mas_devueltos',
    ];

    public function __construct(private Estadisticas $estadisticas)
    {
    }

    public function generar(string $clave, Request $request): Reporte
    {
        abort_unless(in_array($clave, self::DISPONIBLES, true), 404);

        $metodo = lcfirst(str_replace('_', '', ucwords($clave, '_')));

        return $this->{$metodo}($request);
    }

    /* ---------------------------- Registros ---------------------------- */

    private function clientes(Request $r): Reporte
    {
        $clientes = Cliente::with(['tipoDocumento', 'ciudad'])
            ->withCount('facturas')
            ->withSum('facturas', 'total_factura')
            ->buscar($r->query('buscar'))
            ->when($r->filled('ciudad'), fn ($q) => $q->where('cod_ciudad', $r->query('ciudad')))
            ->orderBy('Apellidos')->orderBy('Nombres')
            ->get();

        $filas = $clientes->map(fn ($c) => [
            $c->tipoDocumento?->Descripcion, $c->Documento, $c->Apellidos, $c->Nombres,
            $c->Direccion, $c->ciudad?->Nombre_ciudad, $c->Telefono,
            (int) $c->facturas_count, (int) $c->facturas_sum_total_factura,
        ])->all();

        return new Reporte(
            titulo: 'Lista de clientes',
            columnas: ['Tipo', 'Documento', 'Apellidos', 'Nombres', 'Dirección', 'Ciudad', 'Teléfono', 'Facturas', 'Total comprado'],
            filas: $filas,
            formatos: [7 => Reporte::ENTERO, 8 => Reporte::MONEDA],
            totales: ['Total', count($filas).' clientes', '', '', '', '', '', $clientes->sum('facturas_count'), (int) $clientes->sum('facturas_sum_total_factura')],
            filtros: array_filter(['Búsqueda' => $r->query('buscar')]),
            orientacion: 'landscape',
            archivo: 'clientes',
        );
    }

    private function proveedores(Request $r): Reporte
    {
        $proveedores = Proveedor::with(['tipoDocumento', 'ciudad'])
            ->withCount('articulos')
            ->buscar($r->query('buscar'))
            ->orderBy('Nombre_comercial')
            ->get();

        $filas = $proveedores->map(fn ($p) => [
            $p->tipoDocumento?->Descripcion, $p->No_documento, $p->Nombre_comercial,
            $p->Nombre.' '.$p->Apellido, $p->direccion, $p->ciudad?->Nombre_ciudad, $p->Telefono,
            (int) $p->articulos_count,
        ])->all();

        return new Reporte(
            titulo: 'Lista de proveedores',
            columnas: ['Tipo', 'Documento', 'Nombre comercial', 'Contacto', 'Dirección', 'Ciudad', 'Teléfono', 'Artículos'],
            filas: $filas,
            formatos: [7 => Reporte::ENTERO],
            filtros: array_filter(['Búsqueda' => $r->query('buscar')]),
            orientacion: 'landscape',
            archivo: 'proveedores',
        );
    }

    private function articulos(Request $r): Reporte
    {
        $articulos = Articulo::with(['tipo', 'proveedor'])
            ->buscar($r->query('buscar'))
            ->when($r->filled('tipo'), fn ($q) => $q->where('cod_tipo_articulo', $r->query('tipo')))
            ->when($r->filled('proveedor'), fn ($q) => $q->where('cod_proveedor', $r->query('proveedor')))
            ->when($r->boolean('stock_bajo'), fn ($q) => $q->where('stock', '<=', config('facturacion.stock_minimo')))
            ->orderBy('descripcion')
            ->get();

        $filas = $articulos->map(fn ($a) => [
            $a->id_articulo, $a->descripcion, $a->tipo?->descripcion_articulo, $a->proveedor?->Nombre_comercial,
            $a->precio_costo, $a->precio_venta, $a->stock, $a->stock * $a->precio_costo, $a->fecha_ingreso,
        ])->all();

        return new Reporte(
            titulo: 'Lista de artículos e inventario valorizado',
            columnas: ['Cód.', 'Descripción', 'Tipo', 'Proveedor', 'P. costo', 'P. venta', 'Stock', 'Valor a costo', 'Últ. ingreso'],
            filas: $filas,
            formatos: [0 => Reporte::ENTERO, 4 => Reporte::MONEDA, 5 => Reporte::MONEDA, 6 => Reporte::ENTERO, 7 => Reporte::MONEDA],
            totales: ['', count($filas).' artículos', '', '', '', '', $articulos->sum('stock'), $articulos->sum(fn ($a) => $a->stock * $a->precio_costo), ''],
            filtros: array_filter([
                'Búsqueda' => $r->query('buscar'),
                'Solo stock bajo' => $r->boolean('stock_bajo') ? 'Sí' : null,
            ]),
            orientacion: 'landscape',
            archivo: 'articulos',
        );
    }

    private function facturas(Request $r): Reporte
    {
        $facturas = Factura::with(['cliente', 'formaPago'])
            ->when($r->filled('numero'), fn ($q) => $q->where('Nnm_factura', 'like', '%'.$r->query('numero').'%'))
            ->when($r->filled('cliente'), fn ($q) => $q->whereHas('cliente', fn ($c) => $c->buscar($r->query('cliente'))))
            ->when($r->filled('desde'), fn ($q) => $q->where('Fecha_facturacion', '>=', $r->query('desde')))
            ->when($r->filled('hasta'), fn ($q) => $q->where('Fecha_facturacion', '<=', $r->query('hasta')))
            ->orderByDesc('Nnm_factura')
            ->get();

        $filas = $facturas->map(fn ($f) => [
            $f->Nnm_factura, $f->Fecha_facturacion, $f->cod_cliente, $f->cliente?->nombre_completo,
            $f->Nombre_empleado, $f->formaPago?->Descripcion_formapago, $f->subtotal, $f->IVA, $f->total_factura,
        ])->all();

        return new Reporte(
            titulo: 'Facturas emitidas',
            columnas: ['N.° factura', 'Fecha', 'Documento', 'Cliente', 'Empleado', 'Forma de pago', 'Subtotal', 'IGV', 'Total'],
            filas: $filas,
            formatos: [6 => Reporte::MONEDA, 7 => Reporte::MONEDA, 8 => Reporte::MONEDA],
            totales: [count($filas).' facturas', '', '', '', '', '', $facturas->sum('subtotal'), $facturas->sum('IVA'), $facturas->sum('total_factura')],
            filtros: array_filter([
                'Número' => $r->query('numero'), 'Cliente' => $r->query('cliente'),
                'Desde' => $r->query('desde'), 'Hasta' => $r->query('hasta'),
            ]),
            orientacion: 'landscape',
            archivo: 'facturas',
        );
    }

    /** Detalle de una sola factura (para Excel; el PDF usa su propia plantilla). */
    private function factura(Request $r): Reporte
    {
        $factura = Factura::with(['cliente', 'formaPago', 'detalles.articulo'])->findOrFail($r->query('numero'));

        $filas = $factura->detalles->map(fn ($d) => [
            $d->cod_articulo, $d->articulo?->descripcion, $d->cantidad, $d->precio_unitario, $d->total,
        ])->all();
        $filas[] = ['', '', '', 'Subtotal', $factura->subtotal];
        $filas[] = ['', '', '', 'IGV', $factura->IVA];

        return new Reporte(
            titulo: 'Factura '.$factura->Nnm_factura,
            columnas: ['Cód.', 'Descripción', 'Cantidad', 'P. unitario', 'Importe'],
            filas: $filas,
            formatos: [2 => Reporte::ENTERO, 3 => Reporte::MONEDA, 4 => Reporte::MONEDA],
            totales: ['', '', '', 'TOTAL', $factura->total_factura],
            filtros: [
                'Cliente' => $factura->cliente?->nombre_completo.' ('.$factura->cod_cliente.')',
                'Fecha' => $factura->Fecha_facturacion,
                'Forma de pago' => $factura->formaPago?->Descripcion_formapago,
                'Empleado' => $factura->Nombre_empleado,
            ],
            archivo: 'factura_'.$factura->Nnm_factura,
        );
    }

    private function devoluciones(Request $r): Reporte
    {
        $devoluciones = Devolucion::with(['factura.cliente', 'articulo'])
            ->when($r->filled('factura'), fn ($q) => $q->where('cod_detallefactura', 'like', '%'.$r->query('factura').'%'))
            ->when($r->filled('desde'), fn ($q) => $q->where('Fecha_devolucion', '>=', $r->query('desde')))
            ->when($r->filled('hasta'), fn ($q) => $q->where('Fecha_devolucion', '<=', $r->query('hasta')))
            ->orderByDesc('Fecha_devolucion')
            ->get();

        $filas = $devoluciones->map(fn ($d) => [
            $d->Fecha_devolucion, $d->cod_detallefactura, $d->factura?->cliente?->nombre_completo,
            $d->cod_detallearticulo, $d->articulo?->descripcion, $d->cantidad, $d->Motivo,
        ])->all();

        return new Reporte(
            titulo: 'Devoluciones',
            columnas: ['Fecha', 'Factura', 'Cliente', 'Cód.', 'Artículo', 'Cantidad', 'Motivo'],
            filas: $filas,
            formatos: [3 => Reporte::ENTERO, 5 => Reporte::ENTERO],
            totales: [count($filas).' registros', '', '', '', '', $devoluciones->sum('cantidad'), ''],
            filtros: array_filter(['Factura' => $r->query('factura'), 'Desde' => $r->query('desde'), 'Hasta' => $r->query('hasta')]),
            orientacion: 'landscape',
            archivo: 'devoluciones',
        );
    }

    /* ---------------------------- Consultas ---------------------------- */

    private function ventasFecha(Request $r): Reporte
    {
        [$desde, $hasta] = Estadisticas::rango($r);
        $dias = $this->estadisticas->ventasPorFecha($desde, $hasta);

        return new Reporte(
            titulo: ConsultaController::TIPOS['ventas_fecha'],
            columnas: ['Fecha', 'Facturas', 'Subtotal', 'IGV', 'Total'],
            filas: $dias->map(fn ($d) => [$d->fecha, (int) $d->facturas, (int) $d->subtotal, (int) $d->igv, (int) $d->total])->all(),
            formatos: [1 => Reporte::ENTERO, 2 => Reporte::MONEDA, 3 => Reporte::MONEDA, 4 => Reporte::MONEDA],
            totales: ['Total', $dias->sum('facturas'), $dias->sum('subtotal'), $dias->sum('igv'), $dias->sum('total')],
            filtros: ['Desde' => $desde, 'Hasta' => $hasta],
            archivo: 'ventas_por_fecha',
        );
    }

    private function ventasCliente(Request $r): Reporte
    {
        [$desde, $hasta] = Estadisticas::rango($r);
        $documento = $r->query('cliente') ?: null;
        $ranking = $this->estadisticas->ventasPorCliente($documento, $desde, $hasta);

        return new Reporte(
            titulo: ConsultaController::TIPOS['ventas_cliente'],
            columnas: ['#', 'Documento', 'Apellidos', 'Nombres', 'Facturas', 'Total comprado'],
            filas: $ranking->values()->map(fn ($c, $i) => [$i + 1, $c->Documento, $c->Apellidos, $c->Nombres, (int) $c->facturas, (int) $c->total])->all(),
            formatos: [0 => Reporte::ENTERO, 4 => Reporte::ENTERO, 5 => Reporte::MONEDA],
            totales: ['', 'Total', '', '', $ranking->sum('facturas'), $ranking->sum('total')],
            filtros: array_filter(['Desde' => $desde, 'Hasta' => $hasta, 'Cliente' => $documento]),
            archivo: 'compras_por_cliente',
        );
    }

    private function masVendidos(Request $r): Reporte
    {
        [$desde, $hasta] = Estadisticas::rango($r);
        $filas = $this->estadisticas->masVendidos($desde, $hasta);

        return new Reporte(
            titulo: ConsultaController::TIPOS['mas_vendidos'],
            columnas: ['#', 'Cód.', 'Artículo', 'Vendidas', 'Devueltas', 'Netas', 'Importe', 'Stock actual'],
            filas: $filas->values()->map(fn ($a, $i) => [
                $i + 1, $a->id_articulo, $a->descripcion, (int) $a->vendidas, (int) $a->devueltas,
                (int) $a->vendidas - (int) $a->devueltas, (int) $a->importe, (int) $a->stock,
            ])->all(),
            formatos: [0 => Reporte::ENTERO, 1 => Reporte::ENTERO, 3 => Reporte::ENTERO, 4 => Reporte::ENTERO, 5 => Reporte::ENTERO, 6 => Reporte::MONEDA, 7 => Reporte::ENTERO],
            totales: ['', '', 'Total', $filas->sum('vendidas'), $filas->sum('devueltas'), $filas->sum('vendidas') - $filas->sum('devueltas'), $filas->sum('importe'), ''],
            filtros: ['Desde' => $desde, 'Hasta' => $hasta],
            archivo: 'mas_vendidos',
        );
    }

    private function masDevueltos(Request $r): Reporte
    {
        [$desde, $hasta] = Estadisticas::rango($r);
        $filas = $this->estadisticas->masDevueltos($desde, $hasta, 50);

        return new Reporte(
            titulo: 'Artículos más devueltos',
            columnas: ['Cód.', 'Artículo', 'Devoluciones', 'Unidades devueltas'],
            filas: $filas->map(fn ($a) => [$a->id_articulo, $a->descripcion, (int) $a->devoluciones, (int) $a->unidades])->all(),
            formatos: [0 => Reporte::ENTERO, 2 => Reporte::ENTERO, 3 => Reporte::ENTERO],
            totales: ['', 'Total', $filas->sum('devoluciones'), $filas->sum('unidades')],
            filtros: ['Desde' => $desde, 'Hasta' => $hasta],
            archivo: 'mas_devueltos',
        );
    }

    private function stockBajo(Request $r): Reporte
    {
        $minimo = (int) ($r->query('minimo') ?? config('facturacion.stock_minimo'));
        $articulos = $this->estadisticas->stockBajo($minimo);

        return new Reporte(
            titulo: ConsultaController::TIPOS['stock_bajo'],
            columnas: ['Cód.', 'Artículo', 'Tipo', 'Proveedor', 'Teléfono proveedor', 'Stock'],
            filas: $articulos->map(fn ($a) => [
                $a->id_articulo, $a->descripcion, $a->tipo?->descripcion_articulo,
                $a->proveedor?->Nombre_comercial, $a->proveedor?->Telefono, $a->stock,
            ])->all(),
            formatos: [0 => Reporte::ENTERO, 5 => Reporte::ENTERO],
            filtros: ['Stock menor o igual a' => $minimo],
            archivo: 'stock_bajo',
        );
    }

    private function porProveedor(Request $r): Reporte
    {
        $proveedores = $this->estadisticas->porProveedor($r->query('proveedor') ?: null);

        $filas = [];
        foreach ($proveedores as $p) {
            foreach ($p->articulos as $a) {
                $filas[] = [$p->Nombre_comercial, $a->id_articulo, $a->descripcion, $a->stock, $a->precio_costo, $a->stock * $a->precio_costo];
            }
        }

        return new Reporte(
            titulo: ConsultaController::TIPOS['por_proveedor'],
            columnas: ['Proveedor', 'Cód.', 'Artículo', 'Stock', 'P. costo', 'Valor a costo'],
            filas: $filas,
            formatos: [1 => Reporte::ENTERO, 3 => Reporte::ENTERO, 4 => Reporte::MONEDA, 5 => Reporte::MONEDA],
            totales: ['Total', '', '', array_sum(array_column($filas, 3)), '', array_sum(array_column($filas, 5))],
            archivo: 'articulos_por_proveedor',
        );
    }

    private function ventasFormaPago(Request $r): Reporte
    {
        [$desde, $hasta] = Estadisticas::rango($r);
        $filas = $this->estadisticas->ventasPorFormaPago($desde, $hasta);
        $total = max(1, (int) $filas->sum('total'));

        return new Reporte(
            titulo: ConsultaController::TIPOS['ventas_forma_pago'],
            columnas: ['Forma de pago', 'Facturas', 'Total', '% del total'],
            filas: $filas->map(fn ($f) => [$f->forma, (int) $f->facturas, (int) $f->total, round($f->total * 100 / $total, 1).' %'])->all(),
            formatos: [1 => Reporte::ENTERO, 2 => Reporte::MONEDA],
            totales: ['Total', $filas->sum('facturas'), $filas->sum('total'), '100 %'],
            filtros: ['Desde' => $desde, 'Hasta' => $hasta],
            archivo: 'ventas_por_forma_de_pago',
        );
    }

    private function stockCategoria(Request $r): Reporte
    {
        $filas = $this->estadisticas->stockPorCategoria();

        return new Reporte(
            titulo: 'Stock por categoría',
            columnas: ['Categoría', 'Artículos', 'Unidades en stock', 'Con stock bajo', 'Valor a costo'],
            filas: $filas->map(fn ($c) => [$c->categoria, (int) $c->articulos, (int) $c->unidades, (int) $c->bajos, (int) $c->valor])->all(),
            formatos: [1 => Reporte::ENTERO, 2 => Reporte::ENTERO, 3 => Reporte::ENTERO, 4 => Reporte::MONEDA],
            totales: ['Total', $filas->sum('articulos'), $filas->sum('unidades'), $filas->sum('bajos'), $filas->sum('valor')],
            archivo: 'stock_por_categoria',
        );
    }
}
