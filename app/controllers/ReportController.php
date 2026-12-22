<?php

/*
|--------------------------------------------------------------------------
| REPORT CONTROLLER (admin) - CSV exports and COD settlement
|--------------------------------------------------------------------------
*/

class ReportController
{
    /** GET reports/parcels - stream a parcels CSV (honours filters). */
    public static function apiParcels($user, $input)
    {
        ReportService::exportParcels(null, trim((string) ($input['search'] ?? '')), (string) ($input['status'] ?? ''));
        exit;
    }

    /** GET reports/settlements - stream the COD settlement CSV. */
    public static function apiSettlements($user, $input)
    {
        ReportService::exportSettlements();
        exit;
    }

    /** POST reports/settle - settle a driver's collected COD into one batch. */
    public static function apiSettle($user, $input)
    {
        return SettlementService::settleDriver(
            (int) ($input['driver_id'] ?? 0),
            (int) $user['id'],
            trim((string) ($input['note'] ?? ''))
        );
    }
}
