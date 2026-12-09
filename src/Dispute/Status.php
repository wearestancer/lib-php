<?php

declare(strict_types=1);

namespace Stancer\Dispute;

enum Status: string
{
    case OPEN = 'open';
    case EVIDENCE_PENDING = 'evidence_pending';
    case EVIDENCE_SENT = 'evidence_sent';
    case EVIDENCE_VERIFICATION = 'evidence_verification';
    case ACCEPTED = 'accepted';
    case WON = 'won';
    case LOST = 'lost';
    case OUT_OF_TIME = 'out_of_time';
    case NOT_CONTESTABLE = 'not_contestable';
}
