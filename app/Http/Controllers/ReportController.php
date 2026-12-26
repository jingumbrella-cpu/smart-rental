<?php

namespace App\Http\Controllers;

use App\Models\Building;
use App\Models\Contract;
use App\Models\Invoice;
use App\Models\MaintenanceTicket;
use App\Models\MeterReading;
use App\Models\Payment;
use App\Models\Room;
use App\Services\TelegramBotService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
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

    public function monthly(Request $request): View
    {
        $billingMonth = $request->string('month')->toString() ?: now()->format('Y-m');
        $buildingId = $request->filled('building_id') ? $request->integer('building_id') : null;

        $data = $this->buildMonthlyData($billingMonth, $buildingId);
        $buildings = Building::orderBy('code')->get();

        return view('reports.monthly', array_merge($data, compact('billingMonth', 'buildingId', 'buildings')));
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
            // UTF-8 BOM for proper Khmer display in Microsoft Excel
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
}
