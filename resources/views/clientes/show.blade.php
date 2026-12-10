@extends('layouts.app')
@section('titulo', $cliente->nombre_completo)

@section('contenido')
<div class="fs-titulo">
    <h1><span class="fs-burbuja"><i class="bi bi-person"></i></span> {{ $cliente->nombre_completo }}</h1>
    <div class="d-flex gap-2">
        <a href="{{ route('facturas.create', ['cliente' => $cliente->Documento]) }}" class="btn btn-success"><i class="bi bi-cart-plus"></i> Facturar</a>
        <a href="{{ route('clientes.edit', $cliente) }}" class="btn btn-outline-primary"><i class="bi bi-pencil"></i> Editar</a>
        <a href="{{ route('clientes.index') }}" class="btn btn-outline-secondary">Volver</a>
    </div>
</div>

<div class="row g-3">
    <div class="col-lg-4">
        <div class="card">
            <div class="card-body">
                <dl class="row mb-0">
                    <dt class="col-5">{{ $cliente->tipoDocumento?->Descripcion }}</dt><dd class="col-7">{{ $cliente->Documento }}</dd>
                    <dt class="col-5">Dirección</dt><dd class="col-7">{{ $cliente->Direccion ?: '—' }}</dd>
                    <dt class="col-5">Ciudad</dt><dd class="col-7">{{ $cliente->ciudad?->Nombre_ciudad }}</dd>
                    <dt class="col-5">Teléfono</dt><dd class="col-7">{{ $cliente->Telefono ?: '—' }}</dd>
                    <dt class="col-5">Total comprado</dt><dd class="col-7 fw-bold">@soles($totalComprado)</dd>
                </dl>
            </div>
        </div>
    </div>
    <div class="col-lg-8">
        <div class="card">
            <div class="card-header bg-white"><strong>Historial de compras</strong></div>
            <div class="table-responsive">
                <table class="table table-hover fs-tabla-animada mb-0">
                    <thead><tr><th>N.°</th><th>Fecha</th><th>Forma de pago</th><th class="text-end">Total</th></tr></thead>
                    <tbody>
                    @forelse ($facturas as $f)
                        <tr>
                            <td><a href="{{ route('facturas.show', $f) }}">{{ $f->Nnm_factura }}</a></td>
                            <td>{{ $f->Fecha_facturacion }}</td>
                            <td>{{ $f->formaPago?->Descripcion_formapago }}</td>
                            <td class="text-end">@soles($f->total_factura)</td>
                        </tr>
                    @empty
                        <tr><td colspan="4" class="text-center text-muted py-3">El cliente no tiene compras.</td></tr>
                    @endforelse
                    </tbody>
                </table>
            </div>
            @if ($facturas->hasPages())<div class="card-footer bg-white">{{ $facturas->links() }}</div>@endif
        </div>
    </div>
</div>
@endsection
