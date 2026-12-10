<?php

namespace App\Exports;

use App\Reportes\Reporte;
use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithColumnFormatting;
use Maatwebsite\Excel\Concerns\WithCustomStartCell;
use Maatwebsite\Excel\Concerns\WithEvents;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithTitle;
use Maatwebsite\Excel\Events\AfterSheet;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;

/**
 * Exporta cualquier App\Reportes\Reporte a una hoja de Excel (.xlsx).
 * Paquete: maatwebsite/excel
 *
 * Distribución de la hoja:
 *   fila 1  -> nombre de la empresa
 *   fila 2  -> título del reporte
 *   fila 3  -> filtros aplicados y fecha de generación
 *   fila 5  -> encabezados
 *   fila 6+ -> datos y, al final, la fila de totales
 */
class ReporteExport implements FromArray, WithHeadings, WithTitle, WithCustomStartCell, WithColumnFormatting, ShouldAutoSize, WithEvents
{
    private const FILA_ENCABEZADO = 5;

    public function __construct(private Reporte $reporte)
    {
    }

    public function array(): array
    {
        $filas = $this->reporte->filas;
        if ($this->reporte->totales !== null) {
            $filas[] = $this->reporte->totales;
        }

        return $filas;
    }

    public function headings(): array
    {
        return $this->reporte->columnas;
    }

    public function startCell(): string
    {
        return 'A'.self::FILA_ENCABEZADO;
    }

    public function title(): string
    {
        // Excel no permite más de 31 caracteres ni algunos símbolos en el nombre de la hoja
        return mb_substr(preg_replace('/[\\\\\/\?\*\[\]:]/', '', $this->reporte->titulo), 0, 31);
    }

    public function columnFormats(): array
    {
        $formatos = [];
        foreach (array_keys($this->reporte->columnas) as $i) {
            $letra = Coordinate::stringFromColumnIndex($i + 1);
            $formatos[$letra] = match ($this->reporte->formato($i)) {
                Reporte::MONEDA => '"'.config('facturacion.moneda').' "#,##0',
                Reporte::ENTERO => '#,##0',
                default => '@',
            };
        }

        return $formatos;
    }

    public function registerEvents(): array
    {
        return [
            AfterSheet::class => function (AfterSheet $event) {
                $hoja = $event->sheet->getDelegate();
                $ultimaColumna = Coordinate::stringFromColumnIndex(count($this->reporte->columnas));
                $encabezado = self::FILA_ENCABEZADO;
                $ultimaFila = $encabezado + count($this->array());

                // Cabecera del documento
                $filtros = collect($this->reporte->filtros)->map(fn ($v, $k) => "$k: $v")->implode('   ·   ');
                $generado = 'Generado: '.now(config('facturacion.zona_horaria'))->format('d/m/Y H:i');

                $hoja->setCellValue('A1', config('facturacion.empresa.nombre').'  ·  RUC '.config('facturacion.empresa.ruc'));
                $hoja->setCellValue('A2', $this->reporte->titulo);
                $hoja->setCellValue('A3', trim($filtros.($filtros ? '   ·   ' : '').$generado));
                foreach ([1, 2, 3] as $fila) {
                    $hoja->mergeCells("A{$fila}:{$ultimaColumna}{$fila}");
                }
                $hoja->getStyle('A1')->getFont()->setBold(true)->setSize(11)->getColor()->setRGB('2A235A');
                $hoja->getStyle('A2')->getFont()->setBold(true)->setSize(16)->getColor()->setRGB('A12BF0');
                $hoja->getStyle('A3')->getFont()->setItalic(true)->setSize(9)->getColor()->setRGB('6B6790');

                // Encabezados de columnas
                $hoja->getStyle("A{$encabezado}:{$ultimaColumna}{$encabezado}")->applyFromArray([
                    'font' => ['bold' => true, 'color' => ['rgb' => 'FFFFFF']],
                    'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => '2A235A']],
                    'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER, 'vertical' => Alignment::VERTICAL_CENTER],
                ]);
                $hoja->getRowDimension($encabezado)->setRowHeight(22);

                // Bordes y filas alternas
                $hoja->getStyle("A{$encabezado}:{$ultimaColumna}{$ultimaFila}")->getBorders()
                    ->getAllBorders()->setBorderStyle(Border::BORDER_THIN)->getColor()->setRGB('E7D6F2');
                for ($fila = $encabezado + 2; $fila <= $ultimaFila; $fila += 2) {
                    $hoja->getStyle("A{$fila}:{$ultimaColumna}{$fila}")->getFill()
                        ->setFillType(Fill::FILL_SOLID)->getStartColor()->setRGB('FDF2FB');
                }

                // Fila de totales
                if ($this->reporte->totales !== null) {
                    $hoja->getStyle("A{$ultimaFila}:{$ultimaColumna}{$ultimaFila}")->applyFromArray([
                        'font' => ['bold' => true, 'color' => ['rgb' => 'FFFFFF']],
                        'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => 'E83FB0']],
                    ]);
                }

                // Columnas numéricas alineadas a la derecha
                foreach (array_keys($this->reporte->columnas) as $i) {
                    if ($this->reporte->esNumerica($i)) {
                        $letra = Coordinate::stringFromColumnIndex($i + 1);
                        $hoja->getStyle("{$letra}".($encabezado + 1).":{$letra}{$ultimaFila}")
                            ->getAlignment()->setHorizontal(Alignment::HORIZONTAL_RIGHT);
                    }
                }

                $hoja->freezePane('A'.($encabezado + 1));
                $hoja->setAutoFilter("A{$encabezado}:{$ultimaColumna}".($ultimaFila - ($this->reporte->totales !== null ? 1 : 0)));
            },
        ];
    }
}
