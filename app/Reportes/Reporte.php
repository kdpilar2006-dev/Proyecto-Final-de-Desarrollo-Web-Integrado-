<?php

namespace App\Reportes;

/**
 * Estructura común de un reporte tabular. La misma instancia se
 * renderiza como PDF (resources/views/pdf/reporte.blade.php) o como
 * Excel (App\Exports\ReporteExport).
 */
class Reporte
{
    public const TEXTO = 'texto';
    public const MONEDA = 'moneda';
    public const ENTERO = 'entero';

    /**
     * @param  string  $titulo       Título del reporte
     * @param  array   $columnas     Encabezados: ['Documento', 'Cliente', ...]
     * @param  array   $filas        Filas con valores "crudos" (los números como números)
     * @param  array   $formatos     Formato por índice de columna: [5 => Reporte::MONEDA]
     * @param  array|null $totales   Fila de totales alineada con las columnas (null = sin totales)
     * @param  array   $filtros      Filtros aplicados, para mostrarlos: ['Desde' => '2026-11-01']
     * @param  string  $orientacion  portrait | landscape (para el PDF)
     * @param  string  $archivo      Nombre base del archivo descargado
     */
    public function __construct(
        public string $titulo,
        public array $columnas,
        public array $filas,
        public array $formatos = [],
        public ?array $totales = null,
        public array $filtros = [],
        public string $orientacion = 'portrait',
        public string $archivo = 'reporte',
    ) {
    }

    public function formato(int $columna): string
    {
        return $this->formatos[$columna] ?? self::TEXTO;
    }

    /** Valor formateado para mostrar en el PDF. */
    public function mostrar(int $columna, mixed $valor): string
    {
        if ($valor === null || $valor === '') {
            return '';
        }

        return match ($this->formato($columna)) {
            self::MONEDA => config('facturacion.moneda').' '.number_format((float) $valor, 0, '.', ','),
            self::ENTERO => number_format((float) $valor, 0, '.', ','),
            default => (string) $valor,
        };
    }

    public function esNumerica(int $columna): bool
    {
        return $this->formato($columna) !== self::TEXTO;
    }
}
