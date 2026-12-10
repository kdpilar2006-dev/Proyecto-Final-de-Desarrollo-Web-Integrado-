@extends('layouts.app')
@section('titulo', 'Consultas')

@php
    $usaFechas = in_array($tipo, ['ventas_fecha', 'ventas_cliente', 'mas_vendidos', 'ventas_forma_pago']);
@endphp

@section('contenido')
@include('partials.encabezado', ['titulo' => 'Consultas', 'icono' => 'clipboard-data', 'exportar' => $tipo,
    'parametros' => array_merge(request()->query(), ['desde' => $desde, 'hasta' => $hasta, 'minimo' => $minimo])])

<ul class="nav nav-pills mb-3 flex-wrap">
    @foreach ($tipos as $clave => $nombre)
        <li class="nav-item">
            <a class="nav-link @if($tipo === $clave) active @endif"
               href="{{ route('consultas.index', ['tipo' => $clave, 'desde' => $desde, 'hasta' => $hasta]) }}">{{ $nombre }}</a>
        </li>
    @endforeach
</ul>

<div class="card mb-3"><div class="card-body">
    <form method="GET" class="row g-2 align-items-end">
        <input type="hidden" name="tipo" value="{{ $tipo }}">
        @if ($usaFechas)
            <div class="col-md-3">
                <label class="form-label small text-muted">Desde</label>
                <input type="date" name="desde" value="{{ $desde }}" class="form-control">
            </div>
            <div class="col-md-3">
                <label class="form-label small text-muted">Hasta</label>
                <input type="date" name="hasta" value="{{ $hasta }}" class="form-control">
            </div>
        @endif
        @if ($tipo === 'ventas_cliente')
            <div class="col-md-4">
                <label class="form-label small text-muted">Cliente (opcional)</label>
                <select name="cliente" class="form-select">
                    <option value="">Todos los clientes</option>
                    @foreach ($clientes as $c)
                        <option value="{{ $c->Documento }}" @selected(request('cliente') == $c->Documento)>{{ $c->Apellidos }}, {{ $c->Nombres }} ({{ $c->Documento }})</option>
                    @endforeach
                </select>
            </div>
        @endif
        @if ($tipo === 'stock_bajo')
            <div class="col-md-3">
                <label class="form-label small text-muted">Stock menor o igual a</label>
                <input type="number" name="minimo" min="0" value="{{ $minimo }}" class="form-control">
            </div>
        @endif
        @if ($tipo === 'por_proveedor')
            <div class="col-md-5">
                <label class="form-label small text-muted">Proveedor</label>
                <select name="proveedor" class="form-select">
                    <option value="">Todos</option>
                    @foreach ($proveedores as $p)
                        <option value="{{ $p->No_documento }}" @selected(request('proveedor') == $p->No_documento)>{{ $p->Nombre_comercial }}</option>
                    @endforeach
                </select>
            </div>
        @endif
        <div class="col-md-2">
            <button class="btn btn-primary w-100"><i class="bi bi-search"></i> Consultar</button>
        </div>
        <div class="col-md-1">
            <button type="button" onclick="window.print()" class="btn btn-outline-secondary w-100" title="Imprimir"><i class="bi bi-printer"></i></button>
        </div>
    </form>
</div></div>

@if ($grafica)
    <div class="card mb-4">
        <div class="card-header d-flex justify-content-between align-items-center">
            <span>Gráfica · {{ $tipos[$tipo] }}</span>
            <button class="btn btn-sm btn-outline-secondary" data-descargar-grafico="g-consulta" data-nombre="{{ $tipo }}" title="Descargar PNG"><i class="bi bi-image"></i></button>
        </div>
        <div class="card-body"><div class="fs-grafico" style="height: 280px"><canvas id="g-consulta"></canvas></div></div>
    </div>
@endif

<div class="card">
    <div class="card-header bg-white"><strong>{{ $tipos[$tipo] }}</strong>
        @if ($usaFechas)<span class="text-muted">· del {{ $desde }} al {{ $hasta }}</span>@endif
    </div>
    <div class="table-responsive">

    {{-- Ventas por rango de fechas --}}
    @if ($tipo === 'ventas_fecha')
        <table class="table table-hover fs-tabla-animada mb-0">
            <thead><tr><th>Fecha</th><th class="text-center">Facturas</th><th class="text-end">Subtotal</th><th class="text-end">IGV</th><th class="text-end">Total</th></tr></thead>
            <tbody>
            @forelse ($resultado['dias'] as $d)
                <tr>
                    <td><a href="{{ route('facturas.index', ['desde' => $d->fecha, 'hasta' => $d->fecha]) }}">{{ $d->fecha }}</a></td>
                    <td class="text-center">{{ $d->facturas }}</td>
                    <td class="text-end">@soles($d->subtotal)</td>
                    <td class="text-end">@soles($d->igv)</td>
                    <td class="text-end">@soles($d->total)</td>
                </tr>
            @empty
                <tr><td colspan="5" class="text-center text-muted py-4">No hay ventas en el periodo.</td></tr>
            @endforelse
            </tbody>
            <tfoot class="table-light fw-bold">
            <tr>
                <td>Total</td>
                <td class="text-center">{{ $resultado['dias']->sum('facturas') }}</td>
                <td class="text-end">@soles($resultado['dias']->sum('subtotal'))</td>
                <td class="text-end">@soles($resultado['dias']->sum('igv'))</td>
                <td class="text-end">@soles($resultado['dias']->sum('total'))</td>
            </tr>
            </tfoot>
        </table>
    @endif

    {{-- Compras por cliente --}}
    @if ($tipo === 'ventas_cliente')
        <table class="table table-hover fs-tabla-animada mb-0">
            <thead><tr><th>#</th><th>Documento</th><th>Cliente</th><th class="text-center">Facturas</th><th class="text-end">Total comprado</th></tr></thead>
            <tbody>
            @forelse ($resultado['ranking'] as $i => $r)
                <tr>
                    <td>{{ $i + 1 }}</td>
                    <td>{{ $r->Documento }}</td>
                    <td><a href="{{ route('consultas.index', ['tipo' => 'ventas_cliente', 'cliente' => $r->Documento, 'desde' => $desde, 'hasta' => $hasta]) }}">{{ $r->Apellidos }}, {{ $r->Nombres }}</a></td>
                    <td class="text-center">{{ $r->facturas }}</td>
                    <td class="text-end">@soles($r->total)</td>
                </tr>
            @empty
                <tr><td colspan="5" class="text-center text-muted py-4">Sin compras en el periodo.</td></tr>
            @endforelse
            </tbody>
        </table>
        @if ($resultado['documento'] && $resultado['facturas']->isNotEmpty())
            <h6 class="px-3 pt-3">Detalle de facturas</h6>
            <table class="table table-sm mb-0">
                <thead><tr><th>N.°</th><th>Fecha</th><th>Forma de pago</th><th class="text-end">Total</th></tr></thead>
                <tbody>
                @foreach ($resultado['facturas'] as $f)
                    <tr>
                        <td><a href="{{ route('facturas.show', $f->Nnm_factura) }}">{{ $f->Nnm_factura }}</a></td>
                        <td>{{ $f->Fecha_facturacion }}</td>
                        <td>{{ $f->Descripcion_formapago }}</td>
                        <td class="text-end">@soles($f->total_factura)</td>
                    </tr>
                @endforeach
                </tbody>
            </table>
        @endif
    @endif

    {{-- Artículos más vendidos --}}
    @if ($tipo === 'mas_vendidos')
        <table class="table table-hover fs-tabla-animada mb-0">
            <thead><tr><th>#</th><th>Cód.</th><th>Artículo</th><th class="text-center">Vendidas</th><th class="text-center">Devueltas</th><th class="text-center">Netas</th><th class="text-end">Importe</th><th class="text-center">Stock actual</th></tr></thead>
            <tbody>
            @forelse ($resultado as $i => $r)
                <tr>
                    <td>{{ $i + 1 }}</td>
                    <td>{{ $r->id_articulo }}</td>
                    <td>{{ $r->descripcion }}</td>
                    <td class="text-center">{{ $r->vendidas }}</td>
                    <td class="text-center">{{ $r->devueltas }}</td>
                    <td class="text-center fw-bold">{{ $r->vendidas - $r->devueltas }}</td>
                    <td class="text-end">@soles($r->importe)</td>
                    <td class="text-center">{{ $r->stock }}</td>
                </tr>
            @empty
                <tr><td colspan="8" class="text-center text-muted py-4">Sin ventas en el periodo.</td></tr>
            @endforelse
            </tbody>
        </table>
    @endif

    {{-- Stock bajo --}}
    @if ($tipo === 'stock_bajo')
        <table class="table table-hover fs-tabla-animada mb-0">
            <thead><tr><th>Cód.</th><th>Artículo</th><th>Tipo</th><th>Proveedor</th><th>Teléfono proveedor</th><th class="text-center">Stock</th><th></th></tr></thead>
            <tbody>
            @forelse ($resultado as $a)
                <tr>
                    <td>{{ $a->id_articulo }}</td>
                    <td>{{ $a->descripcion }}</td>
                    <td>{{ $a->tipo?->descripcion_articulo }}</td>
                    <td>{{ $a->proveedor?->Nombre_comercial }}</td>
                    <td>{{ $a->proveedor?->Telefono }}</td>
                    <td class="text-center"><span class="badge {{ $a->stock == 0 ? 'bg-danger' : 'bg-warning text-dark' }}">{{ $a->stock }}</span></td>
                    <td class="text-end"><a href="{{ route('articulos.stock', ['articulo' => $a->id_articulo]) }}" class="btn btn-sm btn-outline-success">Reponer</a></td>
                </tr>
            @empty
                <tr><td colspan="7" class="text-center text-muted py-4">No hay artículos con stock bajo.</td></tr>
            @endforelse
            </tbody>
        </table>
    @endif

    {{-- Artículos por proveedor --}}
    @if ($tipo === 'por_proveedor')
        <table class="table mb-0">
            <thead><tr><th>Cód.</th><th>Artículo</th><th class="text-center">Stock</th><th class="text-end">P. costo</th><th class="text-end">Valor (costo)</th></tr></thead>
            @forelse ($resultado as $p)
                <tbody>
                <tr class="table-light">
                    <th colspan="5">{{ $p->Nombre_comercial }} <small class="text-muted fw-normal">· {{ $p->No_documento }} · {{ $p->Telefono }}</small></th>
                </tr>
                @forelse ($p->articulos as $a)
                    <tr>
                        <td>{{ $a->id_articulo }}</td>
                        <td>{{ $a->descripcion }}</td>
                        <td class="text-center">{{ $a->stock }}</td>
                        <td class="text-end">@soles($a->precio_costo)</td>
                        <td class="text-end">@soles($a->stock * $a->precio_costo)</td>
                    </tr>
                @empty
                    <tr><td colspan="5" class="text-muted">Sin artículos.</td></tr>
                @endforelse
                <tr>
                    <td colspan="4" class="text-end text-muted">Subtotal proveedor</td>
                    <td class="text-end fw-bold">@soles($p->articulos->sum(fn ($a) => $a->stock * $a->precio_costo))</td>
                </tr>
                </tbody>
            @empty
                <tbody><tr><td colspan="5" class="text-center text-muted py-4">No hay proveedores.</td></tr></tbody>
            @endforelse
        </table>
    @endif

    {{-- Ventas por forma de pago --}}
    @if ($tipo === 'ventas_forma_pago')
        <table class="table table-hover fs-tabla-animada mb-0">
            <thead><tr><th>Forma de pago</th><th class="text-center">Facturas</th><th class="text-end">Total</th><th style="width:35%">Participación</th></tr></thead>
            <tbody>
            @php $granTotal = max(1, $resultado->sum('total')); @endphp
            @forelse ($resultado as $r)
                @php $pct = round($r->total * 100 / $granTotal, 1); @endphp
                <tr>
                    <td>{{ $r->forma }}</td>
                    <td class="text-center">{{ $r->facturas }}</td>
                    <td class="text-end">@soles($r->total)</td>
                    <td>
                        <div class="progress" style="height: 18px">
                            <div class="progress-bar" style="width: {{ $pct }}%">{{ $pct }}%</div>
                        </div>
                    </td>
                </tr>
            @empty
                <tr><td colspan="4" class="text-center text-muted py-4">Sin ventas en el periodo.</td></tr>
            @endforelse
            </tbody>
        </table>
    @endif

    </div>
</div>
@endsection

@push('scripts')
@if ($grafica)
<script>
(function () {
    const tipo = @json($tipo);
    const G = @json($grafica);
    const C = FS.colores;
    const valores = tipo === 'ventas_fecha' ? G.total : G.valores;
    if (FS.vacio('g-consulta', valores)) return;

    if (tipo === 'ventas_fecha') {
        FS.crear('g-consulta', {
            type: 'line',
            data: { labels: G.etiquetas, datasets: [{ label: 'Total', data: G.total, fill: true, borderWidth: 3, borderColor: C.magenta,
                    backgroundColor: FS.degradado(FS.alfa(C.magenta, .45), FS.alfa(C.magenta, .02)), pointRadius: 3 }] },
            options: { layout: { padding: { top: 30 } },
                       plugins: { legend: { display: false }, fsBurbujas: { activo: G.etiquetas.length <= 31, formato: FS.moneda },
                                  tooltip: { callbacks: { label: c => ' ' + FS.moneda(c.raw) } } },
                       scales: { x: { grid: { display: false } }, y: { ...FS.ejesMoneda, beginAtZero: true } } },
        });
    } else if (tipo === 'ventas_forma_pago') {
        FS.crear('g-consulta', {
            type: 'doughnut',
            data: { labels: G.etiquetas, datasets: [{ data: G.valores, backgroundColor: FS.paleta, hoverOffset: 10 }] },
            options: { cutout: '65%', plugins: { legend: { position: 'right' }, tooltip: { callbacks: { label: c => ' ' + c.label + ': ' + FS.moneda(c.raw) } } } },
        });
    } else {
        const esMoneda = tipo === 'ventas_cliente';
        FS.crear('g-consulta', {
            type: 'bar',
            data: { labels: G.etiquetas, datasets: [{ data: G.valores, maxBarThickness: 22,
                    backgroundColor: G.valores.map((_, i) => FS.paleta[i % FS.paleta.length]) }] },
            options: { indexAxis: 'y', plugins: { legend: { display: false },
                       tooltip: { callbacks: { label: c => ' ' + (esMoneda ? FS.moneda(c.raw) : FS.numero(c.raw) + ' und.') } } },
                       scales: { x: esMoneda ? { ...FS.ejesMoneda, beginAtZero: true } : { beginAtZero: true, ticks: { precision: 0 } },
                                 y: { grid: { display: false } } } },
        });
    }
})();
</script>
@endif
@endpush
