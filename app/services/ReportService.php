<?php

/*
|--------------------------------------------------------------------------
| REPORT SERVICE - CSV export and bulk CSV import
|--------------------------------------------------------------------------
*/

class ReportService
{
    /* |---- EXPORT ----| */

    /**
     * Stream a parcels CSV to the browser and exit. Honours list filters.
     */
    public static function exportParcels($customerId, $search, $status)
    {
        $rows = DaoFactory::getParcelDao()->findForExport($customerId, $search, $status);

        $header = [
            'Tracking', 'Status', 'Customer', 'Sender', 'Receiver', 'Receiver phone',
            'Pickup', 'Destination', 'Package', 'Weight (kg)', 'Priority',
            'Shipping (Rs)', 'COD (Rs)', 'COD collected', 'Promised at', 'Delivered at', 'Attempts', 'Created at'
        ];

        self::streamCsv('navix-parcels-' . date('Ymd-His') . '.csv', $header, $rows, function ($p) {
            return [
                $p['tracking_number'],
                $p['status'],
                $p['customer_name'] ?? '',
                $p['sender_name'],
                $p['receiver_name'],
                $p['receiver_phone'],
                $p['pickup_hub_name'] ?? '',
                $p['delivery_hub_name'] ?? '',
                Parcel::PACKAGE_TYPES[$p['package_type']] ?? $p['package_type'],
                $p['weight'],
                $p['priority'],
                $p['shipping_cost'],
                $p['cod_amount'],
                ((int) $p['cod_collected'] === 1 ? 'yes' : 'no'),
                $p['promised_at'] ?? '',
                $p['delivered_at'] ?? '',
                $p['attempt_count'],
                $p['created_at']
            ];
        });
    }

    public static function exportSettlements()
    {
        $rows = DaoFactory::getSettlementDao()->findAll(5000);
        $header = ['Reference', 'Driver', 'Parcels', 'Expected (Rs)', 'Collected (Rs)', 'Settled by', 'Date'];

        self::streamCsv('navix-cod-settlements-' . date('Ymd-His') . '.csv', $header, $rows, function ($s) {
            return [
                $s['reference'], $s['driver_name'], $s['parcel_count'],
                $s['total_expected'], $s['total_collected'],
                $s['settled_by_name'] ?? '', $s['created_at']
            ];
        });
    }

    private static function streamCsv($filename, $header, $rows, callable $mapRow)
    {
        header('Content-Type: text/csv; charset=utf-8');
        header('Content-Disposition: attachment; filename="' . $filename . '"');

        $out = fopen('php://output', 'w');
        fputcsv($out, $header);

        foreach ($rows as $row) {
            fputcsv($out, $mapRow($row));
        }

        fclose($out);
        exit;
    }

    /* |---- IMPORT ----| */

    /**
     * Bulk-create parcels from an uploaded CSV for one customer.
     * Expected columns (header row, case-insensitive):
     *   sender_name, sender_phone, sender_address, pickup_hub_id,
     *   receiver_name, receiver_phone, receiver_address, delivery_hub_id,
     *   package_type, weight, priority, cod_amount, description
     */
    public static function importParcels($customerId, $fileTmpPath)
    {
        if (!is_uploaded_file($fileTmpPath) && !is_readable($fileTmpPath)) {
            return ['success' => false, 'message' => 'No readable file was uploaded.'];
        }

        $handle = fopen($fileTmpPath, 'r');
        if (!$handle) {
            return ['success' => false, 'message' => 'Could not read the file.'];
        }

        $header = fgetcsv($handle);
        if (!$header) {
            fclose($handle);
            return ['success' => false, 'message' => 'The file is empty.'];
        }

        $map = [];
        foreach ($header as $index => $name) {
            $map[strtolower(trim((string) $name))] = $index;
        }

        $required = ['sender_name', 'sender_address', 'pickup_hub_id', 'receiver_name', 'receiver_address', 'delivery_hub_id', 'package_type', 'weight', 'priority'];
        foreach ($required as $col) {
            if (!isset($map[$col])) {
                fclose($handle);
                return ['success' => false, 'message' => 'Missing required column: ' . $col];
            }
        }

        $created = 0;
        $failed = 0;
        $errors = [];
        $line = 1;

        $get = function ($row, $key) use ($map) {
            return isset($map[$key]) && isset($row[$map[$key]]) ? trim((string) $row[$map[$key]]) : '';
        };

        while (($row = fgetcsv($handle)) !== false) {
            $line++;
            if (count(array_filter($row, fn ($c) => trim((string) $c) !== '')) === 0) {
                continue; // blank line
            }

            $input = [
                'sender_name'      => $get($row, 'sender_name'),
                'sender_phone'     => $get($row, 'sender_phone') ?: '0000000',
                'sender_address'   => $get($row, 'sender_address'),
                'pickup_hub_id'    => $get($row, 'pickup_hub_id'),
                'receiver_name'    => $get($row, 'receiver_name'),
                'receiver_phone'   => $get($row, 'receiver_phone') ?: '0000000',
                'receiver_address' => $get($row, 'receiver_address'),
                'delivery_hub_id'  => $get($row, 'delivery_hub_id'),
                'package_type'     => strtolower($get($row, 'package_type')) ?: 'small_box',
                'weight'           => $get($row, 'weight') ?: '1',
                'priority'         => strtolower($get($row, 'priority')) ?: 'normal',
                'cod_amount'       => $get($row, 'cod_amount') ?: '0',
                'description'      => $get($row, 'description')
            ];

            $validation = ParcelController::validateParcelInput($input);
            if (!$validation['valid']) {
                $failed++;
                if (count($errors) < 8) {
                    $errors[] = 'Row ' . $line . ': ' . $validation['message'];
                }
                continue;
            }

            $data = $validation['data'];
            $data['customer_id'] = (int) $customerId;

            try {
                ParcelService::create($data, 'bulk import');
                $created++;
            } catch (Throwable $e) {
                $failed++;
                if (count($errors) < 8) {
                    $errors[] = 'Row ' . $line . ': server error';
                }
            }
        }

        fclose($handle);

        $message = $created . ' parcels imported' . ($failed > 0 ? ', ' . $failed . ' skipped' : '') . '.';

        return [
            'success'  => $created > 0,
            'message'  => $message,
            'created'  => $created,
            'failed'   => $failed,
            'errors'   => $errors
        ];
    }
}
