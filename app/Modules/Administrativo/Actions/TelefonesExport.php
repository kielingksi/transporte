<?php

namespace App\Modules\Administrativo\Actions;

use App\Modules\Administrativo\Models\Telefone;
use Maatwebsite\Excel\Concerns\FromQuery;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;
use Maatwebsite\Excel\Concerns\WithStyles;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithColumnWidths;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

class TelefonesExport implements FromQuery, WithHeadings, WithMapping, WithStyles, ShouldAutoSize, WithColumnWidths
{
    public function query()
    {
        return Telefone::with([
            'empresa',
            'centroCusto1',
            'centroCusto2', 
            'centroCusto3',
            'operadora',
            'colaborador',
            'plano'
        ])->orderBy('id');
    }

    public function headings(): array
    {
        return [
            'ID',
            'Empresa',
            'CC1',
            'CC2',
            'CC3',
            'Operadora',
            'Colaborador',
            'Telefone',
            'Plano',
            'Valor',
            'Status'
        ];
    }

    public function map($telefone): array
    {
        return [
            $telefone->id,
            $telefone->empresa ? $telefone->empresa->nome_empresa : '',
            $telefone->centroCusto1 ? $telefone->centroCusto1->nome_cc : '',
            $telefone->centroCusto2 ? $telefone->centroCusto2->nome_cc : '',
            $telefone->centroCusto3 ? $telefone->centroCusto3->nome_cc : '',
            $telefone->operadora ? $telefone->operadora->nome_operadora : '',
            $telefone->colaborador ? $telefone->colaborador->nome_colaborador : '',
            $telefone->numero_telefone,
            $telefone->plano ? $telefone->plano->nome_plano : '',
            $telefone->plano ? $telefone->plano->valor_plano : '',
            $telefone->status ? 'Ativo' : 'Inativo'
        ];
    }

    public function styles(Worksheet $sheet)
    {
        return [
            // Estilo do cabeçalho
            1 => [
                'font' => [
                    'bold' => true,
                    'size' => 12
                ],
                'fill' => [
                    'fillType' => \PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID,
                    'startColor' => [
                        'argb' => 'FFE2E2E2'
                    ]
                ],
                'borders' => [
                    'allBorders' => [
                        'borderStyle' => \PhpOffice\PhpSpreadsheet\Style\Border::BORDER_THIN,
                        'color' => ['argb' => 'FF000000']
                    ]
                ]
            ],
        ];
    }

    public function columnWidths(): array
    {
        return [
            'A' => 8,   // ID
            'B' => 25,  // Empresa
            'C' => 20,  // CC1
            'D' => 20,  // CC2
            'E' => 20,  // CC3
            'F' => 20,  // Operadora
            'G' => 30,  // Colaborador
            'H' => 15,  // Telefone
            'I' => 25,  // Plano
            'J' => 15,  // Valor
            'K' => 10,  // Status
        ];
    }
}
