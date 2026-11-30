<?php

namespace App\Payments;

use RuntimeException;

/** The store has no payment method ready, or the provider refused the request. */
class PaymentUnavailable extends RuntimeException {}
