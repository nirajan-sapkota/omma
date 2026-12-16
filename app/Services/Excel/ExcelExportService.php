<?php

namespace App\Services\Excel;

use App\Models\User;
use App\Models\UserSession;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

class ExcelExportService
{
    protected string $currency = 'NPR';

    public function setCurrency(string $currency): void
    {
        $this->currency = $currency;
    }

    /**
     * Build the complete logout audit workbook and return its absolute path.
     */
    public function logoutReport(
        UserSession $session,
        User $user,
        array $summary,
        $bills,
        $auditLogs
    ): string {
        $spreadsheet = new Spreadsheet;
        $spreadsheet->getProperties()
            ->setCreator('Laboratory POS')
            ->setTitle('Operator Audit Report - '.$user->name)
            ->setDescription('Automatic logout audit report');

        $summarySheet = $spreadsheet->getActiveSheet();
        $summarySheet->setTitle('Summary');

        $rows = [
            ['Laboratory POS - Operator Session Audit Report', null],
            [null, null],
            ['Session information', null],
            ['Operator', $user->name],
            ['Username', $user->username],
            ['Role', ucfirst($user->role)],
            ['Login date/time', $session->login_at?->format('Y-m-d H:i:s')],
            ['Logout date/time', $session->logout_at?->format('Y-m-d H:i:s')],
            ['Session duration', $session->durationForHumans],
            ['Session ID', $session->uuid],
            [null, null],
            ['Billing statistics', null],
            ['Total patients registered', $summary['patients'] ?? 0],
            ['Total bills generated', $summary['bills'] ?? 0],
            ['Total tests performed', $summary['performed'] ?? 0],
            ['Total verified tests', $summary['verified'] ?? 0],
            ['Total billed amount ('.$this->currency.')', round($summary['billed'] ?? 0, 2)],
            ['Total collected today ('.$this->currency.')', round($summary['day_billed'] ?? 0, 2)],
            ['Total discounts ('.$this->currency.')', round($summary['discounts'] ?? 0, 2)],
            ['Cancelled / voided bills', $summary['voided'] ?? 0],
            [null, null],
            ['Report generated at', now()->format('Y-m-d H:i:s')],
        ];

        $summarySheet->fromArray($rows, null, 'A1');
        $summarySheet->mergeCells('A1:B1');
        $summarySheet->getStyle('A1')->getFont()->setBold(true)->setSize(16);
        $summarySheet->getStyle('A1')->getAlignment()->setHorizontal(Alignment::HORIZONTAL_LEFT);
        $summarySheet->getStyle('A3')->getFont()->setBold(true)->setSize(12);
        $summarySheet->getStyle('A12')->getFont()->setBold(true)->setSize(12);

        foreach (['A4', 'A5', 'A6', 'A7', 'A8', 'A9', 'A10'] as $cell) {
            $summarySheet->getStyle($cell)->getFont()->setBold(true);
        }

        $summarySheet->getStyle('B17:B19')->getNumberFormat()->setFormatCode('#,##0.00');
        $summarySheet->getColumnDimension('A')->setWidth(38);
        $summarySheet->getColumnDimension('B')->setWidth(52);
        $summarySheet->getStyle('A4:B21')->getBorders()->getAllBorders()->setBorderStyle(Border::BORDER_THIN);
        $summarySheet->getStyle('A4:B21')->getBorders()->getAllBorders()->getColor()->setRGB('D8DEE9');
        $summarySheet->freezePane('A2');

        $this->transactionSheet($spreadsheet, $bills);
        $this->auditSheet($spreadsheet, $auditLogs);
        $this->billSummarySheet($spreadsheet, $bills);

        return $this->save($spreadsheet, 'logout-reports', $this->safeName($user->username).'-'.$session->uuid);
    }

    protected function transactionSheet(Spreadsheet $spreadsheet, $bills): void
    {
        $sheet = $spreadsheet->createSheet();
        $sheet->setTitle('Transactions');

        $headers = [
            'Invoice No', 'Patient Name', 'Phone', 'Address', 'Age', 'Sex',
            'Date & Time', 'Test', 'Test Code', 'Test Price', 'Performed', 'Verified',
            'Billed Test', 'Bill Subtotal', 'Discount', 'Grand Total',
            'Payment Method', 'Payment Status', 'Bill Status', 'Operator',
        ];

        $rows = [];
        foreach ($bills as $bill) {
            foreach ($bill->items as $item) {
                $rows[] = [
                    $bill->invoice_number,
                    $bill->patient_name,
                    $bill->patient_phone,
                    $bill->patient_address,
                    $bill->patient_age,
                    $bill->patient_sex,
                    $bill->billed_at?->format('Y-m-d H:i:s'),
                    $item->test_name,
                    $item->test_code,
                    (float) $item->unit_price,
                    $item->performed ? 'Yes' : 'No',
                    $item->verified ? 'Yes' : 'No',
                    $item->is_billed ? 'Yes' : 'No',
                    (float) $bill->subtotal,
                    (float) $bill->discount_amount,
                    (float) $bill->grand_total,
                    ucfirst($bill->payment_method),
                    ucfirst($bill->payment_status),
                    ucfirst($bill->status),
                    $bill->user?->name,
                ];
            }
        }

        if ($rows === []) {
            $rows[] = ['No transactions were recorded during this session.'];
        }

        $sheet->fromArray($headers, null, 'A1');
        $sheet->fromArray($rows, null, 'A2');

        $lastRow = max(2, count($rows) + 1);
        $lastCol = Coordinate::stringFromColumnIndex(count($headers));
        $this->styleTable($sheet, 'A1:'.$lastCol.$lastRow, count($headers));

        foreach (['J', 'N', 'O', 'P'] as $column) {
            $sheet->getStyle($column.'2:'.$column.$lastRow)->getNumberFormat()->setFormatCode('#,##0.00');
        }

        $widths = [
            'A' => 20, 'B' => 24, 'C' => 15, 'D' => 30, 'E' => 7, 'F' => 8, 'G' => 20,
            'H' => 28, 'I' => 12, 'J' => 12, 'K' => 11, 'L' => 10, 'M' => 11, 'N' => 14,
            'O' => 12, 'P' => 14, 'Q' => 16, 'R' => 15, 'S' => 13, 'T' => 20,
        ];

        foreach ($widths as $column => $width) {
            $sheet->getColumnDimension($column)->setWidth($width);
        }
    }

    protected function billSummarySheet(Spreadsheet $spreadsheet, $bills): void
    {
        $sheet = $spreadsheet->createSheet();
        $sheet->setTitle('Bills');

        $headers = [
            'Invoice No', 'Date & Time', 'Patient Name', 'Phone', 'Tests',
            'Subtotal', 'Discount', 'Grand Total', 'Payment Method', 'Payment Status',
            'Bill Status', 'Void Reason', 'Operator',
        ];

        $rows = [];
        foreach ($bills as $bill) {
            $rows[] = [
                $bill->invoice_number,
                $bill->billed_at?->format('Y-m-d H:i:s'),
                $bill->patient_name,
                $bill->patient_phone,
                $bill->items->pluck('test_name')->implode(', '),
                (float) $bill->subtotal,
                (float) $bill->discount_amount,
                (float) $bill->grand_total,
                ucfirst($bill->payment_method),
                ucfirst($bill->payment_status),
                ucfirst($bill->status),
                $bill->void_reason,
                $bill->user?->name,
            ];
        }

        if ($rows === []) {
            $rows[] = ['No bills were generated during this session.'];
        }

        $sheet->fromArray($headers, null, 'A1');
        $sheet->fromArray($rows, null, 'A2');

        $lastRow = max(2, count($rows) + 1);
        $lastCol = Coordinate::stringFromColumnIndex(count($headers));
        $this->styleTable($sheet, 'A1:'.$lastCol.$lastRow, count($headers));

        foreach (['F', 'G', 'H'] as $column) {
            $sheet->getStyle($column.'2:'.$column.$lastRow)->getNumberFormat()->setFormatCode('#,##0.00');
        }

        $widths = [
            'A' => 20, 'B' => 20, 'C' => 24, 'D' => 15, 'E' => 48, 'F' => 13,
            'G' => 12, 'H' => 14, 'I' => 16, 'J' => 15, 'K' => 12, 'L' => 30, 'M' => 20,
        ];

        foreach ($widths as $column => $width) {
            $sheet->getColumnDimension($column)->setWidth($width);
        }
    }

    protected function auditSheet(Spreadsheet $spreadsheet, $auditLogs): void
    {
        $sheet = $spreadsheet->createSheet();
        $sheet->setTitle('Audit Log');

        $headers = ['Date & Time', 'Operator', 'Action', 'Module', 'Description', 'Details'];

        $rows = [];
        foreach ($auditLogs as $log) {
            $rows[] = [
                $log->created_at?->format('Y-m-d H:i:s'),
                $log->user_name,
                $log->action,
                $log->module,
                $log->description,
                $log->meta ? json_encode($log->meta, JSON_UNESCAPED_SLASHES) : null,
            ];
        }

        if ($rows === []) {
            $rows[] = ['No audit entries were recorded during this session.', null, null, null, null, null];
        }

        $sheet->fromArray($headers, null, 'A1');
        $sheet->fromArray($rows, null, 'A2');

        $lastRow = max(2, count($rows) + 1);
        $this->styleTable($sheet, 'A1:F'.$lastRow, 6);

        foreach (['A' => 20, 'B' => 22, 'C' => 24, 'D' => 15, 'E' => 60, 'F' => 60] as $column => $width) {
            $sheet->getColumnDimension($column)->setWidth($width);
        }
    }

    /**
     * Export an arbitrary report to XLSX and return the absolute file path.
     *
     * @param  array<int, array{title: string, headers: array<int, string>, rows: array<int, array>, widths?: array<int, int>, money?: array<int, string>}>  $sheets
     */
    public function report(string $filename, string $heading, array $sheets): string
    {
        $spreadsheet = new Spreadsheet;
        $spreadsheet->getProperties()->setCreator('Laboratory POS')->setTitle($heading);

        $index = 0;

        foreach ($sheets as $definition) {
            $sheet = $index === 0 ? $spreadsheet->getActiveSheet() : $spreadsheet->createSheet();
            $sheet->setTitle(substr($definition['title'], 0, 31));

            $headers = $definition['headers'];
            $rows = $definition['rows'];

            $sheet->setCellValue('A1', $heading.' - '.$definition['title']);
            $sheet->mergeCells('A1:'.Coordinate::stringFromColumnIndex(max(1, count($headers))).'1');
            $sheet->getStyle('A1')->getFont()->setBold(true)->setSize(14);
            $sheet->setCellValue('A2', 'Generated '.now()->format('Y-m-d H:i:s'));
            $sheet->mergeCells('A2:'.Coordinate::stringFromColumnIndex(max(1, count($headers))).'2');
            $sheet->getStyle('A2')->getFont()->setItalic(true)->getColor()->setRGB('6B7280');

            $sheet->fromArray($headers, null, 'A4');
            $sheet->fromArray($rows, null, 'A5');

            $lastRow = max(5, count($rows) + 4);
            $lastCol = Coordinate::stringFromColumnIndex(max(1, count($headers)));
            $this->styleTable($sheet, 'A4:'.$lastCol.$lastRow, count($headers), 4);

            foreach (($definition['widths'] ?? []) as $i => $width) {
                $sheet->getColumnDimension(Coordinate::stringFromColumnIndex($i + 1))->setWidth($width);
            }

            if (! empty($definition['money'])) {
                foreach ($definition['money'] as $column) {
                    $sheet->getStyle($column.'5:'.$column.$lastRow)
                        ->getNumberFormat()->setFormatCode('#,##0.00');
                }
            }

            $sheet->freezePane('A5');
            $index++;
        }

        return $this->save($spreadsheet, 'reports', $filename);
    }

    protected function styleTable(Worksheet $sheet, string $range, int $columns, int $headerRow = 1): void
    {
        $headerRange = 'A'.$headerRow.':'.Coordinate::stringFromColumnIndex($columns).$headerRow;

        $sheet->getStyle($headerRange)->getFont()->setBold(true)->getColor()->setRGB('FFFFFF');
        $sheet->getStyle($headerRange)->getFill()
            ->setFillType(Fill::FILL_SOLID)
            ->getStartColor()->setRGB('0F766E');
        $sheet->getStyle($headerRange)->getAlignment()->setVertical(Alignment::VERTICAL_CENTER);
        $sheet->getStyle($range)->getBorders()->getAllBorders()->setBorderStyle(Border::BORDER_THIN);
        $sheet->getStyle($range)->getBorders()->getAllBorders()->getColor()->setRGB('E5E7EB');
        $sheet->getStyle($range)->getAlignment()->setWrapText(true)->setVertical(Alignment::VERTICAL_TOP);
        $sheet->getRowDimension($headerRow)->setRowHeight(24);
        $sheet->setAutoFilter($headerRange);
        $sheet->freezePane('A'.($headerRow + 1));
    }

    protected function save(Spreadsheet $spreadsheet, string $directory, string $filename): string
    {
        $directory = storage_path('app/'.$directory.'/'.now()->format('Y-m-d'));
        if (! is_dir($directory)) {
            mkdir($directory, 0777, true);
        }

        $path = $directory.'/'.$filename.'.xlsx';
        (new Xlsx($spreadsheet))->save($path);
        $spreadsheet->disconnectWorksheets();

        return $path;
    }

    protected function safeName(string $value): string
    {
        $value = preg_replace('/[^A-Za-z0-9_\-]+/', '_', $value);

        return trim($value, '_') ?: 'report';
    }
}
