<?php

namespace App\Http\Controllers;

use App\Models\PaymentMethod;
use Illuminate\Http\Request;

class PaymentMethodController extends Controller
{
    /**
     * Show list of payment methods + add form.
     */
    public function index()
    {
        $methods = PaymentMethod::orderBy('name')->get();

        return view('finance.payment-methods', [
            'methods' => $methods,
        ]);
    }

    /**
     * Store a new payment method.
     */
    public function store(Request $request)
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255', 'unique:payment_methods,name'],
        ]);

        PaymentMethod::create($data);

        return redirect()
            ->route('finance.payment-methods.index')
            ->with('status', 'Payment method added successfully.');
    }

    /**
     * Update an existing payment method.
     */
    public function update(Request $request, PaymentMethod $paymentMethod)
    {
        $data = $request->validate([
            'name' => [
                'required',
                'string',
                'max:255',
                'unique:payment_methods,name,' . $paymentMethod->id,
            ],
        ]);

        $paymentMethod->update($data);

        return redirect()
            ->route('finance.payment-methods.index')
            ->with('status', 'Payment method updated successfully.');
    }

    /**
     * Delete a payment method.
     */
    public function destroy(PaymentMethod $paymentMethod)
    {
        $paymentMethod->delete();

        return redirect()
            ->route('finance.payment-methods.index')
            ->with('status', 'Payment method deleted.');
    }
}
