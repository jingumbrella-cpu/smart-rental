<?php

namespace App\Http\Controllers;

use App\Models\Building;
use App\Models\Contract;
use App\Models\Invoice;
use App\Models\MaintenanceTicket;
use App\Models\MeterReading;
use App\Models\Payment;
use App\Models\Room;
use App\Services\ReportPdfService;
use App\Services\TelegramBotService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Carbon;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ReportController extends Controller
{
    public function daily(Request $request): View
    {
        $dateInput = $request->string('date')->toString() ?: now()->toDateString();
        $date = Carbon::parse($dateInput)->toDateString();
        $buildingId = $request->filled('building_id') ? $request->integer('building_id') : null;

        $data = $this->buildDailyData($date, $buildingId);
        $buildings = Building::orderBy('code')->get();

        return view('reports.daily', array_merge($data, compact('date', 'buildingId', 'buildings')));
    }

    public function exportDailyPdf(Request $request, ReportPdfService $pdfService): Response
    {
        $dateInput = $request->string('date')->toString() ?: now()->toDateString();
        $date = Carbon::parse($dateInput)->toDateString();
        $buildingId = $request->filled('building_id') ? $request->integer('building_id') : null;
        $building = $buildingId ? Building::find($buildingId) : null;

        $data = $this->buildDailyData($date, $buildingId);
        $pdfBytes = $pdfService->render(
            'reports.pdf.daily',
            array_merge($data, [
                'date' => $date,
                'building' => $building,
                'preparedBy' => $request->user()?->name ?? 'System',
            ]),
            "Daily Report {$date}"
        );

        return response($pdfBytes, 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => "attachment; filename=\"daily-report-{$date}.pdf\"",
        ]);
    }

    public function exportDailyCsv(Request $request): StreamedResponse
    {
        $dateInput = $request->string('date')->toString() ?: now()->toDateString();
        $date = Carbon::parse($dateInput)->toDateString();
        $buildingId = $request->filled('building_id') ? $request->integer('building_id') : null;

        $data = $this->buildDailyData($date, $buildingId);
        $filename = "daily-report-{$date}.csv";

        return response()->streamDownload(function () use ($date, $data) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF");

            $s = $data['summary'];
            fputcsv($out, ['Daily Report Date', $date]);
            fputcsv($out, ['Total Rooms', 'Occupied', 'Available', 'Maintenance', 'Payments Approved ($)', 'Pending Slips', 'Open Tickets']);
            fputcsv($out, [
                $s['total_rooms'],
                $s['occupied_rooms'],
                $s['available_rooms'],
                $s['maintenance_rooms'],
                number_format($s['payments_approved_total'], 2, '.', ''),
                $s['pending_slips_count'],
                $s['open_tickets_total'],
            ]);
            fputcsv($out, []);

            fputcsv($out, ['Section', 'Reference', 'Room', 'Tenant', 'Method / Status', 'Amount ($)', 'Date']);
            foreach ($data['checkIns'] as $c) {
                fputcsv($out, ['Check-In', $c->contract_no, $c->room?->full_label, $c->tenant?->full_name, $c->status, number_format((float) $c->monthly_rent, 2, '.', ''), optional($c->start_date)->format('Y-m-d')]);
            }
            foreach ($data['checkOuts'] as $c) {
                fputcsv($out, ['Check-Out', $c->contract_no, $c->room?->full_label, $c->tenant?->full_name, $c->status, number_format((float) $c->monthly_rent, 2, '.', ''), optional($c->end_date)->format('Y-m-d')]);
            }
            foreach ($data['paymentsToday'] as $p) {
                fputcsv($out, ['Payment', $p->invoice?->invoice_no, $p->invoice?->room?->full_label, $p->tenant?->full_name, strtoupper($p->payment_method) . ' / ' . $p->status, number_format((float) $p->amount, 2, '.', ''), optional($p->payment_date)->format('Y-m-d H:i')]);
            }
            foreach ($data['ticketsToday'] as $t) {
                fputcsv($out, ['Ticket', $t->ticket_no, $t->room?->full_label, $t->tenant?->full_name ?? '-', $t->priority . ' / ' . $t->status, '', optional($t->created_at)->format('Y-m-d H:i')]);
            }

            fclose($out);
        }, $filename, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    public function monthly(Request $request): View
    {
        $billingMonth = $request->string('month')->toString() ?: now()->format('Y-m');
        $buildingId = $request->filled('building_id') ? $request->integer('building_id') : null;

        $data = $this->buildMonthlyData($billingMonth, $buildingId);
        $buildings = Building::orderBy('code')->get();

        return view('reports.monthly', array_merge($data, compact('billingMonth', 'buildingId', 'buildings')));
    }

    public function exportMonthlyPdf(Request $request, ReportPdfService $pdfService): Response
    {
        $billingMonth = $request->string('month')->toString() ?: now()->format('Y-m');
        $buildingId = $request->filled('building_id') ? $request->integer('building_id') : null;
        $building = $buildingId ? Building::find($buildingId) : null;

        $data = $this->buildMonthlyData($billingMonth, $buildingId);
        $pdfBytes = $pdfService->render(
            'reports.pdf.monthly',
            array_merge($data, [
                'billingMonth' => $billingMonth,
                'building' => $building,
                'preparedBy' => $request->user()?->name ?? 'System',
            ]),
            "Monthly Report {$billingMonth}"
        );

        return response($pdfBytes, 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => "attachment; filename=\"monthly-report-{$billingMonth}.pdf\"",
        ]);
    }

    public function exportMonthlyCsv(Request $request): StreamedResponse
    {
        $billingMonth = $request->string('month')->toString() ?: now()->format('Y-m');
        $buildingId = $request->filled('building_id') ? $request->integer('building_id') : null;

        $invoices = Invoice::with(['room.building', 'tenant'])
            ->where('billing_month', $billingMonth)
            ->when($buildingId, fn ($q) => $q->whereHas('room', fn ($rq) => $rq->where('building_id', $buildingId)))
            ->orderBy('invoice_no')
            ->get();

        $filename = "monthly-report-{$billingMonth}.csv";

        return response()->streamDownload(function () use ($invoices) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF");

            fputcsv($out, [
                'Invoice No', 'Building', 'Room', 'Tenant', 'Billing Month',
                'Room Rent ($)', 'Electricity ($)', 'Water ($)', 'Extra Services ($)',
                'Total ($)', 'Paid ($)', 'Balance ($)', 'Status', 'Due Date',
            ]);

            foreach ($invoices as $inv) {
                fputcsv($out, [
                    $inv->invoice_no,
                    $inv->room?->building?->code ?? '',
                    $inv->room?->room_number ?? '',
                    $inv->tenant?->full_name ?? '',
                    $inv->billing_month,
                    number_format((float) $inv->room_rent, 2, '.', ''),
                    number_format((float) $inv->electricity_cost, 2, '.', ''),
                    number_format((float) $inv->water_cost, 2, '.', ''),
                    number_format((float) $inv->extra_services, 2, '.', ''),
                    number_format((float) $inv->total_amount, 2, '.', ''),
                    number_format((float) $inv->paid_amount, 2, '.', ''),
                    number_format((float) $inv->balance_due, 2, '.', ''),
                    $inv->status,
                    optional($inv->due_date)->format('Y-m-d'),
                ]);
            }

            fclose($out);
        }, $filename, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    public function yearly(Request $request): View
    {
        $year = $request->integer('year') ?: (int) now()->format('Y');
        $year = max(2020, min(2100, $year));
        $buildingId = $request->filled('building_id') ? $request->integer('building_id') : null;

        $data = $this->buildYearlyData($year, $buildingId);
        $buildings = Building::orderBy('code')->get();
        $years = range((int) now()->format('Y') + 1, 2024);

        return view('reports.yearly', array_merge($data, compact('year', 'buildingId', 'buildings', 'years')));
    }

    public function exportYearlyPdf(Request $request, ReportPdfService $pdfService): Response
    {
        $year = $request->integer('year') ?: (int) now()->format('Y');
        $year = max(2020, min(2100, $year));
        $buildingId = $request->filled('building_id') ? $request->integer('building_id') : null;
        $building = $buildingId ? Building::find($buildingId) : null;

        $data = $this->buildYearlyData($year, $buildingId);
        $pdfBytes = $pdfService->render(
            'reports.pdf.yearly',
            array_merge($data, [
                'year' => $year,
                'building' => $building,
                'preparedBy' => $request->user()?->name ?? 'System',
            ]),
            "Yearly Report {$year}"
        );

        return response($pdfBytes, 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => "attachment; filename=\"yearly-report-{$year}.pdf\"",
        ]);
    }

    public function exportYearlyCsv(Request $request): StreamedResponse
    {
        $year = $request->integer('year') ?: (int) now()->format('Y');
        $year = max(2020, min(2100, $year));
        $buildingId = $request->filled('building_id') ? $request->integer('building_id') : null;

        $data = $this->buildYearlyData($year, $buildingId);
        $filename = "yearly-report-{$year}.csv";

        return response()->streamDownload(function () use ($data, $year) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF");

            fputcsv($out, [
                'Month', 'Invoices', 'Room Rent ($)', 'Electricity ($)', 'Water ($)', 'Extra ($)',
                'Total Billed ($)', 'Collected ($)', 'Balance ($)', 'Collection Rate (%)',
                'Electricity (kWh)', 'Water (m3)', 'Check-Ins', 'Check-Outs', 'Tickets',
            ]);

            foreach ($data['months'] as $m) {
                fputcsv($out, [
                    $m['month'],
                    $m['invoice_count'],
                    number_format($m['room_rent'], 2, '.', ''),
                    number_format($m['electricity_cost'], 2, '.', ''),
                    number_format($m['water_cost'], 2, '.', ''),
                    number_format($m['extra_services'], 2, '.', ''),
                    number_format($m['total_billed'], 2, '.', ''),
                    number_format($m['total_paid'], 2, '.', ''),
                    number_format($m['total_balance'], 2, '.', ''),
                    number_format($m['collection_rate'], 1, '.', ''),
                    number_format($m['electricity_usage'], 1, '.', ''),
                    number_format($m['water_usage'], 1, '.', ''),
                    $m['check_ins'],
                    $m['check_outs'],
                    $m['tickets_count'],
                ]);
            }

            $s = $data['summary'];
            fputcsv($out, [
                "TOTAL {$year}",
                $s['invoice_count'],
                number_format($s['room_rent'], 2, '.', ''),
                number_format($s['electricity_cost'], 2, '.', ''),
                number_format($s['water_cost'], 2, '.', ''),
                number_format($s['extra_services'], 2, '.', ''),
                number_format($s['total_billed'], 2, '.', ''),
                number_format($s['total_paid'], 2, '.', ''),
                number_format($s['total_balance'], 2, '.', ''),
                number_format($s['collection_rate'], 1, '.', ''),
                number_format($s['electricity_usage'], 1, '.', ''),
                number_format($s['water_usage'], 1, '.', ''),
                $s['check_ins'],
                $s['check_outs'],
                $s['tickets_total'],
            ]);

            fclose($out);
        }, $filename, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    public function sendDailyTelegram(Request $request, TelegramBotService $bot): RedirectResponse
    {
        $dateInput = $request->string('date')->toString() ?: now()->toDateString();
        $date = Carbon::parse($dateInput)->toDateString();
        $buildingId = $request->filled('building_id') ? $request->integer('building_id') : null;

        if (! $bot->isConfigured() || ! config('rental.telegram.admin_chat_id')) {
            return back()->with('error', 'សូមកំណត់ TELEGRAM_BOT_TOKEN និង TELEGRAM_ADMIN_CHAT_ID ក្នុង .env ជាមុន។');
        }

        $d = $this->buildDailyData($date, $buildingId);
        $s = $d['summary'];

        $msg = "📊 <b>របាយការណ៍ប្រចាំថ្ងៃ ({$date})</b>\n"
            . "────────────────────\n"
            . "🏠 បន្ទប់: <b>{$s['total_rooms']}</b> (ជួល: {$s['occupied_rooms']} | ទំនេរ: {$s['available_rooms']} | ជួសជុល: {$s['maintenance_rooms']})\n"
            . "🟢 ចូលជួលថ្មី (Check-in): <b>{$d['checkIns']->count()}</b>\n"
            . "🔴 ចាកចេញ (Check-out): <b>{$d['checkOuts']->count()}</b>\n"
            . "💵 ចំណូលអនុម័តថ្ងៃនេះ: <b>\$" . number_format($s['payments_approved_total'], 2) . "</b>\n"
            . "⏳ Slip រង់ចាំអនុម័ត: <b>{$s['pending_slips_count']}</b>\n"
            . "🛠️ សំណើជួសជុលថ្មីថ្ងៃនេះ: <b>{$d['ticketsToday']->count()}</b> (កំពុងបើកសរុប: {$s['open_tickets_total']})";

        $sent = $bot->notifyAdmin($msg);

        return $sent
            ? back()->with('success', 'បានផ្ញើរបាយការណ៍ប្រចាំថ្ងៃទៅ Telegram Admin រួចរាល់!')
            : back()->with('error', 'មិនអាចផ្ញើទៅ Telegram បានទេ។ សូមពិនិត្យ Chat ID និង Bot Token។');
    }

    /**
     * @return array<string, mixed>
     */
    protected function buildDailyData(string $date, ?int $buildingId): array
    {
        $roomQuery = Room::query()->when($buildingId, fn ($q) => $q->where('building_id', $buildingId));

        $checkIns = Contract::with(['room.building', 'tenant'])
            ->when($buildingId, fn ($q) => $q->whereHas('room', fn ($rq) => $rq->where('building_id', $buildingId)))
            ->where(function ($q) use ($date) {
                $q->whereDate('start_date', $date)
                    ->orWhereDate('created_at', $date);
            })
            ->latest()
            ->get();

        $checkOuts = Contract::with(['room.building', 'tenant'])
            ->when($buildingId, fn ($q) => $q->whereHas('room', fn ($rq) => $rq->where('building_id', $buildingId)))
            ->whereIn('status', ['terminated', 'expired'])
            ->where(function ($q) use ($date) {
                $q->whereDate('updated_at', $date)
                    ->orWhereDate('end_date', $date);
            })
            ->latest()
            ->get();

        $paymentsToday = Payment::with(['invoice.room.building', 'tenant', 'verifier'])
            ->when($buildingId, fn ($q) => $q->whereHas('invoice.room', fn ($rq) => $rq->where('building_id', $buildingId)))
            ->whereDate('payment_date', $date)
            ->latest()
            ->get();

        $ticketsToday = MaintenanceTicket::with(['room.building', 'tenant'])
            ->when($buildingId, fn ($q) => $q->whereHas('room', fn ($rq) => $rq->where('building_id', $buildingId)))
            ->whereDate('created_at', $date)
            ->latest()
            ->get();

        $summary = [
            'total_rooms' => (clone $roomQuery)->count(),
            'occupied_rooms' => (clone $roomQuery)->where('status', 'occupied')->count(),
            'available_rooms' => (clone $roomQuery)->where('status', 'available')->count(),
            'maintenance_rooms' => (clone $roomQuery)->where('status', 'maintenance')->count(),
            'payments_approved_total' => (float) $paymentsToday->where('status', 'approved')->sum('amount'),
            'pending_slips_count' => Payment::when($buildingId, fn ($q) => $q->whereHas('invoice.room', fn ($rq) => $rq->where('building_id', $buildingId)))
                ->where('status', 'pending')->count(),
            'open_tickets_total' => MaintenanceTicket::when($buildingId, fn ($q) => $q->whereHas('room', fn ($rq) => $rq->where('building_id', $buildingId)))
                ->whereIn('status', ['open', 'in_progress'])->count(),
        ];

        return compact('summary', 'checkIns', 'checkOuts', 'paymentsToday', 'ticketsToday');
    }

    /**
     * @return array<string, mixed>
     */
    protected function buildMonthlyData(string $billingMonth, ?int $buildingId): array
    {
        $monthStart = Carbon::createFromFormat('Y-m', $billingMonth)->startOfMonth();
        $monthEnd = $monthStart->copy()->endOfMonth();

        $invoices = Invoice::with(['room.building', 'tenant'])
            ->where('billing_month', $billingMonth)
            ->when($buildingId, fn ($q) => $q->whereHas('room', fn ($rq) => $rq->where('building_id', $buildingId)))
            ->orderBy('invoice_no')
            ->get();

        $totalBilled = (float) $invoices->sum('total_amount');
        $totalPaid = (float) $invoices->sum('paid_amount');
        $totalBalance = max(0, round($totalBilled - $totalPaid, 2));
        $collectionRate = $totalBilled > 0 ? round(($totalPaid / $totalBilled) * 100, 1) : 0.0;

        $readings = MeterReading::where('billing_month', $billingMonth)
            ->when($buildingId, fn ($q) => $q->whereHas('room', fn ($rq) => $rq->where('building_id', $buildingId)));

        $checkInsCount = Contract::when($buildingId, fn ($q) => $q->whereHas('room', fn ($rq) => $rq->where('building_id', $buildingId)))
            ->whereBetween('start_date', [$monthStart->toDateString(), $monthEnd->toDateString()])
            ->count();

        $checkOutsCount = Contract::when($buildingId, fn ($q) => $q->whereHas('room', fn ($rq) => $rq->where('building_id', $buildingId)))
            ->whereIn('status', ['terminated', 'expired'])
            ->whereBetween('updated_at', [$monthStart, $monthEnd])
            ->count();

        $expiringSoon = Contract::with(['room.building', 'tenant'])
            ->when($buildingId, fn ($q) => $q->whereHas('room', fn ($rq) => $rq->where('building_id', $buildingId)))
            ->expiringSoon(30)
            ->orderBy('end_date')
            ->get();

        $ticketsQuery = MaintenanceTicket::when($buildingId, fn ($q) => $q->whereHas('room', fn ($rq) => $rq->where('building_id', $buildingId)))
            ->whereBetween('created_at', [$monthStart, $monthEnd]);

        $summary = [
            'invoice_count' => $invoices->count(),
            'room_rent' => (float) $invoices->sum('room_rent'),
            'electricity_cost' => (float) $invoices->sum('electricity_cost'),
            'water_cost' => (float) $invoices->sum('water_cost'),
            'extra_services' => (float) $invoices->sum('extra_services'),
            'total_billed' => $totalBilled,
            'total_paid' => $totalPaid,
            'total_balance' => $totalBalance,
            'collection_rate' => $collectionRate,
            'electricity_usage' => (float) (clone $readings)->sum('electricity_usage'),
            'water_usage' => (float) (clone $readings)->sum('water_usage'),
            'check_ins' => $checkInsCount,
            'check_outs' => $checkOutsCount,
            'tickets_open' => (clone $ticketsQuery)->where('status', 'open')->count(),
            'tickets_in_progress' => (clone $ticketsQuery)->where('status', 'in_progress')->count(),
            'tickets_resolved' => (clone $ticketsQuery)->where('status', 'resolved')->count(),
        ];

        $unpaidInvoices = $invoices->whereIn('status', ['unpaid', 'partial', 'overdue'])->values();

        return compact('summary', 'invoices', 'unpaidInvoices', 'expiringSoon');
    }

    /**
     * @return array<string, mixed>
     */
    protected function buildYearlyData(int $year, ?int $buildingId): array
    {
        $months = [];
        $totals = [
            'invoice_count' => 0,
            'room_rent' => 0.0,
            'electricity_cost' => 0.0,
            'water_cost' => 0.0,
            'extra_services' => 0.0,
            'total_billed' => 0.0,
            'total_paid' => 0.0,
            'total_balance' => 0.0,
            'collection_rate' => 0.0,
            'electricity_usage' => 0.0,
            'water_usage' => 0.0,
            'check_ins' => 0,
            'check_outs' => 0,
            'tickets_total' => 0,
            'tickets_resolved' => 0,
        ];

        for ($m = 1; $m <= 12; $m++) {
            $monthStr = sprintf('%04d-%02d', $year, $m);
            $md = $this->buildMonthlyData($monthStr, $buildingId);
            $ms = $md['summary'];
            $ticketsCount = $ms['tickets_open'] + $ms['tickets_in_progress'] + $ms['tickets_resolved'];

            $months[] = [
                'month' => $monthStr,
                'label' => Carbon::createFromDate($year, $m, 1)->format('M Y'),
                'invoice_count' => $ms['invoice_count'],
                'room_rent' => $ms['room_rent'],
                'electricity_cost' => $ms['electricity_cost'],
                'water_cost' => $ms['water_cost'],
                'extra_services' => $ms['extra_services'],
                'total_billed' => $ms['total_billed'],
                'total_paid' => $ms['total_paid'],
                'total_balance' => $ms['total_balance'],
                'collection_rate' => $ms['collection_rate'],
                'electricity_usage' => $ms['electricity_usage'],
                'water_usage' => $ms['water_usage'],
                'check_ins' => $ms['check_ins'],
                'check_outs' => $ms['check_outs'],
                'tickets_count' => $ticketsCount,
                'tickets_resolved' => $ms['tickets_resolved'],
            ];

            $totals['invoice_count'] += $ms['invoice_count'];
            $totals['room_rent'] += $ms['room_rent'];
            $totals['electricity_cost'] += $ms['electricity_cost'];
            $totals['water_cost'] += $ms['water_cost'];
            $totals['extra_services'] += $ms['extra_services'];
            $totals['total_billed'] += $ms['total_billed'];
            $totals['total_paid'] += $ms['total_paid'];
            $totals['total_balance'] += $ms['total_balance'];
            $totals['electricity_usage'] += $ms['electricity_usage'];
            $totals['water_usage'] += $ms['water_usage'];
            $totals['check_ins'] += $ms['check_ins'];
            $totals['check_outs'] += $ms['check_outs'];
            $totals['tickets_total'] += $ticketsCount;
            $totals['tickets_resolved'] += $ms['tickets_resolved'];
        }

        $totals['collection_rate'] = $totals['total_billed'] > 0
            ? round(($totals['total_paid'] / $totals['total_billed']) * 100, 1)
            : 0.0;

        $roomQuery = Room::query()->when($buildingId, fn ($q) => $q->where('building_id', $buildingId));
        $roomStats = [
            'total_rooms' => (clone $roomQuery)->count(),
            'occupied_rooms' => (clone $roomQuery)->where('status', 'occupied')->count(),
            'available_rooms' => (clone $roomQuery)->where('status', 'available')->count(),
        ];

        return [
            'summary' => $totals,
            'months' => $months,
            'roomStats' => $roomStats,
        ];
    }
}
