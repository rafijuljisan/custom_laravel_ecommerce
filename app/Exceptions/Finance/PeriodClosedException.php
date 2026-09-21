<?php

namespace App\Exceptions\Finance;

use App\Models\Finance\FinancialPeriod;
use DomainException;

class PeriodClosedException extends DomainException
{
    public function __construct(public readonly FinancialPeriod $period)
    {
        parent::__construct(
            "The period \"{$period->name}\" is closed. Post an adjustment dated in an open period instead."
        );
    }
}
