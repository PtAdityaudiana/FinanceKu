<?php

namespace App\Exports;

use App\Models\Transaction;
use Illuminate\Support\Collection;
use Illuminate\Support\Enumerable;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;

/**
 * @implements FromCollection<int, Transaction>
 * @implements WithMapping<Transaction>
 */
class TransactionsExport implements FromCollection, ShouldAutoSize, WithHeadings, WithMapping
{
    /**
     * @param  Collection<int, Transaction>  $transactions
     */
    public function __construct(
        private readonly Collection $transactions,
    ) {}

    /**
     * @return Enumerable<int, Transaction>
     */
    public function collection(): Enumerable
    {
        return $this->transactions;
    }

    /**
     * @return array<int, string>
     */
    public function headings(): array
    {
        return [
            'Tanggal',
            'Waktu',
            'Tipe',
            'Kategori',
            'Catatan',
            'Nominal',
        ];
    }

    /**
     * @param  Transaction  $row
     * @return array<int, mixed>
     */
    public function map(mixed $row): array
    {
        return [
            $row->transaction_date->format('Y-m-d'),
            $row->transaction_date->format('H:i'),
            $row->type === 'income' ? 'Pemasukan' : 'Pengeluaran',
            $row->category?->name ?? '-',
            $row->note ?? '-',
            (float) $row->amount,
        ];
    }
}
