<?php

namespace Modules\Payments\Exceptions;

use RuntimeException;

/** Stripe cannot tell which sales tax applies at the customer's address. */
class UnknownTaxLocation extends RuntimeException {}
