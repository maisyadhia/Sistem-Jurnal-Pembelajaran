<?php

namespace App\Exports;

use Illuminate\Support\Facades\DB;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithStyles;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

class GuruExport implements FromCollection, WithHeadings, WithMapping, ShouldAutoSize, WithStyles
{
    public function collection()
    {
        // 🔥 TAMBAHKAN no_hp
        return DB::table('guru')->select('kode_guru', 'nik', 'nama_guru', 'no_hp', 'role')->get();
    }

    public function headings(): array
    {
        // 🔥 TAMBAHKAN no_hp DAN password
        return ['kode_guru', 'nik', 'nama_guru', 'no_hp', 'password', 'role'];
    }

    public function map($row): array
    {
        return [
            $row->kode_guru,
            "'" . $row->nik, // Tanda petik agar dibaca sebagai teks
            $row->nama_guru,
            $row->no_hp ?? '',
            '', // Password dikosongkan agar Admin mengisinya manual
            $row->role,
        ];
    }

    public function styles(Worksheet $sheet)
    {
        // Set kolom B (NIK) dan D (No HP) sebagai teks
        $sheet->getStyle('B')->getNumberFormat()->setFormatCode('@');
        $sheet->getStyle('D')->getNumberFormat()->setFormatCode('@');
        
        return [
            1 => ['font' => ['bold' => true]], // Bold header
        ];
    }
}