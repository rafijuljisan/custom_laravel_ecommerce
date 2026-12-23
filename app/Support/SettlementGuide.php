<?php

namespace App\Support;

/** Turns a settlement error message into a "how to fix" instruction. */
class SettlementGuide
{
    /** Text found in the error => instruction. Specific entries come first. */
    private const FIXES = [
        'missing from this settlement'       => 'If it is a sale, press "Add parcel" and enter its consignment ID or order number. If it has 0 COD and is not a sale, press "Not a customer order" below.',
        'was not found in your orders'       => 'Find the order by the customer phone. Use "Link Steadfast parcel" on it, then import again. If COD is 0 and it is not a sale, ignore it in Payout Reconciliation.',
        'is not linked to any order'         => 'Open the matching order and use "Link Steadfast parcel". If COD is 0 and it is not a sale, ignore it in Payout Reconciliation.',
        'add it by hand'                     => 'Check the final status on Steadfast. Wait if it is not final, otherwise add the parcel with "Add parcel" and choose its outcome.',
        'Skipped:'                           => 'Fix or ignore each skipped parcel in Payout Reconciliation, then import again.',
        'unmatched or unsupported'           => 'Press Cancel, fix the listed parcels in Payout Reconciliation, then press Reconcile again.',
        'already on another settlement'      => 'Open the order and check that settlement. Reverse it only if it was entered by mistake.',
        'Already on a settlement'            => 'Remove those parcels, or reverse the earlier settlement if it was entered by mistake.',
        'already in this settlement'         => 'No need to add it again. Check the parcel list below.',
        'does not match the Steadfast'       => 'Compare the collected amounts and deductions with the Steadfast statement. Correct the wrong line, or import the payout again.',
        'account that received'              => 'Select the bank, bKash or cash account under "Received in account".',
        'closed'                             => 'Reopen the period in Finance → Periods, or change the payout date to an open period.',
        'is a direct delivery'               => 'Remove it here and settle it under Direct delivery.',
        'was booked with'                    => 'Remove it, or choose the courier it was booked with.',
        'enter the amount the courier'       => 'Type the collected amount. If nothing was delivered, set the outcome to Returned.',
        'no units left'                      => 'Remove this parcel. It was settled or returned before. Open the order to check.',
        'more "'                             => 'Lower the delivered quantity to what was sent.',
        'delivered quantity'                 => 'Lower the delivered quantity to what was sent.',
        'enter how many'                     => 'In the parcel\'s item box, type how many were delivered. Use 0 if it came back.',
        'partly delivered parcel'            => 'Enter fewer than the total sent, or change the outcome to Delivered or Returned.',
        'amounts cannot be negative'         => 'Change the negative amount to 0 or more.',
        'Choose an outcome'                  => 'Pick Delivered, Partly delivered or Returned for every parcel.',
        'listed twice'                       => 'Remove the repeated parcel with the × button.',
        'no longer exists'                   => 'Press Cancel and import the payout again.',
        'at least one parcel'                => 'Import a payout or use "Add parcel".',
        'No order matches'                   => 'Check the number. For a parcel booked on the Steadfast website, link it to its order first.',
        'No unpaid delivered parcels'        => 'Check the courier selected, or add parcels one by one.',
        'Enter the Steadfast payout ID'      => 'Copy the ID from the payout list, for example SFC-34101638.',
        'not paid yet'                       => 'Wait until Steadfast marks it paid, then import it.',
        'Rate limit'                         => 'Wait for the limit to reset, then try again.',
        'Could not load'                     => 'Check the payout ID and the Steadfast API keys in Settings, then try again.',
    ];

    public static function fix(string $message): string
    {
        foreach (self::FIXES as $needle => $fix) {
            if (mb_stripos($message, $needle) !== false) {
                return $fix;
            }
        }

        return 'Correct the item named above and try again. If it repeats, check storage/logs/laravel.log.';
    }
}
