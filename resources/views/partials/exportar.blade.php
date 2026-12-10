{{-- Botones de exportación. Parámetros: $reporte (clave en App\Reportes\Reportes), $parametros (filtros) --}}
@php $filtros = collect($parametros ?? request()->query())->except(['page', 'reporte', 'formato'])->all(); @endphp
<div class="fs-exportar d-inline-flex">
    <a href="{{ route('exportar', array_merge($filtros, ['reporte' => $reporte, 'formato' => 'pdf'])) }}" class="btn btn-pdf" title="Exportar a PDF">
        <i class="bi bi-file-earmark-pdf-fill"></i> PDF
    </a>
    <a href="{{ route('exportar', array_merge($filtros, ['reporte' => $reporte, 'formato' => 'excel'])) }}" class="btn btn-excel" title="Exportar a Excel">
        <i class="bi bi-file-earmark-spreadsheet-fill"></i> Excel
    </a>
</div>
