@extends('layouts.app')
@section('titulo', 'Panel')

@php
    $i = $indicadores;
    $moneda = config('facturacion.moneda');
    $kpis = [
        [
            'valor' => $i['pctMeta'], 'color' => '#e83fb0', 'icono' => 'trophy-fill', 'titulo' => 'Meta del mes',
            'texto' => 'Ventas acumuladas este mes frente a la meta de '.$moneda.' '.number_format($i['meta']).'.',
            'izq' => $moneda.' '.number_format($i['ventasMes']), 'der' => 'Este mes',
        ],
        [
            'valor' => $i['pctStock'], 'color' => '#2a235a', 'icono' => 'box-seam-fill', 'titulo' => 'Stock saludable',
            'texto' => 'Artículos con más de '.config('facturacion.stock_minimo').' unidades en el almacén.',
            'izq' => $i['articulosOk'].' de '.$i['totalArticulos'], 'der' => 'Inventario',
        ],
        [
            'valor' => $i['pctClientes'], 'color' => '#a12bf0', 'icono' => 'people-fill', 'titulo' => 'Clientes activos',
            'texto' => 'Clientes que compraron al menos una vez en el mes.',
            'izq' => $i['clientesActivos'].' de '.$i['totalClientes'], 'der' => 'Este mes',
        ],
    ];
    $hoyIso = \App\Services\Estadisticas::hoy()->format('Y-m-d');
    $hoyCajas = [
        [$ventasHoy, $moneda.' ', 'Ventas', 'importe vendido hoy', '#e83fb0'],
        [$facturasHoy, '', 'Facturas', 'emitidas hoy', '#2a235a'],
        [$alertas, '', 'Alertas', 'artículos con stock bajo', '#a12bf0'],
    ];
@endphp

@section('contenido')
<div class="fs-titulo">
    <div>
        <h1 class="mb-1"><span class="fs-burbuja"><i class="bi bi-grid-1x2-fill"></i></span> Panel principal</h1>
        <small class="text-muted">Resumen de ventas e inventario · {{ $mesActual }}</small>
    </div>
    <a href="{{ route('facturas.create') }}" class="btn btn-primary btn-lg px-4"><i class="bi bi-cart-plus"></i> Nueva venta</a>
</div>

{{-- ===================== Fila 1: indicadores con anillo ===================== --}}
<div class="row g-4 mb-4">
    @foreach ($kpis as $k)
        <div class="col-md-6 col-xl-4">
            <div class="card fs-kpi h-100">
                <div class="card-body">
                    <div class="fs-ring-caja">
                        <svg class="fs-ring" viewBox="0 0 120 120" data-valor="{{ $k['valor'] }}">
                            <circle class="fs-ring-fondo" cx="60" cy="60" r="50"></circle>
                            <circle class="fs-ring-valor" cx="60" cy="60" r="50" stroke="{{ $k['color'] }}"></circle>
                        </svg>
                        <div class="fs-ring-texto"><span data-contador="{{ $k['valor'] }}" data-sufijo="%">0%</span></div>
                    </div>
                    <div class="flex-fill">
                        <h6><i class="bi bi-{{ $k['icono'] }}"></i> {{ $k['titulo'] }}</h6>
                        <p>{{ $k['texto'] }}</p>
                        <div class="fs-slider">
                            <div class="fs-slider-pista">
                                <div class="fs-slider-barra" data-ancho="{{ $k['valor'] }}" style="background: {{ $k['color'] }}; color: {{ $k['color'] }}"></div>
                            </div>
                        </div>
                        <div class="d-flex justify-content-between mt-2 small">
                            <strong>{{ $k['izq'] }}</strong><small class="text-muted text-uppercase fw-semibold">{{ $k['der'] }}</small>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    @endforeach
</div>

{{-- ===================== Fila 2: hoy + ventas por categoría ===================== --}}
<div class="row g-4 mb-4">
    <div class="col-xl-4">
        <div class="card h-100">
            <div class="card-header">Hoy</div>
            <div class="card-body">
                <div class="row g-3">
                    @foreach ($hoyCajas as [$valor, $prefijo, $etiqueta, $detalle, $color])
                        <div class="col-4">
                            <div class="fs-mini" style="color: {{ $color }}">
                                <strong data-contador="{{ $valor }}" data-prefijo="{{ $prefijo }}">0</strong>
                            </div>
                            <div class="fs-mini-texto"><b>{{ $etiqueta }}</b>{{ $detalle }}</div>
                        </div>
                    @endforeach
                </div>
                <div class="row g-3 mt-2">
                    <div class="col-6">
                        <div class="fs-resumen-chip"><i class="bi bi-people-fill"></i><small>Clientes</small><strong data-contador="{{ $totalClientes }}">0</strong></div>
                    </div>
                    <div class="col-6">
                        <div class="fs-resumen-chip"><i class="bi bi-box-seam-fill"></i><small>Artículos</small><strong data-contador="{{ $totalArticulos }}">0</strong></div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <div class="col-xl-8">
        <div class="card h-100">
            <div class="card-header d-flex justify-content-between align-items-center">
                <span>Ventas del mes por categoría</span>
                <a href="{{ route('estadisticas.index', ['periodo' => 'mes']) }}" class="small text-capitalize fw-normal">Ver gráficas</a>
            </div>
            <div class="card-body">
                <div class="row align-items-center">
                    <div class="col-md-8">
                        <div class="fs-grafico" style="height: 240px"><canvas id="g-categorias"></canvas></div>
                    </div>
                    <div class="col-md-4">
                        <ul class="fs-leyenda" id="leyenda-categorias"></ul>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

{{-- ===================== Fila 3: ganancias de la semana + calendario ===================== --}}
<div class="row g-4 mb-4">
    <div class="col-xl-8">
        <div class="card h-100">
            <div class="card-header d-flex justify-content-between align-items-center">
                <span>Ventas de los últimos 7 días</span>
                <button class="btn btn-sm btn-outline-secondary" data-descargar-grafico="g-semana" data-nombre="ventas_semana" title="Descargar PNG"><i class="bi bi-download"></i></button>
            </div>
            <div class="card-body">
                <div class="fs-grafico" style="height: 260px"><canvas id="g-semana"></canvas></div>
            </div>
        </div>
    </div>
    <div class="col-xl-4">
        <div class="card h-100">
            <div class="card-header">Calendario de ventas</div>
            <div class="card-body">
                <div class="fs-calendario" data-calendario data-hoy="{{ $hoyIso }}" data-ventas='@json((object) $calendario)'>
                    <div class="fs-cal-titulo"><span>{{ $mesActual }}</span><small class="text-muted fw-normal">más intenso = más ventas</small></div>
                </div>
            </div>
        </div>
    </div>
</div>

{{-- ===================== Fila 4: forma de pago, últimas facturas, stock bajo ===================== --}}
<div class="row g-4">
    <div class="col-lg-6 col-xl-4">
        <div class="card h-100">
            <div class="card-header">Formas de pago · mes</div>
            <div class="card-body">
                <div class="fs-grafico" style="height: 250px"><canvas id="g-pagos"></canvas></div>
            </div>
        </div>
    </div>
    <div class="col-lg-6 col-xl-5">
        <div class="card h-100">
            <div class="card-header d-flex justify-content-between">
                <span>Últimas facturas</span>
                <a href="{{ route('facturas.index') }}" class="small text-capitalize fw-normal">Ver todas</a>
            </div>
            <div class="card-body py-2">
                @forelse ($ultimasFacturas as $f)
                    <a href="{{ route('facturas.show', $f) }}" class="fs-lista-item text-reset">
                        <span class="fs-lista-icono"><i class="bi bi-receipt"></i></span>
                        <span class="flex-fill">
                            <b class="d-block">{{ $f->Nnm_factura }}</b>
                            <small class="text-muted">{{ $f->cliente?->nombre_completo }} · {{ $f->Fecha_facturacion }}</small>
                        </span>
                        <strong>@soles($f->total_factura)</strong>
                    </a>
                @empty
                    <p class="text-muted text-center py-4 mb-0">Aún no hay ventas registradas.</p>
                @endforelse
            </div>
        </div>
    </div>
    <div class="col-xl-3">
        <div class="card h-100">
            <div class="card-header d-flex justify-content-between">
                <span>Stock bajo</span>
                <a href="{{ route('articulos.stock') }}" class="small text-capitalize fw-normal">Reponer</a>
            </div>
            <div class="card-body py-2">
                @forelse ($stockBajo as $a)
                    <div class="fs-lista-item">
                        <span class="flex-fill text-truncate">{{ $a->descripcion }}</span>
                        <span class="badge {{ $a->stock == 0 ? 'bg-danger' : 'bg-warning' }}">{{ $a->stock }} und.</span>
                    </div>
                @empty
                    <p class="text-muted mb-0 py-3"><i class="bi bi-check-circle text-success"></i> Stock suficiente en todos los artículos.</p>
                @endforelse
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
(function () {
    const G = @json($graficas);
    const C = FS.colores;

    // Ventas por categoría: barras redondeadas con colores alternados + leyenda lateral
    const coloresCat = G.categorias.etiquetas.map((_, i) => FS.paleta[i % FS.paleta.length]);
    if (!FS.vacio('g-categorias', G.categorias.valores, 'Aún no hay ventas este mes')) {
        FS.crear('g-categorias', {
            type: 'bar',
            data: { labels: G.categorias.etiquetas, datasets: [{ label: 'Ventas', data: G.categorias.valores, backgroundColor: coloresCat, maxBarThickness: 46 }] },
            options: {
                plugins: { legend: { display: false }, tooltip: { callbacks: { label: c => ' ' + FS.moneda(c.raw) } } },
                scales: { x: { grid: { display: false } }, y: { ...FS.ejesMoneda, beginAtZero: true } },
            },
        });
    }
    const total = G.categorias.valores.reduce((a, b) => a + b, 0) || 1;
    document.getElementById('leyenda-categorias').innerHTML = G.categorias.etiquetas.map((e, i) =>
        `<li><span class="fs-dot" style="background:${coloresCat[i]}"></span><span><b>${e}</b>${FS.moneda(G.categorias.valores[i])} · ${Math.round(G.categorias.valores[i] * 100 / total)}% del mes</span></li>`
    ).join('') || '<li>Sin ventas registradas este mes.</li>';

    // Ventas de la semana: área suave con globos en los picos
    if (!FS.vacio('g-semana', G.semana.valores, 'Sin ventas en los últimos 7 días')) {
        FS.crear('g-semana', {
            type: 'line',
            data: {
                labels: G.semana.etiquetas,
                datasets: [{
                    label: 'Ventas', data: G.semana.valores, fill: true, borderWidth: 3,
                    borderColor: C.morado,
                    backgroundColor: FS.degradado(FS.alfa(C.morado, .55), FS.alfa(C.rosa, .05)),
                    pointBackgroundColor: C.noche, pointRadius: 5, pointBorderColor: '#fff', pointBorderWidth: 2,
                }],
            },
            options: {
                layout: { padding: { top: 34 } },
                plugins: { legend: { display: false }, fsBurbujas: { activo: true, formato: FS.moneda },
                           tooltip: { callbacks: { label: c => ' ' + FS.moneda(c.raw) } } },
                scales: { x: { grid: { display: false } }, y: { ...FS.ejesMoneda, beginAtZero: true } },
            },
        });
    }

    // Formas de pago: dona
    if (!FS.vacio('g-pagos', G.formasPago.valores, 'Sin ventas este mes')) {
        FS.crear('g-pagos', {
            type: 'doughnut',
            data: { labels: G.formasPago.etiquetas, datasets: [{ data: G.formasPago.valores, backgroundColor: FS.paleta, hoverOffset: 10 }] },
            options: {
                cutout: '68%',
                plugins: { legend: { position: 'bottom' }, tooltip: { callbacks: { label: c => ' ' + c.label + ': ' + FS.moneda(c.raw) } } },
            },
        });
    }
})();
</script>
@endpush
