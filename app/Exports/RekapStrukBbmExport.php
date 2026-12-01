<?php

namespace App\Exports;

use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\WithEvents;
use Maatwebsite\Excel\Concerns\WithTitle;
use Maatwebsite\Excel\Events\AfterSheet;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\Shared\Drawing as SpreadsheetDrawing;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Worksheet\Drawing;
use PhpOffice\PhpSpreadsheet\Worksheet\PageSetup;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

class RekapStrukBbmExport implements FromArray, WithEvents, WithTitle
{
    private const LAST_COL = 'G';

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

    public static function generate(array $data): Spreadsheet
    {
        $spreadsheet = new Spreadsheet;
        (new self($data))->render($spreadsheet->getActiveSheet());

        return $spreadsheet;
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
        // Lebar kolom mengikuti rekapan Tagihan Air supaya 4 slot foto
        // (maksimal 38 mm) muat dalam satu baris tanpa diperkecil.
        $widths = [
            'A' => 7,
            'B' => 19,
            'C' => 12,
            'D' => 14,
            'E' => 12,
            'F' => 14,
            'G' => 26,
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
        $sheet->mergeCells("B{$row}:G{$row}");
        $sheet->setCellValue("B{$row}", 'REKAP STRUK BBM');
        $sheet->getStyle("B{$row}")->applyFromArray([
            'font' => ['bold' => true, 'size' => 13],
            'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER],
        ]);
        $sheet->getRowDimension($row)->setRowHeight(22);
        $row++;

        $sheet->mergeCells("B{$row}:G{$row}");
        $sheet->setCellValue("B{$row}", 'Plat Nomor : '.$this->data['platNomor']);
        $sheet->getStyle("B{$row}")->applyFromArray([
            'font' => ['bold' => true, 'size' => 11],
            'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER],
        ]);
        $row++;

        $sheet->mergeCells("B{$row}:G{$row}");
        $sheet->setCellValue(
            "B{$row}",
            'Periode '.$this->data['periodeLabel'].' - Lokasi : '.($this->data['lokasiLabel'] ?? 'Semua Lokasi')
        );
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
        $sheet->mergeCells("B{$row}:D{$row}");
        $sheet->setCellValue("E{$row}", 'Tanggal Pengisian');
        $sheet->mergeCells("E{$row}:G{$row}");

        $this->styleTableHeader($sheet, $row);
        $sheet->getRowDimension($row)->setRowHeight(22);
        $row++;

        if (empty($this->data['rows'])) {
            $sheet->mergeCells("A{$row}:G{$row}");
            $sheet->setCellValue("A{$row}", 'Tidak ada data pada periode ini.');
            $sheet->getStyle("A{$row}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
            $this->applyBorder($sheet, "A{$row}:G{$row}");

            return $row + 1;
        }

        foreach ($this->data['rows'] as $dataRow) {
            $sheet->setCellValue("A{$row}", $dataRow['no']);
            $sheet->setCellValue("B{$row}", $dataRow['plat_nomor']);
            $sheet->mergeCells("B{$row}:D{$row}");
            $sheet->mergeCells("E{$row}:G{$row}");
            $sheet->setCellValueExplicit("E{$row}", $dataRow['tanggal'], DataType::TYPE_STRING);

            foreach ([['A', 'A'], ['B', 'D'], ['E', 'G']] as [$start, $end]) {
                $range = "{$start}{$row}:{$end}{$row}";
                $sheet->getStyle($range)->getAlignment()
                    ->setHorizontal(Alignment::HORIZONTAL_CENTER)
                    ->setVertical(Alignment::VERTICAL_CENTER);
                $this->applyBorder($sheet, $range);
            }
            $row++;
        }

        return $row;
    }

    private function styleTableHeader(Worksheet $sheet, int $row): void
    {
        foreach ([['A', 'A'], ['B', 'D'], ['E', 'G']] as [$start, $end]) {
            $range = "{$start}{$row}:{$end}{$row}";
            $sheet->getStyle($range)->applyFromArray([
                'font' => ['bold' => true],
                'alignment' => [
                    'horizontal' => Alignment::HORIZONTAL_CENTER,
                    'vertical' => Alignment::VERTICAL_CENTER,
                ],
                'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => self::HEADER_FILL]],
            ]);
            $this->applyBorder($sheet, $range);
        }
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
            $sheet->mergeCells("A{$row}:G{$row}");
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

        $cols = range('A', self::LAST_COL);
        $widths = [];
        $widthsPx = [];
        $font = $sheet->getParent()->getDefaultStyle()->getFont();
        foreach ($cols as $col) {
            $widths[$col] = max(1, $sheet->getColumnDimension($col)->getWidth());
            $widthsPx[$col] = SpreadsheetDrawing::cellDimensionToPixels($widths[$col], $font);
        }

        $slotNeedPx = $maxWidthPx + 10;
        $totalWidthPx = (int) array_sum($widthsPx);
        $maxFotoPerBaris = max(1, min(4, (int) floor($totalWidthPx / max(1, $slotNeedPx))));

        $fotoPerBaris = 1;
        for ($n = $maxFotoPerBaris; $n >= 1; $n--) {
            $slots = $this->splitColumnsEqually($cols, $widths, $n);
            if (count($slots) === $n && $this->slotsFit($slots, $widthsPx, $slotNeedPx)) {
                $fotoPerBaris = $n;
                break;
            }
        }

        $rowSlots = $this->splitColumnsEqually($cols, $widths, $fotoPerBaris);
        $chunks = array_chunk($barisFoto, $fotoPerBaris);
        $totalChunks = count($chunks);

        foreach ($chunks as $chunkIndex => $chunk) {
            $chunk = array_values($chunk);
            $slots = array_slice($rowSlots, 0, count($chunk));
            $labelRow = $row;
            $photoRow = $row + 1;

            foreach ($chunk as $i => $item) {
                $slot = $slots[$i];
                $startCol = $slot[0];
                $endCol = $slot[count($slot) - 1];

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

                $slotWidthPx = $this->slotWidthPx($slot, $widthsPx);
                if ($drawing->getWidth() + 10 > $slotWidthPx) {
                    $drawing->setWidth((int) floor($slotWidthPx - 10));
                }

                $drawing->setCoordinates("{$startCol}{$photoRow}");
                $drawing->setOffsetX(max(2, (int) (($slotWidthPx - $drawing->getWidth()) / 2)));
                $drawing->setOffsetY(max(2, (int) (($photoRowHeight - $drawing->getHeight()) / 2)));
                $drawing->setWorksheet($sheet);
            }

            $sheet->getRowDimension($labelRow)->setRowHeight(count($chunk) >= 4 ? 32 : 26);
            $sheet->getRowDimension($photoRow)->setRowHeight(SpreadsheetDrawing::pixelsToPoints($photoRowHeight));

            $row = $photoRow + 1;

            if ($chunkIndex < $totalChunks - 1) {
                $sheet->getRowDimension($row)->setRowHeight(8);
                $row++;
            }
        }
    }

    private function splitColumnsEqually(array $cols, array $widths, int $jumlah): array
    {
        $numCols = count($cols);
        if ($numCols === 0) {
            return [];
        }

        $jumlah = max(1, min($jumlah, $numCols));
        if ($jumlah === 1) {
            return [$cols];
        }

        $bestGroups = [];
        $bestMax = null;
        $bestMin = null;
        $bestVariance = null;
        $cuts = [];

        $search = function (int $start, int $remaining) use (
            &$search, &$cuts, &$bestGroups, &$bestMax, &$bestMin, &$bestVariance,
            $cols, $widths, $numCols, $jumlah
        ): void {
            if ($remaining === 0) {
                $groups = [];
                $previous = 0;
                foreach ($cuts as $cut) {
                    $groups[] = array_slice($cols, $previous, $cut - $previous);
                    $previous = $cut;
                }
                $groups[] = array_slice($cols, $previous);

                $groupWidths = [];
                foreach ($groups as $group) {
                    $groupWidths[] = array_sum(array_intersect_key($widths, array_flip($group)));
                }

                $max = max($groupWidths);
                $min = min($groupWidths);
                $mean = array_sum($groupWidths) / $jumlah;
                $variance = array_sum(array_map(fn ($width) => ($width - $mean) ** 2, $groupWidths));

                if (
                    $bestMax === null
                    || $max < $bestMax
                    || ($max === $bestMax && $min > $bestMin)
                    || ($max === $bestMax && $min === $bestMin && $variance < $bestVariance)
                ) {
                    $bestGroups = $groups;
                    $bestMax = $max;
                    $bestMin = $min;
                    $bestVariance = $variance;
                }

                return;
            }

            $maxCut = $numCols - $remaining;
            for ($cut = $start; $cut <= $maxCut; $cut++) {
                $cuts[] = $cut;
                $search($cut + 1, $remaining - 1);
                array_pop($cuts);
            }
        };

        $search(1, $jumlah - 1);

        return $bestGroups;
    }

    private function slotWidthPx(array $slot, array $widthsPx): int
    {
        $width = 0;

        foreach ($slot as $col) {
            $width += $widthsPx[$col] ?? 0;
        }

        return (int) $width;
    }

    private function slotsFit(array $slots, array $widthsPx, int $minSlotWidthPx): bool
    {
        foreach ($slots as $slot) {
            if ($this->slotWidthPx($slot, $widthsPx) < $minSlotWidthPx) {
                return false;
            }
        }

        return true;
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
