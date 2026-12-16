<?php

namespace App\Exports;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;
use Maatwebsite\Excel\Concerns\WithStrictNullComparison;
use Maatwebsite\Excel\Concerns\WithStyles;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

class MasterItemsExport implements FromCollection, WithHeadings, WithMapping, WithStrictNullComparison, ShouldAutoSize, WithStyles
{
    private int $rowNumber = 0;

    public function __construct(private readonly Builder $query)
    {
    }

    public function collection(): Collection
    {
        return (clone $this->query)
            ->with(['kategoriItems' => function ($query) {
                $query->orderBy('kategori_items.id');
            }])
            ->orderBy('id')
            ->get();
    }

    public function headings(): array
    {
        return [
            'No',
            'Nama kategori',
            'Nama items',
            'Nama supplier',
            'Harga',
            'Laba',
            'Harga jual',
        ];
    }

    public function map($item): array
    {
        $this->rowNumber++;

        $kategoriNames = $item->kategoriItems->pluck('nama')->implode(', ');
        $hargaJual = (int) round($item->harga_beli + ($item->harga_beli * $item->laba / 100));

        return [
            $this->rowNumber,
            $kategoriNames !== '' ? $kategoriNames : '-',
            $item->nama,
            $item->supplier,
            (int) $item->harga_beli,
            (int) $item->laba,
            $hargaJual,
        ];
    }

    public function styles(Worksheet $sheet): array
    {
        return [
            1 => ['font' => ['bold' => true]],
        ];
    }
}
