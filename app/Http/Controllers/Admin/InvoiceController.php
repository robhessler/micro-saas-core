<?php

namespace App\Http\Controllers\Admin;

use App\Billing\Billing;
use App\Billing\InvoiceStatus;
use App\Http\Controllers\Controller;
use App\Models\Invoice;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class InvoiceController extends Controller
{
    public function index(Request $request): View
    {
        $status = $request->string('status', 'open')->toString();

        $invoices = Invoice::query()
            ->with('organization')
            ->when($status === 'overdue', fn ($q) => $q->open()->where('due_at', '<', now()))
            ->when(in_array($status, ['open', 'paid', 'void'], true), fn ($q) => $q->where('status', $status))
            ->latest('id')
            ->paginate(50)
            ->withQueryString();

        return view('admin.invoices.index', ['invoices' => $invoices, 'status' => $status]);
    }

    public function markPaid(Request $request, Invoice $invoice, Billing $billing): RedirectResponse
    {
        $data = $request->validate(['reference' => ['nullable', 'string', 'max:255']]);
        abort_unless($invoice->status === InvoiceStatus::Open, 422, 'Only open invoices can be marked paid.');

        $billing->markPaid($invoice, $data['reference'] ?? null);

        return back()->with('status', "Invoice {$invoice->number} marked paid.");
    }

    public function void(Invoice $invoice, Billing $billing): RedirectResponse
    {
        abort_unless($invoice->status === InvoiceStatus::Open, 422, 'Only open invoices can be voided.');

        $billing->void($invoice);

        return back()->with('status', "Invoice {$invoice->number} voided.");
    }

    public function show(Invoice $invoice): View
    {
        return view('billing.invoice', ['invoice' => $invoice->load('items'), 'backUrl' => route('admin.invoices.index')]);
    }
}
