{{-- Tarjeta para un gráfico. Parámetros: id, titulo, subtitulo?, alto?, reporte? (clave exportable), parametros? --}}
<div class="card h-100">
    <div class="card-header d-flex flex-wrap justify-content-between align-items-center gap-2">
        <div>
            {{ $titulo }}
            @isset($subtitulo)<div class="small text-muted text-none fw-normal" style="text-transform: none; letter-spacing: 0">{{ $subtitulo }}</div>@endisset
        </div>
        <div class="d-flex gap-1 align-items-center">
            {{ $extra ?? '' }}
            <button type="button" class="btn btn-sm btn-outline-secondary" data-descargar-grafico="{{ $id }}" data-nombre="{{ $id }}" title="Descargar imagen PNG">
                <i class="bi bi-image"></i>
            </button>
            @isset($reporte)
                <a class="btn btn-sm btn-pdf" title="Exportar datos a PDF"
                   href="{{ route('exportar', array_merge($parametros ?? [], ['reporte' => $reporte, 'formato' => 'pdf'])) }}"><i class="bi bi-file-earmark-pdf-fill"></i></a>
                <a class="btn btn-sm btn-excel" title="Exportar datos a Excel"
                   href="{{ route('exportar', array_merge($parametros ?? [], ['reporte' => $reporte, 'formato' => 'excel'])) }}"><i class="bi bi-file-earmark-spreadsheet-fill"></i></a>
            @endisset
        </div>
    </div>
    <div class="card-body">
        <div class="fs-grafico" style="height: {{ $alto ?? 280 }}px"><canvas id="{{ $id }}"></canvas></div>
    </div>
</div>
