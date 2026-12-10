<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <title>Factura {{ $factura->Nnm_factura }}</title>
    <style>
        body { font-family: Arial, Helvetica, sans-serif; font-size: 13px; color: #222; margin: 0; }
        .hoja { max-width: 780px; margin: 20px auto; padding: 24px; border: 1px solid #ccc; }
        .cabecera { display: flex; justify-content: space-between; align-items: flex-start; }
        .empresa h1 { margin: 0 0 4px; font-size: 20px; }
        .caja { border: 2px solid #0d6efd; padding: 10px 18px; text-align: center; border-radius: 6px; }
        .caja div { font-weight: bold; }
        .datos { margin: 18px 0; display: grid; grid-template-columns: 1fr 1fr; gap: 4px 20px; }
        table { width: 100%; border-collapse: collapse; }
        th, td { padding: 6px 8px; border-bottom: 1px solid #ddd; }
        thead th { background: #f0f3f8; text-align: left; }
        .der { text-align: right; } .cen { text-align: center; }
        .totales td { border: 0; }
        .total { font-size: 16px; font-weight: bold; }
        .pie { margin-top: 30px; text-align: center; color: #777; font-size: 11px; }
        @media print { .no-print { display: none; } .hoja { border: 0; margin: 0; } }
    </style>
</head>
<body>
<div class="no-print" style="text-align:center;margin-top:12px">
    <button onclick="window.print()">Imprimir</button>
    <button onclick="window.close()">Cerrar</button>
</div>
<div class="hoja">
    <div class="cabecera">
        <div class="empresa">
            <h1>{{ config('facturacion.empresa.nombre') }}</h1>
            <div>{{ config('facturacion.empresa.direccion') }}</div>
        </div>
        <div class="caja">
            <div>R.U.C. {{ config('facturacion.empresa.ruc') }}</div>
            <div>FACTURA</div>
            <div>{{ $factura->Nnm_factura }}</div>
        </div>
    </div>

    <div class="datos">
        <div><strong>Cliente:</strong> {{ $factura->cliente->nombre_completo }}</div>
        <div><strong>Fecha:</strong> {{ $factura->Fecha_facturacion }}</div>
        <div><strong>{{ $factura->cliente->tipoDocumento?->Descripcion }}:</strong> {{ $factura->cliente->Documento }}</div>
        <div><strong>Forma de pago:</strong> {{ $factura->formaPago?->Descripcion_formapago }}</div>
        <div><strong>Dirección:</strong> {{ $factura->cliente->Direccion }} - {{ $factura->cliente->ciudad?->Nombre_ciudad }}</div>
        <div><strong>Vendedor:</strong> {{ $factura->Nombre_empleado }}</div>
    </div>

    <table>
        <thead><tr><th>Cód.</th><th>Descripción</th><th class="cen">Cant.</th><th class="der">P. unit.</th><th class="der">Importe</th></tr></thead>
        <tbody>
        @foreach ($factura->detalles as $d)
            <tr>
                <td>{{ $d->cod_articulo }}</td>
                <td>{{ $d->articulo?->descripcion }}</td>
                <td class="cen">{{ $d->cantidad }}</td>
                <td class="der">@soles($d->precio_unitario)</td>
                <td class="der">@soles($d->total)</td>
            </tr>
        @endforeach
        </tbody>
        <tbody class="totales">
            <tr><td colspan="4" class="der">Op. gravada</td><td class="der">@soles($factura->subtotal)</td></tr>
            <tr><td colspan="4" class="der">IGV {{ config('facturacion.igv') * 100 }}%</td><td class="der">@soles($factura->IVA)</td></tr>
            <tr class="total"><td colspan="4" class="der">TOTAL</td><td class="der">@soles($factura->total_factura)</td></tr>
        </tbody>
    </table>

    <div class="pie">Gracias por su compra · Documento generado por el Sistema de Facturación e Inventarios</div>
</div>
</body>
</html>
