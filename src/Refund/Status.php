<?php

declare(strict_types=1);

namespace Stancer\Refund;

/**
 * List of a refund status.
 */
enum Status: string
{
    case AWAITING_APPROVAL = 'awaiting_approval';
    case FAILED = 'failed';
    case NOT_HONORED = 'not_honored';
    case PAYMENT_CANCELED = 'payment_canceled';
    case REFUND_SENT = 'refund_sent';
    case REFUNDED = 'refunded';
    case TO_REFUND = 'to_refund';
}
