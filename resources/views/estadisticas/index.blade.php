@extends('layouts.app')
@section('titulo', 'Gráficas')

@php
    $rango = ['desde' => $desde, 'hasta' => $hasta];
    $chips = [
        ['Ventas', $resumen['ventas'], config('facturacion.moneda').' ', 'cash-coin'],
        ['Facturas', $resumen['facturas'], '', 'receipt'],
        ['Ticket promedio', $resumen['ticket'], config('facturacion.moneda').' ', 'basket2-fill'],
        ['IGV generado', $resumen['igv'], config('facturacion.moneda').' ', 'bank'],
        ['Unidades devueltas', $resumen['unidadesDevueltas'], '', 'arrow-return-left'],
    ];
@endphp

@section('contenido')
<div class="fs-titulo">
    <div>
        <h1 class="mb-1"><span class="fs-burbuja"><i class="bi bi-bar-chart-line-fill"></i></span> Gráficas</h1>
        <small class="text-muted">Del {{ $desde }} al {{ $hasta }}</small>
    </div>
</div>

{{-- Selector de periodo --}}
<div class="card mb-4">
    <div class="card-body d-flex flex-wrap gap-3 align-items-center justify-content-between">
        <ul class="nav nav-pills gap-1">
            @foreach ($periodos as $clave => $nombre)
                <li class="nav-item">
                    <a href="{{ route('estadisticas.index', ['periodo' => $clave]) }}" @class(['nav-link', 'active' => $periodo === $clave])>{{ $nombre }}</a>
                </li>
            @endforeach
        </ul>
        <form method="GET" class="d-flex flex-wrap gap-2 align-items-center">
            <input type="date" name="desde" value="{{ $desde }}" class="form-control form-control-sm" style="width: 150px">
            <span class="text-muted">a</span>
            <input type="date" name="hasta" value="{{ $hasta }}" class="form-control form-control-sm" style="width: 150px">
            <button class="btn btn-sm btn-primary"><i class="bi bi-funnel"></i> Aplicar</button>
        </form>
    </div>
</div>

{{-- Resumen numérico --}}
<div class="row g-3 mb-4">
    @foreach ($chips as [$etiqueta, $valor, $prefijo, $icono])
        <div class="col-6 col-md-4 col-xl">
            <div class="fs-resumen-chip fs-anim">
                <i class="bi bi-{{ $icono }}"></i>
                <small>{{ $etiqueta }}</small>
                <strong data-contador="{{ $valor }}" data-prefijo="{{ $prefijo }}">0</strong>
            </div>
        </div>
    @endforeach
</div>

<div class="row g-4">
    {{-- 1. Ventas en el tiempo --}}
    <div class="col-12">
        @component('partials.tarjeta-grafico', [
            'id' => 'g-ventas', 'alto' => 340, 'reporte' => 'ventas_fecha', 'parametros' => $rango,
            'titulo' => 'Ventas / facturación en el tiempo',
            'subtitulo' => 'Subtotal + IGV por '.$graficas['ventas']['agrupacion'].' y número de facturas',
        ])
            @slot('extra')
                <div class="btn-group btn-group-sm me-1" role="group">
                    <button type="button" class="btn btn-outline-primary active" data-tipo-ventas="barras" title="Barras"><i class="bi bi-bar-chart-fill"></i></button>
                    <button type="button" class="btn btn-outline-primary" data-tipo-ventas="linea" title="Línea"><i class="bi bi-graph-up"></i></button>
                </div>
            @endslot
        @endcomponent
    </div>

    {{-- 2. Formas de pago, categorías, motivos --}}
    <div class="col-lg-4">
        @include('partials.tarjeta-grafico', ['id' => 'g-pagos', 'titulo' => 'Ventas por forma de pago', 'reporte' => 'ventas_forma_pago', 'parametros' => $rango])
    </div>
    <div class="col-lg-4">
        @include('partials.tarjeta-grafico', ['id' => 'g-categorias', 'titulo' => 'Ventas por categoría'])
    </div>
    <div class="col-lg-4">
        @include('partials.tarjeta-grafico', ['id' => 'g-motivos', 'titulo' => 'Motivos de devolución', 'subtitulo' => 'Unidades devueltas por motivo'])
    </div>

    {{-- 3. Stock --}}
    <div class="col-lg-6">
        @include('partials.tarjeta-grafico', ['id' => 'g-stock-cat', 'titulo' => 'Stock por categoría', 'subtitulo' => 'Unidades en almacén y artículos con stock bajo', 'reporte' => 'stock_categoria'])
    </div>
    <div class="col-lg-6">
        @include('partials.tarjeta-grafico', [
            'id' => 'g-stock-art', 'alto' => 380, 'titulo' => 'Stock por artículo',
            'subtitulo' => 'Los '.count($graficas['stockArticulo']['valores']).' artículos con menos unidades · rojo: agotado, ámbar: ≤ '.$graficas['stockArticulo']['minimo'],
            'reporte' => 'stock_bajo', 'parametros' => ['minimo' => $graficas['stockArticulo']['minimo']],
        ])
    </div>

    {{-- 4. Más vendidos / más devueltos --}}
    <div class="col-lg-6">
        @include('partials.tarjeta-grafico', ['id' => 'g-vendidos', 'alto' => 340, 'titulo' => 'Artículos más vendidos', 'subtitulo' => 'Unidades netas (vendidas − devueltas)', 'reporte' => 'mas_vendidos', 'parametros' => $rango])
    </div>
    <div class="col-lg-6">
        @include('partials.tarjeta-grafico', ['id' => 'g-devueltos', 'alto' => 340, 'titulo' => 'Artículos más devueltos', 'subtitulo' => 'Unidades devueltas en el periodo', 'reporte' => 'mas_devueltos', 'parametros' => $rango])
    </div>
</div>
@endsection

@push('scripts')
<script>
(function () {
    const G = @json($graficas);
    const C = FS.colores;
    const tooltipMoneda = { callbacks: { label: c => ' ' + (c.dataset.label ? c.dataset.label + ': ' : '') + FS.moneda(c.raw) } };
    const sinEjeX = { grid: { display: false }, border: { display: false } };

    /* 1. Ventas en el tiempo ------------------------------------------- */
    function graficoVentas(tipo) {
        const barras = tipo === 'barras';
        const datasets = barras ? [
            { label: 'Subtotal', data: G.ventas.subtotal, backgroundColor: FS.degradado(C.morado, C.violeta), stack: 'v', maxBarThickness: 38, order: 2 },
            { label: 'IGV', data: G.ventas.igv, backgroundColor: C.rosa, stack: 'v', maxBarThickness: 38, order: 2 },
        ] : [
            { type: 'line', label: 'Total', data: G.ventas.total, fill: true, borderWidth: 3, borderColor: C.magenta,
              backgroundColor: FS.degradado(FS.alfa(C.magenta, .45), FS.alfa(C.magenta, .02)), order: 2 },
            { type: 'line', label: 'IGV', data: G.ventas.igv, fill: false, borderWidth: 2, borderDash: [6, 5], borderColor: C.violeta, order: 2 },
        ];
        datasets.push({
            type: 'line', label: 'N.° facturas', data: G.ventas.facturas, yAxisID: 'y1', order: 1,
            borderColor: C.noche, backgroundColor: C.noche, borderWidth: 2, pointRadius: 3, tension: .35,
        });

        FS.crear('g-ventas', {
            type: 'bar',
            data: { labels: G.ventas.etiquetas, datasets },
            options: {
                interaction: { mode: 'index', intersect: false },
                plugins: {
                    tooltip: { callbacks: { label: c => ' ' + c.dataset.label + ': ' + (c.dataset.yAxisID === 'y1' ? c.raw : FS.moneda(c.raw)) } },
                },
                scales: {
                    x: { ...sinEjeX, stacked: barras },
                    y: { ...FS.ejesMoneda, stacked: barras, beginAtZero: true },
                    y1: { position: 'right', beginAtZero: true, grid: { display: false }, border: { display: false },
                          ticks: { precision: 0 }, title: { display: true, text: 'Facturas' } },
                },
            },
        });
    }
    if (!FS.vacio('g-ventas', G.ventas.total, 'No hay ventas en el periodo seleccionado')) {
        graficoVentas('barras');
        document.querySelectorAll('[data-tipo-ventas]').forEach(b => b.addEventListener('click', () => {
            document.querySelectorAll('[data-tipo-ventas]').forEach(x => x.classList.toggle('active', x === b));
            graficoVentas(b.dataset.tipoVentas);
        }));
    }

    /* 2. Donas y barras de categoría ----------------------------------- */
    function dona(id, datos, formato) {
        if (FS.vacio(id, datos.valores)) return;
        FS.crear(id, {
            type: 'doughnut',
            data: { labels: datos.etiquetas, datasets: [{ data: datos.valores, backgroundColor: FS.paleta, hoverOffset: 12 }] },
            options: {
                cutout: '64%',
                plugins: {
                    legend: { position: 'bottom' },
                    tooltip: { callbacks: { label: c => {
                        const total = c.dataset.data.reduce((a, b) => a + b, 0) || 1;
                        return ` ${c.label}: ${formato(c.raw)} (${Math.round(c.raw * 100 / total)}%)`;
                    } } },
                },
            },
        });
    }
    dona('g-pagos', G.formasPago, FS.moneda);
    dona('g-motivos', G.motivos, v => FS.numero(v) + ' und.');

    if (!FS.vacio('g-categorias', G.categoriasVenta.valores)) {
        FS.crear('g-categorias', {
            type: 'polarArea',
            data: { labels: G.categoriasVenta.etiquetas, datasets: [{ data: G.categoriasVenta.valores,
                    backgroundColor: FS.paleta.map(c => FS.alfa(c, .75)) }] },
            options: {
                plugins: { legend: { position: 'bottom' }, tooltip: { callbacks: { label: c => ' ' + c.label + ': ' + FS.moneda(c.raw) } } },
                scales: { r: { ticks: { display: false }, grid: { color: 'rgba(42,35,90,.08)' } } },
            },
        });
    }

    /* 3. Stock ---------------------------------------------------------- */
    if (!FS.vacio('g-stock-cat', G.stockCategoria.unidades, 'No hay artículos registrados')) {
        FS.crear('g-stock-cat', {
            type: 'bar',
            data: {
                labels: G.stockCategoria.etiquetas,
                datasets: [
                    { label: 'Unidades en stock', data: G.stockCategoria.unidades, backgroundColor: FS.degradado(C.magenta, C.morado), maxBarThickness: 44 },
                    { label: 'Artículos con stock bajo', data: G.stockCategoria.bajos, backgroundColor: C.noche, yAxisID: 'y1', maxBarThickness: 18 },
                ],
            },
            options: {
                scales: {
                    x: sinEjeX,
                    y: { beginAtZero: true, border: { display: false }, title: { display: true, text: 'Unidades' } },
                    y1: { position: 'right', beginAtZero: true, grid: { display: false }, border: { display: false }, ticks: { precision: 0 },
                          title: { display: true, text: 'Artículos con stock bajo' } },
                },
            },
        });
    }

    const minimo = G.stockArticulo.minimo;
    if (!FS.vacio('g-stock-art', G.stockArticulo.valores.map(v => v + 1), 'No hay artículos registrados')) {
        FS.crear('g-stock-art', {
            type: 'bar',
            data: {
                labels: G.stockArticulo.etiquetas,
                datasets: [{
                    label: 'Stock', data: G.stockArticulo.valores, maxBarThickness: 16,
                    backgroundColor: G.stockArticulo.valores.map(v => v === 0 ? C.rojo : (v <= minimo ? C.ambar : C.morado)),
                }],
            },
            options: {
                indexAxis: 'y',
                plugins: { legend: { display: false }, tooltip: { callbacks: { label: c => ' ' + c.raw + ' unidades' } } },
                scales: { x: { beginAtZero: true, border: { display: false } }, y: { grid: { display: false }, border: { display: false } } },
            },
        });
    }

    /* 4. Rankings horizontales ------------------------------------------ */
    function ranking(id, datos, color1, color2, sufijo) {
        if (FS.vacio(id, datos.valores)) return;
        FS.crear(id, {
            type: 'bar',
            data: { labels: datos.etiquetas, datasets: [{ label: 'Unidades', data: datos.valores, maxBarThickness: 22,
                    backgroundColor: c => {
                        const { ctx, chartArea } = c.chart;
                        if (!chartArea) return color1;
                        const g = ctx.createLinearGradient(chartArea.left, 0, chartArea.right, 0);
                        g.addColorStop(0, color2); g.addColorStop(1, color1);
                        return g;
                    } }] },
            options: {
                indexAxis: 'y',
                plugins: { legend: { display: false }, tooltip: { callbacks: { label: c => ' ' + FS.numero(c.raw) + sufijo } } },
                scales: { x: { beginAtZero: true, border: { display: false }, ticks: { precision: 0 } }, y: { grid: { display: false }, border: { display: false } } },
            },
        });
    }
    ranking('g-vendidos', G.vendidos, C.magenta, C.morado, ' und. vendidas');
    ranking('g-devueltos', G.devueltos, C.noche, C.lila, ' und. devueltas');
})();
</script>
@endpush
