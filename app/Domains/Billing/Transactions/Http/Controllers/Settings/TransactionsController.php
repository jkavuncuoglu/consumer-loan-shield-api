<?php

namespace App\Domains\Billing\Transactions\Http\Controllers\Settings;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Inertia\Response;

class TransactionsController extends Controller
{
    public function index(Request $request): Response
    {
        $user = $request->user();

        $hasStripe = method_exists($user, 'hasStripeId') ? $user->hasStripeId() : false;

        $invoices = collect();
        if ($hasStripe && method_exists($user, 'invoices')) {
            $invoices = $user->invoices()->map(function ($invoice) {
                /** @var \Laravel\Cashier\Invoice $invoice */
                $si = $invoice->asStripeInvoice();
                return [
                    'id' => $si->id,
                    'number' => $si->number,
                    'date' => optional($invoice->date())->toDateString(),
                    'total' => $invoice->total(),
                    'status' => $si->status,
                    'hosted_invoice_url' => $si->hosted_invoice_url,
                    'invoice_pdf' => $si->invoice_pdf,
                ];
            })->values();
        }

        return Inertia::render('application/settings/Transactions', [
            'has_stripe' => $hasStripe,
            'invoices' => $invoices,
        ]);
    }

    public function downloadInvoice(Request $request, string $invoice): \Symfony\Component\HttpFoundation\Response
    {
        $user = $request->user();
        // Cashier will throw if invoice not found or user not billable
        return $user->downloadInvoice($invoice, [
            'vendor' => config('app.name'),
            'product' => 'Subscription',
        ]);
    }
}
