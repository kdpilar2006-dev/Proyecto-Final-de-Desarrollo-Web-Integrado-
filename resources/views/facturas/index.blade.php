@extends('layouts.app')
@section('titulo', 'Facturas')

@section('contenido')
@include('partials.encabezado', ['titulo' => 'Facturas emitidas', 'icono' => 'file-earmark-text', 'boton' => [route('facturas.create'), 'Nueva venta'], 'exportar' => 'facturas'])

<div class="card mb-3"><div class="card-body">
    <form method="GET" class="row g-2 align-items-end">
        <div class="col-md-2">
            <label class="form-label small text-muted">N.° factura</label>
            <input type="text" name="numero" value="{{ request('numero') }}" class="form-control" placeholder="F001-...">
        </div>
        <div class="col-md-4">
            <label class="form-label small text-muted">Cliente</label>
            <input type="text" name="cliente" value="{{ request('cliente') }}" class="form-control" placeholder="Documento o nombre">
        </div>
        <div class="col-md-2">
            <label class="form-label small text-muted">Desde</label>
            <input type="date" name="desde" value="{{ request('desde') }}" class="form-control">
        </div>
        <div class="col-md-2">
            <label class="form-label small text-muted">Hasta</label>
            <input type="date" name="hasta" value="{{ request('hasta') }}" class="form-control">
        </div>
        <div class="col-md-2 d-flex gap-2">
            <button class="btn btn-primary flex-fill"><i class="bi bi-search"></i></button>
            <a href="{{ route('facturas.index') }}" class="btn btn-outline-secondary"><i class="bi bi-x-lg"></i></a>
        </div>
    </form>
</div></div>

<div class="card">
    <div class="table-responsive">
        <table class="table table-hover fs-tabla-animada align-middle mb-0">
            <thead>
            <tr><th>N.° factura</th><th>Fecha</th><th>Cliente</th><th>Empleado</th><th>Forma de pago</th>
                <th class="text-end">Subtotal</th><th class="text-end">IGV</th><th class="text-end">Total</th><th></th></tr>
            </thead>
            <tbody>
            @forelse ($facturas as $f)
                <tr>
                    <td><a href="{{ route('facturas.show', $f) }}" class="fw-semibold">{{ $f->Nnm_factura }}</a></td>
                    <td>{{ $f->Fecha_facturacion }}</td>
                    <td>{{ $f->cliente?->nombre_completo }}<br><small class="text-muted">{{ $f->cod_cliente }}</small></td>
                    <td>{{ $f->Nombre_empleado }}</td>
                    <td>{{ $f->formaPago?->Descripcion_formapago }}</td>
                    <td class="text-end">@soles($f->subtotal)</td>
                    <td class="text-end">@soles($f->IVA)</td>
                    <td class="text-end fw-semibold">@soles($f->total_factura)</td>
                    <td class="text-end text-nowrap">
                        <a href="{{ route('facturas.show', $f) }}" class="btn btn-sm btn-outline-primary" title="Ver"><i class="bi bi-eye"></i></a>
                        <a href="{{ route('facturas.pdf', $f) }}" class="btn btn-sm btn-pdf" title="Descargar PDF"><i class="bi bi-file-earmark-pdf-fill"></i></a>
                        <a href="{{ route('facturas.imprimir', $f) }}" target="_blank" class="btn btn-sm btn-outline-secondary" title="Imprimir"><i class="bi bi-printer"></i></a>
                    </td>
                </tr>
            @empty
                <tr><td colspan="9" class="text-center text-muted py-4">No hay facturas que coincidan.</td></tr>
            @endforelse
            </tbody>
            <tfoot class="table-light">
            <tr>
                <th colspan="5">{{ $totales->cantidad }} factura(s)</th>
                <th class="text-end">@soles($totales->total - $totales->igv)</th>
                <th class="text-end">@soles($totales->igv)</th>
                <th class="text-end">@soles($totales->total)</th>
                <th></th>
            </tr>
            </tfoot>
        </table>
    </div>
    @if ($facturas->hasPages())<div class="card-footer bg-white">{{ $facturas->links() }}</div>@endif
</div>
@endsection
