<?php

/*
|--------------------------------------------------------------------------
| ANALYTICS SERVICE - numbers for dashboards and reports
|--------------------------------------------------------------------------
*/

class AnalyticsService
{
    public static function getOverview()
    {
        $parcelCounts = DaoFactory::getParcelDao()->countByStatus();
        $total = array_sum($parcelCounts);
        $closed = $parcelCounts['delivered'] + $parcelCounts['failed'];

        return [
            'parcels'        => $parcelCounts,
            'total_parcels'  => $total,
            'active_parcels' => $parcelCounts['assigned'] + $parcelCounts['dispatched'] + $parcelCounts['in_transit'],
            'success_rate'   => $closed > 0 ? round(($parcelCounts['delivered'] / $closed) * 100) : 0,
            'users'          => DaoFactory::getUserDao()->countByRole(),
            'drivers'        => DaoFactory::getDriverDao()->countByAvailability(),
            'vehicles'       => DaoFactory::getVehicleDao()->countByStatus(),
            'routes'         => DaoFactory::getRouteDao()->countByStatus(),
            'revenue'        => DaoFactory::getParcelDao()->revenueTotals(),
            'pings_today'    => DaoFactory::getDriverLocationDao()->countToday(),
            'sla'            => DaoFactory::getParcelDao()->slaSummary(),
            'cod'            => DaoFactory::getParcelDao()->codSummary()
        ];
    }

    /** On-time delivery rate from SLA data (delivered within promised time). */
    public static function onTimeRate()
    {
        $sla = DaoFactory::getParcelDao()->slaSummary();
        $onTime = (int) ($sla['on_time'] ?? 0);
        $late = (int) ($sla['late'] ?? 0);
        $total = $onTime + $late;

        return $total > 0 ? round(($onTime / $total) * 100) : 0;
    }

    public static function getSlaRisk($limit = 20)
    {
        return DaoFactory::getParcelDao()->findSlaRisk($limit);
    }

    /**
     * Last N days as labels + counts, zero-filled.
     */
    public static function getDailySeries($days = 14)
    {
        $rows = DaoFactory::getParcelDao()->countByDay($days);
        $byDay = [];

        foreach ($rows as $row) {
            $byDay[$row['day']] = $row;
        }

        $labels = [];
        $counts = [];
        $revenue = [];

        for ($offset = $days - 1; $offset >= 0; $offset--) {
            $day = date('Y-m-d', strtotime('-' . $offset . ' day'));
            $labels[] = date('d M', strtotime($day));
            $counts[] = isset($byDay[$day]) ? (int) $byDay[$day]['total'] : 0;
            $revenue[] = isset($byDay[$day]) ? (float) $byDay[$day]['revenue'] : 0;
        }

        return ['labels' => $labels, 'counts' => $counts, 'revenue' => $revenue];
    }

    public static function getAlgorithmStats()
    {
        return DaoFactory::getRouteDao()->algorithmStats();
    }

    public static function getDriverPerformance()
    {
        return DaoFactory::getDeliveryDao()->driverPerformance();
    }

    public static function getTopDestinations()
    {
        return DaoFactory::getParcelDao()->topDestinations();
    }

    public static function getRecentActivity($limit = 8)
    {
        return DaoFactory::getParcelEventDao()->findRecent($limit);
    }
}
