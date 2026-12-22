<?php

/*
| Parcel model: canonical values and pricing rules for a shipment.
*/

class Parcel
{
    const STATUSES = ['pending', 'assigned', 'dispatched', 'in_transit', 'delivered', 'failed', 'cancelled', 'returned'];
    const PRIORITIES = ['normal', 'high', 'urgent'];

    // SLA: how long after booking a parcel is promised, by priority (hours).
    const SLA_HOURS = ['urgent' => 6, 'high' => 24, 'normal' => 48];

    // Cash on Delivery limits.
    const MAX_COD = 200000;

    // How many delivery attempts before a parcel is returned to origin (RTO).
    const DEFAULT_MAX_ATTEMPTS = 3;
    const PACKAGE_TYPES = [
        'document'   => 'Document',
        'small_box'  => 'Small box',
        'medium_box' => 'Medium box',
        'large_box'  => 'Large box',
        'fragile'    => 'Fragile item'
    ];

    const BASE_PRICE = ['document' => 180, 'small_box' => 250, 'medium_box' => 420, 'large_box' => 750, 'fragile' => 520];
    const PRICE_PER_KG = 35;
    const PRIORITY_SURCHARGE = ['normal' => 0, 'high' => 150, 'urgent' => 300];
    const MAX_WEIGHT_KG = 50;

    /**
     * Shipping cost in PKR: base + weight + priority + distance band.
     */
    public static function calculateCost($packageType, $weight, $priority, $distanceKm = 0)
    {
        $cost = self::BASE_PRICE[$packageType] ?? 250;
        $cost += round((float) $weight * self::PRICE_PER_KG);
        $cost += self::PRIORITY_SURCHARGE[$priority] ?? 0;
        $cost += round(max(0, $distanceKm - 5) * 12);

        return (float) $cost;
    }

    /**
     * Statuses a customer can still cancel from.
     */
    public static function isCancellable($status)
    {
        return $status === 'pending';
    }

    /** Promised delivery deadline from a booking time + priority SLA. */
    public static function promisedAt($priority, $fromTime = null)
    {
        $base = $fromTime ? strtotime($fromTime) : time();
        $hours = self::SLA_HOURS[$priority] ?? 48;

        return date('Y-m-d H:i:s', $base + $hours * 3600);
    }

    /** A 6-digit delivery confirmation code. */
    public static function generateOtp()
    {
        return str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT);
    }

    /**
     * SLA state for a parcel row: on_time, due_soon, overdue, or met/missed
     * once it is closed. Used for the "at risk" flags.
     */
    public static function slaState($parcel)
    {
        $promised = !empty($parcel['promised_at']) ? strtotime($parcel['promised_at']) : null;

        if (in_array($parcel['status'], ['delivered', 'returned'], true)) {
            $closed = !empty($parcel['delivered_at']) ? strtotime($parcel['delivered_at']) : null;
            if ($promised && $closed) {
                return $closed <= $promised ? 'met' : 'missed';
            }
            return 'met';
        }

        if (in_array($parcel['status'], ['cancelled', 'failed'], true) || !$promised) {
            return 'none';
        }

        $remaining = $promised - time();
        if ($remaining < 0) {
            return 'overdue';
        }
        if ($remaining < 3 * 3600) {
            return 'due_soon';
        }
        return 'on_time';
    }
}
