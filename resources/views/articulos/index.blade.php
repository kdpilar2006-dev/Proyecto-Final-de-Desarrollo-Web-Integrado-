@extends('layouts.app')
@section('titulo', 'Artículos')

@section('contenido')
<div class="fs-titulo">
    <h1><span class="fs-burbuja"><i class="bi bi-box-seam"></i></span> Lista de artículos</h1>
    <div class="d-flex flex-wrap gap-2">
        @include('partials.exportar', ['reporte' => 'articulos'])
        <a href="{{ route('articulos.stock') }}" class="btn btn-outline-primary"><i class="bi bi-arrow-down-up"></i> Actualizar stock</a>
        <a href="{{ route('articulos.create') }}" class="btn btn-primary"><i class="bi bi-plus-lg"></i> Registrar artículo</a>
    </div>
</div>

<div class="card mb-3"><div class="card-body">
    <form method="GET" class="row g-2 align-items-end">
        <div class="col-md-4">
            <label class="form-label small text-muted">Buscar</label>
            <input type="text" name="buscar" value="{{ request('buscar') }}" class="form-control" placeholder="Código o descripción">
        </div>
        <div class="col-md-2">
            <label class="form-label small text-muted">Tipo</label>
            <select name="tipo" class="form-select">
                <option value="">Todos</option>
                @foreach ($tipos as $t)
                    <option value="{{ $t->id_tipoarticulo }}" @selected(request('tipo') == $t->id_tipoarticulo)>{{ $t->descripcion_articulo }}</option>
                @endforeach
            </select>
        </div>
        <div class="col-md-3">
            <label class="form-label small text-muted">Proveedor</label>
            <select name="proveedor" class="form-select">
                <option value="">Todos</option>
                @foreach ($proveedores as $p)
                    <option value="{{ $p->No_documento }}" @selected(request('proveedor') == $p->No_documento)>{{ $p->Nombre_comercial }}</option>
                @endforeach
            </select>
        </div>
        <div class="col-md-1">
            <div class="form-check mb-2">
                <input class="form-check-input" type="checkbox" name="stock_bajo" value="1" id="stock_bajo" @checked(request()->boolean('stock_bajo'))>
                <label class="form-check-label small" for="stock_bajo">Stock bajo</label>
            </div>
        </div>
        <div class="col-md-2 d-flex gap-2">
            <button class="btn btn-primary flex-fill"><i class="bi bi-funnel"></i> Filtrar</button>
            <a href="{{ route('articulos.index') }}" class="btn btn-outline-secondary"><i class="bi bi-x-lg"></i></a>
        </div>
    </form>
</div></div>

<div class="card">
    <div class="table-responsive">
        <table class="table table-hover fs-tabla-animada align-middle mb-0">
            <thead>
            <tr>
                <th>Cód.</th><th>Descripción</th><th>Tipo</th><th>Proveedor</th>
                <th class="text-end">P. costo</th><th class="text-end">P. venta</th><th class="text-center">Stock</th>
                <th>Últ. ingreso</th><th class="text-end">Acciones</th>
            </tr>
            </thead>
            <tbody>
            @forelse ($articulos as $a)
                <tr>
                    <td>{{ $a->id_articulo }}</td>
                    <td>{{ $a->descripcion }}</td>
                    <td>{{ $a->tipo?->descripcion_articulo }}</td>
                    <td>{{ $a->proveedor?->Nombre_comercial }}</td>
                    <td class="text-end">@soles($a->precio_costo)</td>
                    <td class="text-end">@soles($a->precio_venta)</td>
                    <td class="text-center">
                        <span class="badge {{ $a->stock == 0 ? 'bg-danger' : ($a->stock_bajo ? 'bg-warning text-dark' : 'bg-success') }}">{{ $a->stock }}</span>
                    </td>
                    <td>{{ $a->fecha_ingreso }}</td>
                    <td class="text-end text-nowrap">
                        <a href="{{ route('articulos.stock', ['articulo' => $a->id_articulo]) }}" class="btn btn-sm btn-outline-success" title="Actualizar stock"><i class="bi bi-arrow-down-up"></i></a>
                        <a href="{{ route('articulos.edit', $a) }}" class="btn btn-sm btn-outline-primary" title="Editar"><i class="bi bi-pencil"></i></a>
                        <form action="{{ route('articulos.destroy', $a) }}" method="POST" class="d-inline" data-confirmar="¿Eliminar el artículo {{ $a->descripcion }}?">
                            @csrf @method('DELETE')
                            <button class="btn btn-sm btn-outline-danger" title="Eliminar"><i class="bi bi-trash"></i></button>
                        </form>
                    </td>
                </tr>
            @empty
                <tr><td colspan="9" class="text-center text-muted py-4">No se encontraron artículos.</td></tr>
            @endforelse
            </tbody>
            <tfoot class="table-light">
            <tr>
                <th colspan="4">Inventario ({{ $resumen->articulos }} artículos, {{ number_format($resumen->unidades) }} unidades)</th>
                <th class="text-end">@soles($resumen->valor_costo)</th>
                <th class="text-end">@soles($resumen->valor_venta)</th>
                <th colspan="3" class="small text-muted">Valor del inventario a costo / a precio de venta</th>
            </tr>
            </tfoot>
        </table>
    </div>
    @if ($articulos->hasPages())<div class="card-footer bg-white">{{ $articulos->links() }}</div>@endif
</div>
@endsection
