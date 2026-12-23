<?php

namespace Modules\Payments\Enums;

enum PaymentState
{
    /** The customer is on the payment page, or left it without paying. */
    case Open;

    /** Sent, but the bank has not answered. Some bank payments take days. */
    case Processing;

    case Paid;

    /** Refused, or not paid in time. It can no longer be paid. */
    case Failed;

    /** Stripe does not know it, which happens after a key from another account is saved. */
    case Unknown;
}
