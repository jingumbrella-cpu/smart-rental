<?php

namespace App\Http\Controllers;

use App\Jobs\GenerateAndSendInvoiceJob;
use App\Models\Invoice;
use App\Models\Payment;
use App\Services\InvoicePdfService;
use App\Services\UtilityBillingService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\Response;

class InvoiceController extends Controller
{
    public function index(Request $request): View
    {
        $billingMonth = $request->string('month')->toString() ?: now()->format('Y-m');
        $query = Invoice::with(['room.building', 'tenant'])
            ->where('billing_month', $billingMonth);

        if ($request->filled('status')) {
            $query->where('status', $request->string('status'));
        }

        $invoices = $query->orderBy('invoice_no')->paginate(20)->withQueryString();

        $summary = [
            'count' => Invoice::where('billing_month', $billingMonth)->count(),
            'total_amount' => (float) Invoice::where('billing_month', $billingMonth)->sum('total_amount'),
            'paid_amount' => (float) Invoice::where('billing_month', $billingMonth)->sum('paid_amount'),
            'unpaid_count' => Invoice::where('billing_month', $billingMonth)->whereIn('status', ['unpaid', 'partial', 'overdue'])->count(),
            'avg_queue_ms' => round((float) Invoice::where('billing_month', $billingMonth)->whereNotNull('queue_dispatch_ms')->avg('queue_dispatch_ms')),
        ];

        return view('invoices.index', compact('invoices', 'billingMonth', 'summary'));
    }

    public function show(Invoice $invoice): View
    {
        $invoice->load(['room.building', 'tenant', 'contract', 'meterReading', 'payments.verifier']);

        return view('invoices.show', compact('invoice'));
    }

    public function generateBulk(Request $request, UtilityBillingService $billingService): RedirectResponse
    {
        $data = $request->validate([
            'billing_month' => ['required', 'date_format:Y-m'],
            'due_date' => ['nullable', 'date'],
        ]);

        $result = $billingService->generateBulkInvoices($data['billing_month'], $data['due_date'] ?? null);

        return redirect()->route('invoices.index', ['month' => $data['billing_month']])
            ->with('success', "បានគណនាវិក្កយបត្រខែ {$data['billing_month']}: បង្កើតថ្មី {$result['created']}, កែប្រែ {$result['updated']}, រំលង {$result['skipped']}។");
    }

    public function dispatchQueue(Request $request): RedirectResponse
    {
        $billingMonth = $request->input('billing_month', now()->format('Y-m'));
        $invoices = Invoice::where('billing_month', $billingMonth)->get();

        foreach ($invoices as $invoice) {
            GenerateAndSendInvoiceJob::dispatch($invoice);
        }

        return back()->with('success', "បានបញ្ជូនវិក្កយបត្រចំនួន {$invoices->count()} ទៅកាន់ Queue ដើម្បីផលិត PDF & ផ្ញើ Telegram។");
    }

    public function dispatchSingle(Invoice $invoice): RedirectResponse
    {
        GenerateAndSendInvoiceJob::dispatch($invoice);

        return back()->with('success', "បានបញ្ជូន {$invoice->invoice_no} ទៅកាន់ Queue រួចរាល់។");
    }

    public function downloadPdf(Invoice $invoice, InvoicePdfService $pdfService): Response
    {
        $invoice->load(['room.building', 'tenant', 'contract', 'meterReading']);

        if ($invoice->pdf_path && Storage::disk('public')->exists($invoice->pdf_path)) {
            return response()->download(
                Storage::disk('public')->path($invoice->pdf_path),
                "{$invoice->invoice_no}.pdf"
            );
        }

        return response($pdfService->render($invoice), 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => "attachment; filename=\"{$invoice->invoice_no}.pdf\"",
        ]);
    }

    public function markPaid(Request $request, Invoice $invoice): RedirectResponse
    {
        $balance = $invoice->balance_due;
        if ($balance <= 0) {
            return back()->with('error', 'វិក្កយបត្រនេះត្រូវបានទូទាត់គ្រប់ចំនួនរួចហើយ។');
        }

        $data = $request->validate([
            'amount' => ['required', 'numeric', 'min:0.01', "max:{$balance}"],
            'payment_method' => ['required', 'in:cash,khqr,bank_transfer'],
        ]);

        Payment::create([
            'invoice_id' => $invoice->id,
            'tenant_id' => $invoice->tenant_id,
            'amount' => $data['amount'],
            'payment_method' => $data['payment_method'],
            'payment_date' => now(),
            'status' => 'approved',
            'verified_by' => auth()->id(),
            'verified_at' => now(),
            'notes' => 'Recorded manually by admin/staff.',
        ]);

        $invoice->refreshPaymentStatus();

        return back()->with('success', 'បានកត់ត្រាការបង់ប្រាក់ដោយជោគជ័យ។');
    }
}
