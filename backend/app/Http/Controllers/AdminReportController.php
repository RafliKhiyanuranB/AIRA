<?php

namespace App\Http\Controllers;

use App\Models\PatientScheduleSelection;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\StreamedResponse;

class AdminReportController extends Controller
{
    public function globalStats(Request $request)
    {
        $validated = $request->validate([
            'from_date' => ['nullable', 'date'],
            'to_date' => ['nullable', 'date', 'after_or_equal:from_date'],
        ]);

        $from = $validated['from_date'] ?? now()->startOfMonth()->toDateString();
        $to = $validated['to_date'] ?? now()->endOfMonth()->toDateString();

        $baseQuery = PatientScheduleSelection::query()
            ->whereBetween('appointment_date', [$from, $to]);

        $totalVisits = (clone $baseQuery)->where('status', 'done')->count();

        $busiestPoli = (clone $baseQuery)
            ->selectRaw('doctor_schedules.poli_id, polis.name as poli_name, COUNT(*) as total')
            ->join('doctor_schedules', 'doctor_schedules.id', '=', 'patient_schedule_selections.doctor_schedule_id')
            ->join('polis', 'polis.id', '=', 'doctor_schedules.poli_id')
            ->groupBy('doctor_schedules.poli_id', 'polis.name')
            ->orderByDesc('total')
            ->limit(5)
            ->get();

        $dailyTrend = (clone $baseQuery)
            ->selectRaw('appointment_date, COUNT(*) as total')
            ->groupBy('appointment_date')
            ->orderBy('appointment_date')
            ->get();

        return response()->json([
            'message' => 'Statistik global berhasil diambil.',
            'data' => [
                'period' => ['from' => $from, 'to' => $to],
                'total_visits' => $totalVisits,
                'busiest_poli' => $busiestPoli,
                'daily_trend' => $dailyTrend,
            ],
        ]);
    }

    public function exportMonthly(Request $request)
    {
        $validated = $request->validate([
            'month' => ['nullable', 'integer', 'between:1,12'],
            'year' => ['nullable', 'integer', 'between:2000,2100'],
            'format' => ['nullable', 'string', 'in:csv,excel,pdf'],
        ]);

        $month = (int) ($validated['month'] ?? now()->month);
        $year = (int) ($validated['year'] ?? now()->year);
        $format = $validated['format'] ?? 'csv';
        $from = now()->setDate($year, $month, 1)->startOfDay();
        $to = (clone $from)->endOfMonth();
        $periodLabel = $from->translatedFormat('F Y');
        $baseFilename = 'laporan-antrean-'.$year.'-'.str_pad((string) $month, 2, '0', STR_PAD_LEFT);

        $rows = PatientScheduleSelection::query()
            ->with(['patient:id,name,nik', 'doctorSchedule.doctor:id,name', 'doctorSchedule.poli:id,name'])
            ->whereBetween('appointment_date', [$from->toDateString(), $to->toDateString()])
            ->orderBy('appointment_date')
            ->orderBy('doctor_schedule_id')
            ->orderBy('queue_estimate')
            ->get();

        return match ($format) {
            'pdf' => $this->exportPdf($rows, $periodLabel, $baseFilename),
            'excel' => $this->exportExcel($rows, $periodLabel, $baseFilename),
            default => $this->exportCsv($rows, $baseFilename),
        };
    }

    private function exportCsv($rows, string $baseFilename): StreamedResponse
    {
        return response()->streamDownload(function () use ($rows) {
            $handle = fopen('php://output', 'w');
            fputcsv($handle, ['Tanggal', 'Poli', 'Dokter', 'Pasien', 'NIK', 'No Antrean', 'Status', 'Channel']);

            foreach ($rows as $row) {
                fputcsv($handle, $this->rowToArray($row));
            }

            fclose($handle);
        }, $baseFilename.'.csv', [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }

    private function exportExcel($rows, string $periodLabel, string $baseFilename)
    {
        $html = view('reports.monthly-queue', [
            'rows' => $rows,
            'periodLabel' => $periodLabel,
            'generatedAt' => now()->format('d/m/Y H:i'),
        ])->render();

        return response($html, 200, [
            'Content-Type' => 'application/vnd.ms-excel; charset=UTF-8',
            'Content-Disposition' => 'attachment; filename="'.$baseFilename.'.xls"',
        ]);
    }

    private function exportPdf($rows, string $periodLabel, string $baseFilename)
    {
        $pdf = Pdf::loadView('reports.monthly-queue', [
            'rows' => $rows,
            'periodLabel' => $periodLabel,
            'generatedAt' => now()->format('d/m/Y H:i'),
        ])->setPaper('a4', 'landscape');

        return $pdf->download($baseFilename.'.pdf');
    }

    private function rowToArray(PatientScheduleSelection $row): array
    {
        $queueNumber = $row->queue_estimate
            ? 'A-'.str_pad((string) $row->queue_estimate, 3, '0', STR_PAD_LEFT)
            : '-';

        return [
            optional($row->appointment_date)->toDateString(),
            $row->doctorSchedule?->poli?->name,
            $row->doctorSchedule?->doctor?->name,
            $row->patient?->name,
            $row->patient?->nik,
            $queueNumber,
            $row->status,
            $row->registration_channel,
        ];
    }
}
