<?php

/*
|--------------------------------------------------------------------------
| SETTLEMENT SERVICE - driver COD cash reconciliation
|--------------------------------------------------------------------------
| A driver collects Cash on Delivery at the doorstep. At end of day the
| admin "settles" that cash: every delivered COD parcel not yet in a batch
| is grouped into one settlement record, and the money is marked handed in.
*/

class SettlementService
{
    public static function openByDriver()
    {
        return DaoFactory::getDeliveryDao()->driversWithOpenCod();
    }

    public static function history($limit = 100)
    {
        return DaoFactory::getSettlementDao()->findAll($limit);
    }

    public static function totals()
    {
        return DaoFactory::getSettlementDao()->totals();
    }

    /**
     * Settle all unsettled, collected COD for one driver into one batch.
     */
    public static function settleDriver($driverId, $adminId, $note = '')
    {
        $driver = DaoFactory::getDriverDao()->findById($driverId);

        if (!$driver) {
            return ['success' => false, 'message' => 'Driver not found.'];
        }

        $open = DaoFactory::getDeliveryDao()->findUnsettledCod($driverId);

        if (count($open) === 0) {
            return ['success' => false, 'message' => 'Nothing to settle for this driver.'];
        }

        $expected = 0;
        $collected = 0;

        foreach ($open as $row) {
            $expected += (float) $row['cod_amount'];
            if ((int) $row['cod_collected'] === 1) {
                $collected += (float) $row['cod_amount'];
            }
        }

        $reference = 'STL-' . date('ymd-His') . '-' . strtoupper(bin2hex(random_bytes(2)));

        AppDB::getInstance()->transaction(function () use ($driverId, $reference, $open, $expected, $collected, $adminId, $note) {
            $settlementId = DaoFactory::getSettlementDao()->insert([
                'driver_id'       => $driverId,
                'reference'       => $reference,
                'parcel_count'    => count($open),
                'total_expected'  => $expected,
                'total_collected' => $collected,
                'settled_by'      => $adminId,
                'note'            => $note !== '' ? $note : null
            ]);

            DaoFactory::getDeliveryDao()->attachToSettlement($driverId, $settlementId);
        });

        NotificationService::notify(
            (int) $driver['user_id'],
            'COD settled',
            'Your collected COD of ' . money($collected) . ' (' . count($open) . ' parcels) has been reconciled. Ref ' . $reference . '.',
            'dashboard.php'
        );

        return [
            'success'   => true,
            'message'   => 'Settled ' . money($collected) . ' from ' . count($open) . ' parcels for ' . $driver['full_name'] . '.',
            'reference' => $reference
        ];
    }
}
