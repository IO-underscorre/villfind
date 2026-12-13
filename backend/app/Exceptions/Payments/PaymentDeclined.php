<?php

namespace App\Exceptions\Payments;

use RuntimeException;

/**
 * Braintree refused the payment: nothing was charged and nothing recorded.
 * The message is Braintree's, meant for the customer ("Card declined").
 */
class PaymentDeclined extends RuntimeException {}
