<?php

namespace App\Http\Controllers;

use App\Exports\ReporteExport;
use App\Models\Factura;
use App\Reportes\Reportes;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Maatwebsite\Excel\Facades\Excel;

/**
 * Exportación de reportes:
 *   PDF   -> barryvdh/laravel-dompdf
 *   Excel -> maatwebsite/excel
 *
 * Todas las pantallas con listados enlazan a
 *   /exportar/{reporte}/{pdf|excel}?<mismos filtros de la pantalla>
 */
class ExportacionController extends Controller
{
    public function exportar(Request $request, string $reporte, string $formato, Reportes $reportes)
    {
        $datos = $reportes->generar($reporte, $request);
        $nombre = $datos->archivo.'_'.now(config('facturacion.zona_horaria'))->format('Ymd_His');

        if ($formato === 'excel') {
            return Excel::download(new ReporteExport($datos), $nombre.'.xlsx');
        }

        return Pdf::loadView('pdf.reporte', ['reporte' => $datos])
            ->setPaper('a4', $datos->orientacion)
            ->download($nombre.'.pdf');
    }

    /** Factura individual en PDF con formato de comprobante. */
    public function facturaPdf(Request $request, Factura $factura)
    {
        $factura->load(['cliente.tipoDocumento', 'cliente.ciudad', 'formaPago', 'detalles.articulo', 'devoluciones.articulo']);

        $pdf = Pdf::loadView('pdf.factura', compact('factura'))->setPaper('a4');
        $archivo = 'Factura_'.$factura->Nnm_factura.'.pdf';

        // ?ver=1 la abre en el navegador; por defecto se descarga
        return $request->boolean('ver') ? $pdf->stream($archivo) : $pdf->download($archivo);
    }
}
