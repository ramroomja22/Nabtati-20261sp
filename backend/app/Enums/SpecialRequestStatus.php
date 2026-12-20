<?php

namespace App\Enums;

enum SpecialRequestStatus: string
{
    case Submitted = 'submitted';
    case Rejected = 'rejected';
    case QuotationSent = 'quotation_sent';
    case QuotationAccepted = 'quotation_accepted';
    case Scheduled = 'scheduled';
    case Completed = 'completed';
}
