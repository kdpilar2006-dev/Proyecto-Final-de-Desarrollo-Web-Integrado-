{{-- Uso: @include('partials.encabezado', ['titulo' => '...', 'icono' => 'people', 'boton' => [ruta, texto], 'exportar' => 'clientes']) --}}
<div class="fs-titulo">
    <h1><span class="fs-burbuja"><i class="bi bi-{{ $icono ?? 'circle' }}"></i></span> {{ $titulo }}</h1>
    <div class="d-flex flex-wrap gap-2 align-items-center">
        @isset($exportar)
            @include('partials.exportar', ['reporte' => $exportar, 'parametros' => $parametros ?? request()->query()])
        @endisset
        @isset($boton)
            <a href="{{ $boton[0] }}" class="btn btn-primary"><i class="bi bi-plus-lg"></i> {{ $boton[1] }}</a>
        @endisset
    </div>
</div>
