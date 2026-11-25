<?php

namespace App\Http\Controllers;

use App\Services\PaymentService;
use Illuminate\Http\Request;

class StripePaymentController extends Controller
{
    public function __construct(protected PaymentService $paymentService) {}

    /**
     * success response method.
     *
     * @return \Illuminate\Http\Response
     */
    public function stripe()
    {
        return view('stripe');
    }

    /**
     * success response method.
     *
     * @return \Illuminate\Http\Response
     */
    public function stripePost(Request $request)
    {
        $this->paymentService->chargeWithToken($request->stripeToken);

        session()->flash('success', 'Your Payment was successful!');

        return redirect(route('packages'));
    }
}
