<?php

namespace App\Services;

use Stripe\Charge;
use Stripe\Stripe;

class PaymentService
{
    /**
     * Charge a card through Stripe using a token created by Stripe.js.
     *
     * Preserves the existing behaviour: a fixed USD 100.00 charge.
     *
     * @param  string|null  $token  The Stripe token submitted by the payment form.
     */
    public function chargeWithToken(?string $token, int $amountInDollars = 100, string $description = 'STM Jr.'): Charge
    {
        Stripe::setApiKey(env('STRIPE_SECRET'));

        return Charge::create([
            'amount' => $amountInDollars * 100,
            'currency' => 'usd',
            'source' => $token,
            'description' => $description,
        ]);
    }
}
