@extends('layouts.app')
@section('titulo', 'Clientes')

@section('contenido')
@include('partials.encabezado', ['titulo' => 'Clientes', 'icono' => 'people', 'boton' => [route('clientes.create'), 'Registrar cliente'], 'exportar' => 'clientes'])

<div class="card mb-3">
    <div class="card-body">
        <form method="GET" class="row g-2 align-items-end">
            <div class="col-md-6">
                <label class="form-label small text-muted">Buscar cliente</label>
                <div class="input-group">
                    <span class="input-group-text"><i class="bi bi-search"></i></span>
                    <input type="text" name="buscar" value="{{ $buscar }}" class="form-control" placeholder="Documento, nombres o apellidos" autofocus>
                </div>
            </div>
            <div class="col-md-3">
                <label class="form-label small text-muted">Ciudad</label>
                <select name="ciudad" class="form-select">
                    <option value="">Todas</option>
                    @foreach ($ciudades as $c)
                        <option value="{{ $c->Codigo_ciudad }}" @selected(request('ciudad') == $c->Codigo_ciudad)>{{ $c->Nombre_ciudad }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-3 d-flex gap-2">
                <button class="btn btn-primary flex-fill"><i class="bi bi-search"></i> Buscar</button>
                <a href="{{ route('clientes.index') }}" class="btn btn-outline-secondary">Limpiar</a>
            </div>
        </form>
    </div>
</div>

<div class="card">
    <div class="table-responsive">
        <table class="table table-hover fs-tabla-animada align-middle mb-0">
            <thead>
            <tr>
                <th>Documento</th><th>Cliente</th><th>Dirección</th><th>Ciudad</th><th>Teléfono</th>
                <th class="text-center">Facturas</th><th class="text-end">Acciones</th>
            </tr>
            </thead>
            <tbody>
            @forelse ($clientes as $cliente)
                <tr>
                    <td><span class="badge bg-secondary">{{ $cliente->tipoDocumento?->Descripcion }}</span> {{ $cliente->Documento }}</td>
                    <td><a href="{{ route('clientes.show', $cliente) }}">{{ $cliente->Apellidos }}, {{ $cliente->Nombres }}</a></td>
                    <td>{{ $cliente->Direccion }}</td>
                    <td>{{ $cliente->ciudad?->Nombre_ciudad }}</td>
                    <td>{{ $cliente->Telefono }}</td>
                    <td class="text-center">{{ $cliente->facturas_count }}</td>
                    <td class="text-end text-nowrap">
                        <a href="{{ route('facturas.create', ['cliente' => $cliente->Documento]) }}" class="btn btn-sm btn-success" title="Facturar"><i class="bi bi-cart-plus"></i></a>
                        <a href="{{ route('clientes.edit', $cliente) }}" class="btn btn-sm btn-outline-primary" title="Editar"><i class="bi bi-pencil"></i></a>
                        <form action="{{ route('clientes.destroy', $cliente) }}" method="POST" class="d-inline" data-confirmar="¿Eliminar al cliente {{ $cliente->nombre_completo }}?">
                            @csrf @method('DELETE')
                            <button class="btn btn-sm btn-outline-danger" title="Eliminar"><i class="bi bi-trash"></i></button>
                        </form>
                    </td>
                </tr>
            @empty
                <tr><td colspan="7" class="text-center text-muted py-4">No se encontraron clientes.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
    @if ($clientes->hasPages())
        <div class="card-footer bg-white">{{ $clientes->links() }}</div>
    @endif
</div>
@endsection
