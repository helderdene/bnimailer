<?php

namespace App\Exports;

use App\Models\Event;
use App\Services\AttendanceReportService;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\WithMultipleSheets;
use Maatwebsite\Excel\Concerns\WithTitle;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;
use Maatwebsite\Excel\Concerns\WithStyles;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;
use PhpOffice\PhpSpreadsheet\Style\Color;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use Illuminate\Support\Collection;

class AttendanceReportExport implements WithMultipleSheets
{
    protected Event $event;
    protected AttendanceReportService $service;
    protected array $reportData;

    public function __construct(Event $event)
    {
        $this->event = $event->load(['clients', 'emailLogs']);
        $this->service = new AttendanceReportService();
        $this->reportData = $this->service->getExcelData($this->event);
    }

    /**
     * Return array of sheets
     */
    public function sheets(): array
    {
        return [
            new EventSummarySheet($this->reportData['summary']),
            new ParticipantDetailsSheet($this->reportData['participants']),
        ];
    }
}

class EventSummarySheet implements FromCollection, WithTitle, WithStyles, ShouldAutoSize
{
    protected Collection $summaryData;

    public function __construct(Collection $summaryData)
    {
        $this->summaryData = $summaryData;
    }

    public function collection()
    {
        return $this->summaryData;
    }

    public function title(): string
    {
        return 'Event Summary';
    }

    public function styles(Worksheet $sheet)
    {
        $highestRow = $sheet->getHighestRow();

        // Style the headers
        $sheet->getStyle('A1:B1')->applyFromArray([
            'font' => [
                'bold' => true,
                'size' => 12,
                'color' => ['argb' => Color::COLOR_WHITE],
            ],
            'fill' => [
                'fillType' => Fill::FILL_SOLID,
                'startColor' => ['argb' => 'FF3B82F6'],
            ],
            'alignment' => [
                'horizontal' => Alignment::HORIZONTAL_CENTER,
            ],
        ]);

        // Style the statistics section header
        $sheet->getStyle('A9')->applyFromArray([
            'font' => [
                'bold' => true,
                'size' => 11,
                'color' => ['argb' => 'FF3B82F6'],
            ],
        ]);

        // Add borders to all data
        $sheet->getStyle('A1:B' . $highestRow)->applyFromArray([
            'borders' => [
                'allBorders' => [
                    'borderStyle' => Border::BORDER_THIN,
                    'color' => ['argb' => 'FFE5E7EB'],
                ],
            ],
        ]);

        // Bold important values (statistics values)
        $sheet->getStyle('B10:B14')->applyFromArray([
            'font' => [
                'bold' => true,
            ],
        ]);

        // Highlight attendance rate cell
        $attendanceRateRow = 14;
        $attendanceCell = 'B' . $attendanceRateRow;
        if ($sheet->getCell($attendanceCell)->getValue() !== null) {
            $attendanceValue = floatval(str_replace('%', '', $sheet->getCell($attendanceCell)->getValue()));
            $color = $attendanceValue >= 70 ? 'FF10B981' : ($attendanceValue >= 50 ? 'FFF59E0B' : 'FFEF4444');

            $sheet->getStyle($attendanceCell)->applyFromArray([
                'font' => [
                    'bold' => true,
                    'color' => ['argb' => $color],
                ],
            ]);
        }

        // Set column widths
        $sheet->getColumnDimension('A')->setWidth(20);
        $sheet->getColumnDimension('B')->setWidth(40);

        return [];
    }
}

class ParticipantDetailsSheet implements FromCollection, WithTitle, WithHeadings, WithMapping, WithStyles, ShouldAutoSize
{
    protected Collection $participants;
    protected int $rowNumber = 0;

    public function __construct(Collection $participants)
    {
        $this->participants = $participants;
    }

    public function collection()
    {
        return $this->participants;
    }

    public function map($participant): array
    {
        $this->rowNumber++;

        return [
            $this->rowNumber,
            $participant['name'],
            $participant['email'],
            $participant['phone'],
            $participant['registration_date'],
            $participant['attendance_status'],
            $participant['email_status'],
        ];
    }

    public function headings(): array
    {
        return [
            '#',
            'Name',
            'Email',
            'Phone',
            'Registration Date',
            'Attendance Status',
            'Email Status',
        ];
    }

    public function title(): string
    {
        return 'Participant Details';
    }

    public function styles(Worksheet $sheet)
    {
        $highestRow = $sheet->getHighestRow();

        // Style the header row
        $sheet->getStyle('A1:G1')->applyFromArray([
            'font' => [
                'bold' => true,
                'size' => 11,
                'color' => ['argb' => Color::COLOR_WHITE],
            ],
            'fill' => [
                'fillType' => Fill::FILL_SOLID,
                'startColor' => ['argb' => 'FF3B82F6'],
            ],
            'alignment' => [
                'horizontal' => Alignment::HORIZONTAL_CENTER,
                'vertical' => Alignment::VERTICAL_CENTER,
            ],
        ]);

        // Add borders to all data
        $sheet->getStyle('A1:G' . $highestRow)->applyFromArray([
            'borders' => [
                'allBorders' => [
                    'borderStyle' => Border::BORDER_THIN,
                    'color' => ['argb' => 'FFE5E7EB'],
                ],
            ],
        ]);

        // Color code attendance status
        for ($row = 2; $row <= $highestRow; $row++) {
            $status = $sheet->getCell('F' . $row)->getValue();

            if ($status === 'Attended') {
                $sheet->getStyle('F' . $row)->applyFromArray([
                    'font' => [
                        'color' => ['argb' => 'FF10B981'],
                        'bold' => true,
                    ],
                ]);
            } elseif ($status === 'Did Not Attend') {
                $sheet->getStyle('F' . $row)->applyFromArray([
                    'font' => [
                        'color' => ['argb' => 'FFEF4444'],
                        'bold' => true,
                    ],
                ]);
            } elseif ($status === 'Pending') {
                $sheet->getStyle('F' . $row)->applyFromArray([
                    'font' => [
                        'color' => ['argb' => 'FFF59E0B'],
                        'bold' => true,
                    ],
                ]);
            }
        }

        // Add alternating row colors for better readability
        for ($row = 2; $row <= $highestRow; $row++) {
            if ($row % 2 == 0) {
                $sheet->getStyle('A' . $row . ':G' . $row)->applyFromArray([
                    'fill' => [
                        'fillType' => Fill::FILL_SOLID,
                        'startColor' => ['argb' => 'FFF9FAFB'],
                    ],
                ]);
            }
        }

        // Center align specific columns
        $sheet->getStyle('A:A')->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
        $sheet->getStyle('F:F')->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
        $sheet->getStyle('G:G')->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);

        // Auto-size columns
        foreach (range('B', 'G') as $column) {
            $sheet->getColumnDimension($column)->setAutoSize(true);
        }

        return [];
    }
}