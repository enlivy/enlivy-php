<?php

declare(strict_types=1);

namespace Enlivy\Enums\Accounting;

use Enlivy\Enums\Concern\EnumValues;

enum ShortageVatReasons: string
{
    use EnumValues;

    case NO_BILL = 'no_bill';
    case BILL_STATES_NO_INPUT_TAX = 'bill_states_no_input_tax';
    case BILL_STATES_SEVERAL_RATES = 'bill_states_several_rates';
}
