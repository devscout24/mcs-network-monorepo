<?php

namespace App\Exceptions;

use Exception;

class PaymentException extends Exception
{
    protected ?string $stripeCode;
    protected ?string $paymentIntentId;

    public function __construct(string $message, int $code = 400, ?string $stripeCode = null, ?string $paymentIntentId = null)
    {
        parent::__construct($message, $code);
        $this->stripeCode = $stripeCode;
        $this->paymentIntentId = $paymentIntentId;
    }

    public function getStripeCode(): ?string
    {
        return $this->stripeCode;
    }

    public function getPaymentIntentId(): ?string
    {
        return $this->paymentIntentId;
    }
}
