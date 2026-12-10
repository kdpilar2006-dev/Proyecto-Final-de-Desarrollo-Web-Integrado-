@extends('layouts.app')
@section('titulo', 'Proveedores')

@section('contenido')
@include('partials.encabezado', ['titulo' => 'Proveedores', 'icono' => 'truck', 'boton' => [route('proveedores.create'), 'Registrar proveedor'], 'exportar' => 'proveedores'])

<div class="card mb-3"><div class="card-body">
    <form method="GET" class="row g-2">
        <div class="col-md-8">
            <input type="text" name="buscar" value="{{ $buscar }}" class="form-control" placeholder="Buscar por documento, nombre comercial o contacto">
        </div>
        <div class="col-md-4 d-flex gap-2">
            <button class="btn btn-primary flex-fill"><i class="bi bi-search"></i> Buscar</button>
            <a href="{{ route('proveedores.index') }}" class="btn btn-outline-secondary">Limpiar</a>
        </div>
    </form>
</div></div>

<div class="card">
    <div class="table-responsive">
        <table class="table table-hover fs-tabla-animada align-middle mb-0">
            <thead>
            <tr><th>Documento</th><th>Nombre comercial</th><th>Contacto</th><th>Dirección</th><th>Ciudad</th><th>Teléfono</th><th class="text-center">Artículos</th><th class="text-end">Acciones</th></tr>
            </thead>
            <tbody>
            @forelse ($proveedores as $p)
                <tr>
                    <td><span class="badge bg-secondary">{{ $p->tipoDocumento?->Descripcion }}</span> {{ $p->No_documento }}</td>
                    <td><a href="{{ route('proveedores.show', $p) }}">{{ $p->Nombre_comercial }}</a></td>
                    <td>{{ $p->Nombre }} {{ $p->Apellido }}</td>
                    <td>{{ $p->direccion }}</td>
                    <td>{{ $p->ciudad?->Nombre_ciudad }}</td>
                    <td>{{ $p->Telefono }}</td>
                    <td class="text-center">{{ $p->articulos_count }}</td>
                    <td class="text-end text-nowrap">
                        <a href="{{ route('proveedores.edit', $p) }}" class="btn btn-sm btn-outline-primary"><i class="bi bi-pencil"></i></a>
                        <form action="{{ route('proveedores.destroy', $p) }}" method="POST" class="d-inline" data-confirmar="¿Eliminar al proveedor {{ $p->Nombre_comercial }}?">
                            @csrf @method('DELETE')
                            <button class="btn btn-sm btn-outline-danger"><i class="bi bi-trash"></i></button>
                        </form>
                    </td>
                </tr>
            @empty
                <tr><td colspan="8" class="text-center text-muted py-4">No se encontraron proveedores.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
    @if ($proveedores->hasPages())<div class="card-footer bg-white">{{ $proveedores->links() }}</div>@endif
</div>
@endsection
