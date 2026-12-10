<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <title>Factura {{ $factura->Nnm_factura }}</title>
    @include('pdf._estilos')
    <style>
        body { font-size: 10.5px; }
        .comprobante { border: 2px solid #a12bf0; border-radius: 10px; padding: 8px 14px; text-align: center; }
        .comprobante .tipo { font-size: 14px; font-weight: bold; color: #fff; background: #a12bf0;
                             border-radius: 6px; padding: 3px 0; margin: 4px 0; }
        .comprobante .numero { font-size: 13px; font-weight: bold; color: #2a235a; }
        .caja { background: #fdf3fb; border-radius: 10px; padding: 10px 12px; }
        .caja td { padding: 2px 4px; }
        .etq { color: #8a86a8; width: 95px; }
        table.resumen { width: 260px; margin-left: auto; border-collapse: collapse; margin-top: 8px; }
        table.resumen td { padding: 5px 8px; }
        table.resumen tr.total td { background: #2a235a; color: #fff; font-size: 13px; font-weight: bold; }
        .son { margin-top: 10px; color: #6b6790; }
        .gracias { margin-top: 26px; text-align: center; color: #a12bf0; font-weight: bold; }
    </style>
</head>
<body>
@include('pdf._cabecera')

<main>
    <table width="100%">
        <tr>
            <td style="vertical-align: top">
                <p class="titulo" style="font-size: 18px">Comprobante de venta</p>
                <div class="sub">Emitido por {{ config('facturacion.empresa.nombre') }}</div>
            </td>
            <td width="210" style="vertical-align: top">
                <div class="comprobante">
                    <div>R.U.C. {{ config('facturacion.empresa.ruc') }}</div>
                    <div class="tipo">FACTURA</div>
                    <div class="numero">{{ $factura->Nnm_factura }}</div>
                </div>
            </td>
        </tr>
    </table>

    <div class="caja" style="margin: 14px 0">
        <table width="100%">
            <tr>
                <td class="etq">Cliente</td><td><strong>{{ $factura->cliente->nombre_completo }}</strong></td>
                <td class="etq">Fecha de emisión</td><td>{{ $factura->Fecha_facturacion }}</td>
            </tr>
            <tr>
                <td class="etq">{{ $factura->cliente->tipoDocumento?->Descripcion }}</td><td>{{ $factura->cliente->Documento }}</td>
                <td class="etq">Forma de pago</td><td>{{ $factura->formaPago?->Descripcion_formapago }}</td>
            </tr>
            <tr>
                <td class="etq">Dirección</td><td>{{ $factura->cliente->Direccion }} {{ $factura->cliente->ciudad?->Nombre_ciudad }}</td>
                <td class="etq">Vendedor</td><td>{{ $factura->Nombre_empleado }}</td>
            </tr>
        </table>
    </div>

    <table class="datos">
        <thead>
        <tr><th>Cód.</th><th>Descripción</th><th class="num">Cantidad</th><th class="num">P. unitario</th><th class="num">Importe</th></tr>
        </thead>
        <tbody>
        @foreach ($factura->detalles as $d)
            <tr>
                <td>{{ $d->cod_articulo }}</td>
                <td>{{ $d->articulo?->descripcion }}</td>
                <td class="num">{{ $d->cantidad }}</td>
                <td class="num">@soles($d->precio_unitario)</td>
                <td class="num">@soles($d->total)</td>
            </tr>
        @endforeach
        </tbody>
    </table>

    <table class="resumen">
        <tr><td>Op. gravada</td><td class="num">@soles($factura->subtotal)</td></tr>
        <tr><td>IGV ({{ config('facturacion.igv') * 100 }}%)</td><td class="num">@soles($factura->IVA)</td></tr>
        <tr class="total"><td>TOTAL</td><td class="num">@soles($factura->total_factura)</td></tr>
    </table>

    @if ($factura->devoluciones->isNotEmpty())
        <p class="son"><strong>Devoluciones registradas:</strong>
            @foreach ($factura->devoluciones as $dev)
                {{ $dev->cantidad }} × {{ $dev->articulo?->descripcion }} ({{ $dev->Motivo }}, {{ $dev->Fecha_devolucion }})@if (! $loop->last); @endif
            @endforeach
        </p>
    @endif

    <p class="gracias">¡Gracias por su compra!</p>
</main>
</body>
</html>
