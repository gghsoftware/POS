<?php

namespace App\Http\Controllers;

use App\Models\Invoice;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class InvoiceController extends Controller
{
    /**
     * Show the invoice details.
     *
     * @param  int  $invoiceId
     * @return \Illuminate\View\View
     */
    public function show($invoiceId)
    {
        // Retrieve the invoice along with related order and items
        $invoice = Invoice::with(['order', 'items', 'payments']) // Load the related order and items
                          ->findOrFail($invoiceId);

        // Ensure the invoice belongs to the authenticated user
        if ($invoice->order->customer_id != Auth::id()) {
            abort(403, 'Unauthorized action.');
        }

        // Return the view with the invoice details
        return view('customer.invoices.show', compact('invoice'));
    }

    /**
     * Generate a PDF download for the invoice.
     *
     * @param  int  $invoiceId
     * @return \Illuminate\Http\Response
     */
    public function download($invoiceId)
    {
        $invoice = Invoice::with(['order', 'items', 'payments'])
                          ->findOrFail($invoiceId);

        // Ensure the invoice belongs to the authenticated user
        if ($invoice->order->customer_id != Auth::id()) {
            abort(403, 'Unauthorized action.');
        }

        // Generate the PDF (using a package like dompdf)
        $pdf = \PDF::loadView('customer.invoices.pdf', compact('invoice'));
        
        // Return the PDF as a download
        return $pdf->download('invoice_' . $invoice->invoice_no . '.pdf');
    }
}
