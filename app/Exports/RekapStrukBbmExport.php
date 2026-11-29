<?php

namespace App\Exports;

use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\WithEvents;
use Maatwebsite\Excel\Concerns\WithTitle;
use Maatwebsite\Excel\Events\AfterSheet;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Worksheet\Drawing;
use PhpOffice\PhpSpreadsheet\Worksheet\PageSetup;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

class RekapStrukBbmExport implements FromArray, WithEvents, WithTitle
{
    private const LAST_COL = 'D';

    private const HEADER_FILL = 'BDD7EE';

    private const MM_TO_PX = 3.7795275591;

    public function __construct(protected array $data) {}

    public function array(): array
    {
        return [['']];
    }

    public function title(): string
    {
        return 'Rekap Struk';
    }

    public function registerEvents(): array
    {
        return [
            AfterSheet::class => function (AfterSheet $event) {
                $this->render($event->sheet->getDelegate());
            },
        ];
    }

    private function render(Worksheet $sheet): void
    {
        $sheet->getPageSetup()->setOrientation(PageSetup::ORIENTATION_PORTRAIT);
        $sheet->getPageSetup()->setFitToWidth(1);
        $sheet->getPageSetup()->setFitToHeight(0);

        $this->setColumnWidths($sheet);
        $this->writeLogo($sheet);

        $row = 1;
        $row = $this->writeTitleBlock($sheet, $row);
        $row++;
        $row = $this->writeTable($sheet, $row);
        $row++;
        $this->writeFotoBlock($sheet, $row);
    }

    private function setColumnWidths(Worksheet $sheet): void
    {
        // A:B = C:D = 32, sehingga slot foto 2 per baris selalu sama lebar.
        $widths = [
            'A' => 8,
            'B' => 24,
            'C' => 24,
            'D' => 8,
        ];

        foreach ($widths as $col => $width) {
            $sheet->getColumnDimension($col)->setWidth($width);
        }
    }

    private function writeLogo(Worksheet $sheet): void
    {
        $path = public_path('images/logo-pln2.png');

        if (! file_exists($path)) {
            return;
        }

        $drawing = new Drawing;
        $drawing->setName('Logo PLN');
        $drawing->setPath($path);
        $drawing->setHeight(45);
        $drawing->setCoordinates('A1');
        $drawing->setOffsetX(4);
        $drawing->setOffsetY(4);
        $drawing->setWorksheet($sheet);
    }

    private function writeTitleBlock(Worksheet $sheet, int $row): int
    {
        $sheet->mergeCells("B{$row}:D{$row}");
        $sheet->setCellValue("B{$row}", 'REKAP STRUK BBM');
        $sheet->getStyle("B{$row}")->applyFromArray([
            'font' => ['bold' => true, 'size' => 13],
            'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER],
        ]);
        $sheet->getRowDimension($row)->setRowHeight(22);
        $row++;

        $sheet->mergeCells("B{$row}:D{$row}");
        $sheet->setCellValue("B{$row}", 'Plat Nomor : '.$this->data['platNomor']);
        $sheet->getStyle("B{$row}")->applyFromArray([
            'font' => ['bold' => true, 'size' => 11],
            'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER],
        ]);
        $row++;

        $sheet->mergeCells("B{$row}:D{$row}");
        $sheet->setCellValue("B{$row}", 'Periode '.$this->data['periodeLabel']);
        $sheet->getStyle("B{$row}")->applyFromArray([
            'font' => ['bold' => true, 'size' => 11],
            'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER],
        ]);
        $row++;

        return $row;
    }

    private function writeTable(Worksheet $sheet, int $row): int
    {
        $sheet->setCellValue("A{$row}", 'No.');
        $sheet->setCellValue("B{$row}", 'Plat Nomor');
        $sheet->setCellValue("C{$row}", 'Tanggal Pengisian');

        $sheet->getStyle("A{$row}:C{$row}")->applyFromArray([
            'font' => ['bold' => true],
            'alignment' => [
                'horizontal' => Alignment::HORIZONTAL_CENTER,
                'vertical' => Alignment::VERTICAL_CENTER,
            ],
            'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => self::HEADER_FILL]],
        ]);
        $this->applyBorder($sheet, "A{$row}:C{$row}");
        $sheet->getRowDimension($row)->setRowHeight(22);
        $row++;

        if (empty($this->data['rows'])) {
            $sheet->mergeCells("A{$row}:C{$row}");
            $sheet->setCellValue("A{$row}", 'Tidak ada data pada periode ini.');
            $sheet->getStyle("A{$row}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
            $this->applyBorder($sheet, "A{$row}:C{$row}");

            return $row + 1;
        }

        foreach ($this->data['rows'] as $dataRow) {
            $sheet->setCellValue("A{$row}", $dataRow['no']);
            $sheet->setCellValue("B{$row}", $dataRow['plat_nomor']);
            $sheet->setCellValueExplicit("C{$row}", $dataRow['tanggal'], DataType::TYPE_STRING);

            $sheet->getStyle("A{$row}:C{$row}")->applyFromArray([
                'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER],
            ]);
            $this->applyBorder($sheet, "A{$row}:C{$row}");
            $row++;
        }

        return $row;
    }

    private function writeFotoBlock(Worksheet $sheet, int $row): void
    {
        $barisFoto = array_values(array_filter(
            $this->data['rows'],
            fn ($item) => ! empty($item['bukti_path']) && ! empty($item['is_image'])
        ));

        $sheet->setCellValue("A{$row}", 'Foto Struk :');
        $sheet->getStyle("A{$row}")->getFont()->setBold(true)->setSize(11);
        $row++;

        if (empty($barisFoto)) {
            $sheet->mergeCells("A{$row}:C{$row}");
            $sheet->setCellValue("A{$row}", 'Tidak ada foto struk pada periode ini.');
            $sheet->getStyle("A{$row}")->getFont()->setItalic(true);
            $sheet->getStyle("A{$row}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);

            return;
        }

        $lebarMm = (float) ($this->data['fotoLebarMm'] ?? 38);
        $tinggiMm = (float) ($this->data['fotoTinggiMm'] ?? 27);
        $maxWidthPx = (int) round($lebarMm * self::MM_TO_PX);
        $maxHeightPx = (int) round($tinggiMm * self::MM_TO_PX);
        $photoRowHeight = $maxHeightPx + 10;

        $chunks = array_chunk($barisFoto, 2);
        $totalChunks = count($chunks);

        foreach ($chunks as $chunkIndex => $chunk) {
            $labelRow = $row;
            $photoRow = $row + 1;

            $slots = count($chunk) === 1
                ? [['A', 'D']]
                : [['A', 'B'], ['C', 'D']];

            foreach (array_values($chunk) as $i => $item) {
                [$startCol, $endCol] = $slots[$i];

                $sheet->mergeCells("{$startCol}{$labelRow}:{$endCol}{$labelRow}");
                $sheet->setCellValue(
                    "{$startCol}{$labelRow}",
                    $item['no'].'. '.$item['plat_nomor'].' - '.$item['tanggal']
                );
                $sheet->getStyle("{$startCol}{$labelRow}")->applyFromArray([
                    'font' => ['bold' => true],
                    'alignment' => [
                        'horizontal' => Alignment::HORIZONTAL_CENTER,
                        'vertical' => Alignment::VERTICAL_CENTER,
                        'wrapText' => true,
                    ],
                    'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => self::HEADER_FILL]],
                ]);
                $this->applyBorder($sheet, "{$startCol}{$labelRow}:{$endCol}{$labelRow}");

                $sheet->mergeCells("{$startCol}{$photoRow}:{$endCol}{$photoRow}");
                $sheet->getStyle("{$startCol}{$photoRow}")->getAlignment()
                    ->setHorizontal(Alignment::HORIZONTAL_CENTER)
                    ->setVertical(Alignment::VERTICAL_CENTER);
                $this->applyBorder($sheet, "{$startCol}{$photoRow}:{$endCol}{$photoRow}");

                $drawing = new Drawing;
                $drawing->setName('foto-'.$labelRow.'-'.$i);
                $drawing->setPath($item['bukti_path']);
                $drawing->setResizeProportional(true);
                $drawing->setHeight($maxHeightPx);

                if ($drawing->getWidth() > $maxWidthPx) {
                    $drawing->setWidth($maxWidthPx);
                }

                $slotWidthPx = $this->slotWidthPx($sheet, $startCol, $endCol);
                if ($drawing->getWidth() + 10 > $slotWidthPx) {
                    $drawing->setWidth((int) floor($slotWidthPx - 10));
                }

                $drawing->setCoordinates("{$startCol}{$photoRow}");
                $drawing->setOffsetX(max(2, (int) (($slotWidthPx - $drawing->getWidth()) / 2)));
                $drawing->setOffsetY(max(2, (int) (($photoRowHeight - $drawing->getHeight()) / 2)));
                $drawing->setWorksheet($sheet);
            }

            $sheet->getRowDimension($labelRow)->setRowHeight(26);
            $sheet->getRowDimension($photoRow)->setRowHeight($photoRowHeight);

            $row = $photoRow + 1;

            if ($chunkIndex < $totalChunks - 1) {
                $sheet->getRowDimension($row)->setRowHeight(8);
                $row++;
            }
        }
    }

    private function slotWidthPx(Worksheet $sheet, string $startCol, string $endCol): int
    {
        $width = 0;

        foreach (range($startCol, $endCol) as $col) {
            $width += $sheet->getColumnDimension($col)->getWidth() * 7;
        }

        return (int) $width;
    }

    private function applyBorder(Worksheet $sheet, string $range): void
    {
        $sheet->getStyle($range)->applyFromArray([
            'borders' => [
                'allBorders' => [
                    'borderStyle' => Border::BORDER_THIN,
                    'color' => ['rgb' => '999999'],
                ],
            ],
        ]);
    }
}
