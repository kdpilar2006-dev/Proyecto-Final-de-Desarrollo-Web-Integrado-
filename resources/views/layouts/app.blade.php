@php
    $empresa = config('facturacion.empresa.nombre');
    $menu = [
        ['seccion' => 'Principal'],
        ['dashboard', 'grid-1x2-fill', 'Panel', 'dashboard'],
        ['facturas.create', 'cart-plus-fill', 'Facturar', 'facturas.create'],
        ['facturas.index', 'receipt', 'Facturas', ['facturas.index', 'facturas.show']],
        ['devoluciones.index', 'arrow-return-left', 'Devoluciones', 'devoluciones.*'],
        ['seccion' => 'Registros'],
        ['clientes.index', 'people-fill', 'Clientes', 'clientes.*'],
        ['articulos.index', 'box-seam-fill', 'Artículos', ['articulos.index', 'articulos.create', 'articulos.edit']],
        ['articulos.stock', 'arrow-down-up', 'Actualizar stock', 'articulos.stock'],
        ['proveedores.index', 'truck', 'Proveedores', 'proveedores.*'],
        ['seccion' => 'Análisis'],
        ['estadisticas.index', 'bar-chart-line-fill', 'Gráficas', 'estadisticas.*'],
        ['consultas.index', 'clipboard-data-fill', 'Consultas', 'consultas.*'],
        ['catalogos.index', 'gear-fill', 'Catálogos', 'catalogos.*'],
    ];
@endphp
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('titulo', 'Inicio') · FactuStock</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <link href="{{ asset('css/factustock.css') }}" rel="stylesheet">
    @stack('estilos')
</head>
<body class="fs">
<div class="fs-app">
    {{-- ========================= Barra lateral ========================= --}}
    <aside class="fs-sidebar">
        <div class="fs-perfil">
            <div class="fs-avatar"><span>{{ mb_strtoupper(mb_substr($empresa, 0, 1)) }}</span></div>
            <div class="fs-nombre">{{ $empresa }}</div>
            <small>RUC {{ config('facturacion.empresa.ruc') }}</small>
            <hr>
        </div>

        <nav class="fs-menu">
            @foreach ($menu as $item)
                @isset($item['seccion'])
                    <div class="fs-seccion">{{ $item['seccion'] }}</div>
                @else
                    @php [$ruta, $icono, $texto, $activa] = $item; @endphp
                    <a href="{{ route($ruta) }}" title="{{ $texto }}" @class(['fs-link', 'activo' => request()->routeIs(...(array) $activa)])>
                        <i class="bi bi-{{ $icono }}"></i><span>{{ $texto }}</span>
                        @if ($ruta === 'articulos.stock' && ($totalAlertasStock ?? 0) > 0)
                            <span class="fs-punto"></span>
                        @endif
                    </a>
                @endisset
            @endforeach
        </nav>

        <div class="fs-cta">
            <div class="fw-semibold mb-1"><i class="bi bi-lightning-charge-fill"></i> Venta rápida</div>
            <div class="opacity-75 mb-2">Genera una factura en segundos.</div>
            <a href="{{ route('facturas.create') }}" class="btn btn-sm w-100">Nueva factura</a>
        </div>
    </aside>

    {{-- ========================= Contenido ========================= --}}
    <div class="fs-contenido">
        <header class="fs-topbar">
            <button type="button" class="fs-icono d-lg-none" data-fs-menu title="Menú"><i class="bi bi-list"></i></button>

            <form action="{{ route('buscar') }}" method="GET" class="fs-buscar" role="search">
                <i class="bi bi-search"></i>
                <input type="search" name="q" value="{{ request()->routeIs('buscar') ? request('q') : '' }}"
                       placeholder="Buscar clientes, artículos, proveedores o facturas..." autocomplete="off">
            </form>

            <div class="fs-acciones">
                <a href="{{ route('facturas.create') }}" class="fs-icono" title="Nueva venta"><i class="bi bi-bag-heart"></i></a>

                <div class="dropdown">
                    <button type="button" data-bs-toggle="dropdown" title="Alertas de stock"
                            @class(['fs-icono', 'fs-campana-alerta' => ($totalAlertasStock ?? 0) > 0])>
                        <i class="bi bi-bell"></i>
                        @if (($totalAlertasStock ?? 0) > 0)
                            <span class="fs-contador">{{ $totalAlertasStock }}</span>
                        @endif
                    </button>
                    <div class="dropdown-menu dropdown-menu-end" style="width: 300px">
                        <div class="px-2 py-1 small text-muted text-uppercase fw-semibold">Stock bajo (≤ {{ config('facturacion.stock_minimo') }})</div>
                        @forelse ($alertasStock ?? [] as $a)
                            <a class="dropdown-item d-flex justify-content-between align-items-center" href="{{ route('articulos.stock', ['articulo' => $a->id_articulo]) }}">
                                <span class="text-truncate me-2">{{ $a->descripcion }}</span>
                                <span class="badge {{ $a->stock == 0 ? 'bg-danger' : 'bg-warning' }}">{{ $a->stock }}</span>
                            </a>
                        @empty
                            <div class="px-2 py-2 small text-muted"><i class="bi bi-check-circle text-success"></i> Todo el inventario está en orden.</div>
                        @endforelse
                        @if (($totalAlertasStock ?? 0) > 0)
                            <hr class="dropdown-divider">
                            <a class="dropdown-item small text-center" href="{{ route('consultas.index', ['tipo' => 'stock_bajo']) }}">Ver todos</a>
                        @endif
                    </div>
                </div>

                <a href="{{ route('estadisticas.index') }}" class="fs-icono" title="Gráficas"><i class="bi bi-graph-up-arrow"></i></a>
                <button type="button" class="fs-icono d-none d-lg-inline-grid" data-fs-colapsar title="Contraer menú"><i class="bi bi-text-indent-right"></i></button>
            </div>
        </header>

        <main class="fs-main">
            @include('partials.alertas')
            @yield('contenido')
        </main>
    </div>
</div>
<div class="fs-overlay" data-fs-menu></div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.6/dist/chart.umd.min.js"></script>
<script src="{{ asset('js/factustock.js') }}"></script>
@stack('scripts')
</body>
</html>
