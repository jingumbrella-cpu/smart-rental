<?php

namespace App\Http\Controllers;

use App\Models\Building;
use App\Models\Contract;
use App\Models\Invoice;
use App\Models\MaintenanceTicket;
use App\Models\Payment;
use App\Models\Room;
use App\Models\Tenant;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(): View
    {
        $totalRooms = Room::count();
        $occupiedRooms = Room::where('status', 'occupied')->count();
        $availableRooms = Room::where('status', 'available')->count();
        $maintenanceRooms = Room::where('status', 'maintenance')->count();
        $occupancyRate = $totalRooms > 0 ? round(($occupiedRooms / $totalRooms) * 100, 1) : 0;

        $currentMonth = now()->format('Y-m');
        $monthlyRevenue = (float) Invoice::where('billing_month', $currentMonth)->sum('paid_amount');
        $monthlyExpected = (float) Invoice::where('billing_month', $currentMonth)->sum('total_amount');

        $stats = [
            'buildings' => Building::count(),
            'total_rooms' => $totalRooms,
            'occupied_rooms' => $occupiedRooms,
            'available_rooms' => $availableRooms,
            'maintenance_rooms' => $maintenanceRooms,
            'occupancy_rate' => $occupancyRate,
            'tenants' => Tenant::count(),
            'linked_tenants' => Tenant::whereNotNull('telegram_chat_id')->count(),
            'monthly_revenue' => $monthlyRevenue,
            'monthly_expected' => $monthlyExpected,
            'unpaid_invoices' => Invoice::whereIn('status', ['unpaid', 'partial', 'overdue'])->count(),
            'pending_payments' => Payment::where('status', 'pending')->count(),
            'open_tickets' => MaintenanceTicket::whereIn('status', ['open', 'in_progress'])->count(),
        ];

        $expiringContracts = Contract::with(['room.building', 'tenant'])
            ->expiringSoon(30)
            ->orderBy('end_date')
            ->limit(5)
            ->get();

        $recentInvoices = Invoice::with(['room.building', 'tenant'])
            ->latest()
            ->limit(6)
            ->get();

        $pendingTickets = MaintenanceTicket::with(['room.building', 'tenant'])
            ->whereIn('status', ['open', 'in_progress'])
            ->latest()
            ->limit(5)
            ->get();

        return view('dashboard', compact('stats', 'expiringContracts', 'recentInvoices', 'pendingTickets'));
    }
}
