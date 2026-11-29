<?php

namespace App\Exports;

use App\Models\Borrowing;
use Illuminate\Support\Facades\DB;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;

class AssetsExport implements FromCollection, WithHeadings, WithMapping
{
    protected $query;
    protected $latestBorrowings;

    public function __construct($query)
    {
        $this->query = $query;
        $this->latestBorrowings = collect();
    }

    public function collection()
    {
        $assets = $this->query->with('assetType', 'location')->orderBy('asset_code')->get();
        $assetIds = $assets->pluck('id')->toArray();

        $this->latestBorrowings = empty($assetIds)
            ? collect()
            : Borrowing::select('borrowings.*')
                ->whereIn('asset_id', $assetIds)
                ->whereIn('status', ['borrowed', 'returned'])
                ->whereIn('id', function ($sub) use ($assetIds) {
                    $sub->select(DB::raw('MAX(id)'))
                        ->from('borrowings')
                        ->whereIn('asset_id', $assetIds)
                        ->whereIn('status', ['borrowed', 'returned'])
                        ->groupBy('asset_id');
                })
                ->with('user:id,name')
                ->get()
                ->keyBy('asset_id');

        return $assets;
    }

    public function headings(): array
    {
        return [
            'Kode Aset',
            'Jenis',
            'Prefix',
            'Merek',
            'Model',
            'Nomor Seri',
            'Deskripsi',
            'Tahun Pembelian',
            'Sumber Dana',
            'Kondisi',
            'Status',
            'Lokasi',
            'Lokasi ID',
            'Peminjam Terakhir',
            'Tanggal Pinjam Terakhir',
            'Status Peminjaman Terakhir',
            'Garansi Berakhir',
            'Dibuat Pada',
        ];
    }

    public function map($asset): array
    {
        $latestBorrowing = $this->latestBorrowings[$asset->id] ?? null;
        $borrowStatusLabel = match ($latestBorrowing?->status) {
            'borrowed' => 'Dipinjam',
            'returned' => 'Dikembalikan',
            default => '-',
        };

        return [
            $asset->asset_code,
            $asset->assetType->name ?? '-',
            $asset->assetType->code_prefix ?? '-',
            $asset->brand,
            $asset->model,
            $asset->serial_number,
            $asset->description,
            $asset->purchase_year,
            $asset->sumber_dana ?? '-',
            $asset->condition,
            $asset->status,
            $asset->location->name ?? '-',
            $asset->location_id,
            $latestBorrowing?->user?->name ?? '-',
            $latestBorrowing?->borrow_date ? $latestBorrowing->borrow_date->format('Y-m-d') : '-',
            $borrowStatusLabel,
            $asset->warranty_expiry_date ? $asset->warranty_expiry_date->format('Y-m-d') : '-',
            $asset->created_at ? $asset->created_at->format('Y-m-d H:i:s') : '-',
        ];
    }
}