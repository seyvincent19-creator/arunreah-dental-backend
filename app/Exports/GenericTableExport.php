<?php

namespace App\Exports;

use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithTitle;

class GenericTableExport implements FromArray, ShouldAutoSize, WithHeadings, WithTitle
{
    /**
     * @param  array<int, array{key: string, label: string}>  $columns
     * @param  array<int, array<string, mixed>>  $rows
     */
    public function __construct(
        private readonly string $title,
        private readonly array $columns,
        private readonly array $rows,
    ) {
    }

    public function array(): array
    {
        return array_map(
            fn (array $row) => array_map(fn ($column) => $row[$column['key']] ?? '', $this->columns),
            $this->rows,
        );
    }

    public function headings(): array
    {
        return array_column($this->columns, 'label');
    }

    public function title(): string
    {
        return substr($this->title, 0, 31);
    }
}
