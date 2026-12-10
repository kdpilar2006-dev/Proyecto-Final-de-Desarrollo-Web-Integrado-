@extends('layouts.app')
@section('titulo', 'Búsqueda')

@php
    $secciones = [
        'clientes' => ['Clientes', 'people-fill'],
        'articulos' => ['Artículos', 'box-seam-fill'],
        'proveedores' => ['Proveedores', 'truck'],
        'facturas' => ['Facturas', 'receipt'],
    ];
@endphp

@section('contenido')
@include('partials.encabezado', ['titulo' => $q !== '' ? 'Resultados para «'.$q.'»' : 'Búsqueda', 'icono' => 'search'])

@if ($q === '')
    <div class="card"><div class="card-body text-muted">Escribe en la barra superior lo que buscas: un documento, un nombre, un artículo o un número de factura.</div></div>
@elseif ($total === 0)
    <div class="card"><div class="card-body text-center py-5">
        <i class="bi bi-emoji-neutral fs-1 text-primary"></i>
        <p class="mb-0 mt-2">No se encontró nada con «{{ $q }}».</p>
    </div></div>
@else
    <p class="text-muted">{{ $total }} resultado(s)</p>
    <div class="row g-4">
        @foreach ($secciones as $clave => [$titulo, $icono])
            @continue($resultados[$clave]->isEmpty())
            <div class="col-lg-6">
                <div class="card h-100">
                    <div class="card-header"><i class="bi bi-{{ $icono }} text-primary"></i> {{ $titulo }} ({{ $resultados[$clave]->count() }})</div>
                    <div class="card-body py-2">
                        @foreach ($resultados[$clave] as $r)
                            @switch($clave)
                                @case('clientes')
                                    <a class="fs-lista-item text-reset" href="{{ route('clientes.show', $r) }}">
                                        <span class="fs-lista-icono"><i class="bi bi-person"></i></span>
                                        <span class="flex-fill"><b class="d-block">{{ $r->nombre_completo }}</b><small class="text-muted">{{ $r->Documento }}</small></span>
                                    </a>
                                    @break
                                @case('articulos')
                                    <a class="fs-lista-item text-reset" href="{{ route('articulos.edit', $r) }}">
                                        <span class="fs-lista-icono"><i class="bi bi-box"></i></span>
                                        <span class="flex-fill"><b class="d-block">{{ $r->descripcion }}</b><small class="text-muted">Cód. {{ $r->id_articulo }} · @soles($r->precio_venta)</small></span>
                                        <span class="badge {{ $r->stock == 0 ? 'bg-danger' : ($r->stock_bajo ? 'bg-warning' : 'bg-success') }}">{{ $r->stock }} und.</span>
                                    </a>
                                    @break
                                @case('proveedores')
                                    <a class="fs-lista-item text-reset" href="{{ route('proveedores.show', $r) }}">
                                        <span class="fs-lista-icono"><i class="bi bi-truck"></i></span>
                                        <span class="flex-fill"><b class="d-block">{{ $r->Nombre_comercial }}</b><small class="text-muted">{{ $r->No_documento }} · {{ $r->Nombre }} {{ $r->Apellido }}</small></span>
                                    </a>
                                    @break
                                @case('facturas')
                                    <a class="fs-lista-item text-reset" href="{{ route('facturas.show', $r) }}">
                                        <span class="fs-lista-icono"><i class="bi bi-receipt"></i></span>
                                        <span class="flex-fill"><b class="d-block">{{ $r->Nnm_factura }}</b><small class="text-muted">{{ $r->cliente?->nombre_completo }} · {{ $r->Fecha_facturacion }}</small></span>
                                        <strong>@soles($r->total_factura)</strong>
                                    </a>
                                    @break
                            @endswitch
                        @endforeach
                    </div>
                </div>
            </div>
        @endforeach
    </div>
@endif
@endsection
