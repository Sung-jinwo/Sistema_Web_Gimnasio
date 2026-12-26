<?php

namespace App\Exports;

use Generator;
use Maatwebsite\Excel\Concerns\FromGenerator;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithStrictNullComparison;
use Maatwebsite\Excel\Concerns\WithStyles;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

class ArrayReportExport implements FromGenerator, ShouldAutoSize, WithHeadings, WithStrictNullComparison, WithStyles
{
    /**
     * @param  array<int, string>  $headings
     * @param  iterable<int, array<int, mixed>>|callable():iterable  $rows
     */
    public function __construct(
        protected array $headings,
        protected $rows,
    ) {}

    public function generator(): Generator
    {
        $rows = is_callable($this->rows) ? ($this->rows)() : $this->rows;

        foreach ($rows as $row) {
            yield $row;
        }
    }

    public function headings(): array
    {
        return $this->headings;
    }

    public function styles(Worksheet $sheet): array
    {
        return [
            1 => ['font' => ['bold' => true]],
        ];
    }
}
