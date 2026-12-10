@extends('layouts.app')
@section('titulo', $proveedor->Nombre_comercial)

@section('contenido')
<div class="fs-titulo">
    <h1><span class="fs-burbuja"><i class="bi bi-truck"></i></span> {{ $proveedor->Nombre_comercial }}</h1>
    <div class="d-flex gap-2">
        <a href="{{ route('articulos.create', ['proveedor' => $proveedor->No_documento]) }}" class="btn btn-primary"><i class="bi bi-plus-lg"></i> Nuevo artículo</a>
        <a href="{{ route('proveedores.edit', $proveedor) }}" class="btn btn-outline-primary"><i class="bi bi-pencil"></i> Editar</a>
        <a href="{{ route('proveedores.index') }}" class="btn btn-outline-secondary">Volver</a>
    </div>
</div>
<div class="row g-3">
    <div class="col-lg-4">
        <div class="card"><div class="card-body">
            <dl class="row mb-0">
                <dt class="col-5">{{ $proveedor->tipoDocumento?->Descripcion }}</dt><dd class="col-7">{{ $proveedor->No_documento }}</dd>
                <dt class="col-5">Contacto</dt><dd class="col-7">{{ $proveedor->Nombre }} {{ $proveedor->Apellido }}</dd>
                <dt class="col-5">Dirección</dt><dd class="col-7">{{ $proveedor->direccion ?: '—' }}</dd>
                <dt class="col-5">Ciudad</dt><dd class="col-7">{{ $proveedor->ciudad?->Nombre_ciudad }}</dd>
                <dt class="col-5">Teléfono</dt><dd class="col-7">{{ $proveedor->Telefono ?: '—' }}</dd>
            </dl>
        </div></div>
    </div>
    <div class="col-lg-8">
        <div class="card">
            <div class="card-header bg-white"><strong>Artículos suministrados ({{ $proveedor->articulos->count() }})</strong></div>
            <div class="table-responsive">
                <table class="table table-hover fs-tabla-animada mb-0">
                    <thead><tr><th>Cód.</th><th>Descripción</th><th>Tipo</th><th class="text-end">P. costo</th><th class="text-end">Stock</th></tr></thead>
                    <tbody>
                    @forelse ($proveedor->articulos as $a)
                        <tr>
                            <td>{{ $a->id_articulo }}</td>
                            <td><a href="{{ route('articulos.edit', $a) }}">{{ $a->descripcion }}</a></td>
                            <td>{{ $a->tipo?->descripcion_articulo }}</td>
                            <td class="text-end">@soles($a->precio_costo)</td>
                            <td class="text-end">{{ $a->stock }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="text-center text-muted py-3">Sin artículos registrados.</td></tr>
                    @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
@endsection
