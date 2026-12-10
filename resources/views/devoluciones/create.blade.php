@extends('layouts.app')
@section('titulo', 'Registrar devolución')

@section('contenido')
@include('partials.encabezado', ['titulo' => 'Registrar devolución', 'icono' => 'arrow-return-left'])

<div class="card mb-3"><div class="card-body">
    <form method="GET" class="row g-2 align-items-end">
        <div class="col-md-5">
            <label class="form-label">Número de factura</label>
            <input type="text" name="factura" value="{{ old('factura', $factura?->Nnm_factura ?? request('factura')) }}" class="form-control" placeholder="Ej. {{ config('facturacion.serie') }}-00000001" required>
        </div>
        <div class="col-md-2">
            <button class="btn btn-primary w-100"><i class="bi bi-search"></i> Buscar factura</button>
        </div>
    </form>
</div></div>

@if ($factura)
    <div class="card">
        <div class="card-header bg-white">
            <strong>Factura {{ $factura->Nnm_factura }}</strong> · {{ $factura->Fecha_facturacion }} ·
            {{ $factura->cliente?->nombre_completo }} ({{ $factura->cod_cliente }})
            <a href="{{ route('facturas.show', $factura) }}" class="float-end">Ver factura</a>
        </div>
        <div class="table-responsive">
            <table class="table align-middle mb-0">
                <thead>
                <tr><th>Artículo</th><th class="text-center">Vendido</th><th class="text-center">Devuelto</th><th class="text-center">Disponible</th><th style="width:45%">Devolver</th></tr>
                </thead>
                <tbody>
                @foreach ($lineas as $l)
                    <tr>
                        <td>{{ $l->detalle->cod_articulo }} — {{ $l->detalle->articulo?->descripcion }}</td>
                        <td class="text-center">{{ $l->detalle->cantidad }}</td>
                        <td class="text-center">{{ $l->devuelto }}</td>
                        <td class="text-center fw-bold">{{ $l->disponible }}</td>
                        <td>
                            @if ($l->disponible > 0)
                                <form action="{{ route('devoluciones.store') }}" method="POST" class="row g-1">
                                    @csrf
                                    <input type="hidden" name="cod_detallefactura" value="{{ $factura->Nnm_factura }}">
                                    <input type="hidden" name="cod_detallearticulo" value="{{ $l->detalle->cod_articulo }}">
                                    <div class="col-3">
                                        <input type="number" name="cantidad" min="1" max="{{ $l->disponible }}" value="1" class="form-control form-control-sm" required title="Cantidad">
                                    </div>
                                    <div class="col-4">
                                        <input type="text" name="Motivo" maxlength="15" class="form-control form-control-sm" placeholder="Motivo" list="motivos" required>
                                    </div>
                                    <div class="col-3">
                                        <input type="date" name="Fecha_devolucion" value="{{ $hoy }}" class="form-control form-control-sm" required>
                                    </div>
                                    <div class="col-2">
                                        <button class="btn btn-sm btn-warning w-100" title="Registrar"><i class="bi bi-check-lg"></i></button>
                                    </div>
                                </form>
                            @else
                                <span class="badge bg-secondary">Devuelto en su totalidad</span>
                            @endif
                        </td>
                    </tr>
                @endforeach
                </tbody>
            </table>
        </div>
        <div class="card-footer bg-white small text-muted">
            Las unidades devueltas regresan automáticamente al stock del artículo.
        </div>
    </div>
    <datalist id="motivos">
        <option value="Producto dañado"><option value="Vencido"><option value="Error de pedido">
        <option value="Garantía"><option value="Cambio">
    </datalist>
@endif
@endsection
