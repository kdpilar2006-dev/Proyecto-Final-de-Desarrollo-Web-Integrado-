@extends('layouts.app')
@section('titulo', 'Devoluciones')

@section('contenido')
@include('partials.encabezado', ['titulo' => 'Devoluciones', 'icono' => 'arrow-return-left', 'boton' => [route('devoluciones.create'), 'Registrar devolución'], 'exportar' => 'devoluciones'])

<div class="card mb-3"><div class="card-body">
    <form method="GET" class="row g-2 align-items-end">
        <div class="col-md-4">
            <label class="form-label small text-muted">N.° factura</label>
            <input type="text" name="factura" value="{{ request('factura') }}" class="form-control">
        </div>
        <div class="col-md-3">
            <label class="form-label small text-muted">Desde</label>
            <input type="date" name="desde" value="{{ request('desde') }}" class="form-control">
        </div>
        <div class="col-md-3">
            <label class="form-label small text-muted">Hasta</label>
            <input type="date" name="hasta" value="{{ request('hasta') }}" class="form-control">
        </div>
        <div class="col-md-2 d-flex gap-2">
            <button class="btn btn-primary flex-fill"><i class="bi bi-search"></i></button>
            <a href="{{ route('devoluciones.index') }}" class="btn btn-outline-secondary"><i class="bi bi-x-lg"></i></a>
        </div>
    </form>
</div></div>

<div class="card">
    <div class="table-responsive">
        <table class="table table-hover fs-tabla-animada align-middle mb-0">
            <thead><tr><th>Fecha</th><th>Factura</th><th>Cliente</th><th>Artículo</th><th class="text-center">Cantidad</th><th>Motivo</th></tr></thead>
            <tbody>
            @forelse ($devoluciones as $d)
                <tr>
                    <td>{{ $d->Fecha_devolucion }}</td>
                    <td><a href="{{ route('facturas.show', $d->cod_detallefactura) }}">{{ $d->cod_detallefactura }}</a></td>
                    <td>{{ $d->factura?->cliente?->nombre_completo }}</td>
                    <td>{{ $d->articulo?->descripcion }}</td>
                    <td class="text-center">{{ $d->cantidad }}</td>
                    <td>{{ $d->Motivo }}</td>
                </tr>
            @empty
                <tr><td colspan="6" class="text-center text-muted py-4">No hay devoluciones registradas.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
    @if ($devoluciones->hasPages())<div class="card-footer bg-white">{{ $devoluciones->links() }}</div>@endif
</div>
@endsection
