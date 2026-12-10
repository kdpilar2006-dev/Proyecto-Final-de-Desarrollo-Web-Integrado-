<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <title>{{ $reporte->titulo }}</title>
    @include('pdf._estilos')
</head>
<body>
@include('pdf._cabecera')

<main>
    <p class="titulo">{{ $reporte->titulo }}</p>
    <div class="filtros">
        @foreach ($reporte->filtros as $etiqueta => $valor)
            <span class="chip">{{ $etiqueta }}: {{ $valor }}</span>
        @endforeach
        <span class="chip">{{ count($reporte->filas) }} registro(s)</span>
    </div>

    <table class="datos">
        <thead>
        <tr>
            @foreach ($reporte->columnas as $i => $columna)
                <th @class(['num' => $reporte->esNumerica($i)])>{{ $columna }}</th>
            @endforeach
        </tr>
        </thead>
        <tbody>
        @forelse ($reporte->filas as $fila)
            <tr>
                @foreach ($fila as $i => $valor)
                    <td @class(['num' => $reporte->esNumerica($i)])>{{ $reporte->mostrar($i, $valor) }}</td>
                @endforeach
            </tr>
        @empty
            <tr><td colspan="{{ count($reporte->columnas) }}" class="vacio">No hay datos para los filtros seleccionados.</td></tr>
        @endforelse
        @if ($reporte->totales !== null && count($reporte->filas))
            <tr class="totales">
                @foreach ($reporte->totales as $i => $valor)
                    <td @class(['num' => $reporte->esNumerica($i)])>{{ $reporte->mostrar($i, $valor) }}</td>
                @endforeach
            </tr>
        @endif
        </tbody>
    </table>
</main>
</body>
</html>
