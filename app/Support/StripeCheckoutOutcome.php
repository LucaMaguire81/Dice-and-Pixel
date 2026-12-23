<?php

namespace App\Support;

enum StripeCheckoutOutcome
{
    case Recorded;
    case AlreadyRecorded;
    case RefundRequested;
}
