<?php

declare(strict_types=1);

namespace Stancer\Dispute;

enum Status: string
{
    case ACCEPTED = 'accepted';
    case EVIDENCE_PENDING = 'evidence_pending';
    case EVIDENCE_SENT = 'evidence_sent';
    case EVIDENCE_VERIFICATION = 'evidence_verification';
    case LOST = 'lost';
    case NOT_CONTESTABLE = 'not_contestable';
    case OPEN = 'open';
    case OUT_OF_TIME = 'out_of_time';
    case WON = 'won';
}
