@extends('layouts.app')
@section('titulo', 'Factura '.$factura->Nnm_factura)

@section('contenido')
<div class="fs-titulo">
    <h1><span class="fs-burbuja"><i class="bi bi-receipt"></i></span> Factura {{ $factura->Nnm_factura }}</h1>
    <div class="d-flex gap-2">
        <a href="{{ route('facturas.pdf', $factura) }}" class="btn btn-pdf"><i class="bi bi-file-earmark-pdf-fill"></i> PDF</a>
        <a href="{{ route('exportar', ['reporte' => 'factura', 'formato' => 'excel', 'numero' => $factura->Nnm_factura]) }}" class="btn btn-excel"><i class="bi bi-file-earmark-spreadsheet-fill"></i> Excel</a>
        <a href="{{ route('facturas.imprimir', $factura) }}" target="_blank" class="btn btn-outline-secondary"><i class="bi bi-printer"></i> Imprimir</a>
        <a href="{{ route('devoluciones.create', ['factura' => $factura->Nnm_factura]) }}" class="btn btn-outline-warning"><i class="bi bi-arrow-return-left"></i> Registrar devolución</a>
        <a href="{{ route('facturas.create') }}" class="btn btn-success"><i class="bi bi-cart-plus"></i> Nueva venta</a>
    </div>
</div>

<div class="card mb-3">
    <div class="card-body row">
        <div class="col-md-6">
            <div class="text-muted small text-uppercase">Cliente</div>
            <div class="fw-semibold"><a href="{{ route('clientes.show', $factura->cliente) }}">{{ $factura->cliente->nombre_completo }}</a></div>
            <div>{{ $factura->cliente->tipoDocumento?->Descripcion }} {{ $factura->cliente->Documento }}</div>
            <div class="text-muted">{{ $factura->cliente->Direccion }} {{ $factura->cliente->ciudad?->Nombre_ciudad }}</div>
        </div>
        <div class="col-md-6 text-md-end">
            <div><span class="text-muted">Fecha:</span> {{ $factura->Fecha_facturacion }}</div>
            <div><span class="text-muted">Forma de pago:</span> {{ $factura->formaPago?->Descripcion_formapago }}</div>
            <div><span class="text-muted">Atendido por:</span> {{ $factura->Nombre_empleado }}</div>
        </div>
    </div>
</div>

<div class="card mb-3">
    <div class="table-responsive">
        <table class="table mb-0">
            <thead><tr><th>Cód.</th><th>Descripción</th><th class="text-center">Cantidad</th><th class="text-end">P. unit.</th><th class="text-end">Importe</th></tr></thead>
            <tbody>
            @foreach ($factura->detalles as $d)
                <tr>
                    <td>{{ $d->cod_articulo }}</td>
                    <td>{{ $d->articulo?->descripcion }}</td>
                    <td class="text-center">{{ $d->cantidad }}</td>
                    <td class="text-end">@soles($d->precio_unitario)</td>
                    <td class="text-end">@soles($d->total)</td>
                </tr>
            @endforeach
            </tbody>
            <tfoot>
            <tr><td colspan="4" class="text-end">Subtotal</td><td class="text-end">@soles($factura->subtotal)</td></tr>
            <tr><td colspan="4" class="text-end">IGV ({{ config('facturacion.igv') * 100 }}%)</td><td class="text-end">@soles($factura->IVA)</td></tr>
            <tr class="fs-5"><th colspan="4" class="text-end">Total</th><th class="text-end">@soles($factura->total_factura)</th></tr>
            </tfoot>
        </table>
    </div>
</div>

@if ($factura->devoluciones->isNotEmpty())
    <div class="card border-warning">
        <div class="card-header bg-warning-subtle"><strong><i class="bi bi-arrow-return-left"></i> Devoluciones de esta factura</strong></div>
        <table class="table mb-0">
            <thead><tr><th>Artículo</th><th class="text-center">Cantidad</th><th>Motivo</th><th>Fecha</th></tr></thead>
            <tbody>
            @foreach ($factura->devoluciones as $dev)
                <tr>
                    <td>{{ $dev->articulo?->descripcion }}</td>
                    <td class="text-center">{{ $dev->cantidad }}</td>
                    <td>{{ $dev->Motivo }}</td>
                    <td>{{ $dev->Fecha_devolucion }}</td>
                </tr>
            @endforeach
            </tbody>
        </table>
    </div>
@endif
@endsection
