<?php

namespace App\Exports;

use Generator;
use Maatwebsite\Excel\Concerns\FromGenerator;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithStrictNullComparison;

class ReporteMensualExport implements FromGenerator, ShouldAutoSize, WithHeadings, WithStrictNullComparison
{
    /**
     * @param  iterable<int, array<int, mixed>>|callable():iterable  $filas
     * @param  array<int, string>  $encabezados
     */
    public function __construct(
        private $filas,
        private readonly array $encabezados
    ) {}

    public function generator(): Generator
    {
        $filas = is_callable($this->filas) ? ($this->filas)() : $this->filas;

        foreach ($filas as $fila) {
            yield array_values($fila);
        }
    }

    public function collection()
    {
        return collect(iterator_to_array($this->generator(), false));
    }

    public function headings(): array
    {
        return $this->encabezados;
    }
}
