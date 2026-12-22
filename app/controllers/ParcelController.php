<?php

/*
|--------------------------------------------------------------------------
| PARCEL CONTROLLER - validates parcel input, then calls ParcelService
|--------------------------------------------------------------------------
*/

class ParcelController
{
    /**
     * Validate the shared booking / edit form.
     */
    public static function validateParcelInput($input)
    {
        $v = new Validator($input);
        $hubIds = [];

        foreach (NetworkService::getHubs() as $hub) {
            $hubIds[] = (string) $hub['id'];
        }

        $data = [
            'sender_name'      => $v->text('sender_name', 'Sender name', 2, 100),
            'sender_phone'     => $v->phone('sender_phone', 'Sender phone', true),
            'sender_address'   => $v->text('sender_address', 'Pickup address', 5, 255),
            'pickup_hub_id'    => (int) $v->choice('pickup_hub_id', 'Pickup area', $hubIds),
            'receiver_name'    => $v->text('receiver_name', 'Receiver name', 2, 100),
            'receiver_phone'   => $v->phone('receiver_phone', 'Receiver phone', true),
            'receiver_address' => $v->text('receiver_address', 'Delivery address', 5, 255),
            'delivery_hub_id'  => (int) $v->choice('delivery_hub_id', 'Delivery area', $hubIds),
            'package_type'     => $v->choice('package_type', 'Package type', array_keys(Parcel::PACKAGE_TYPES)),
            'description'      => $v->text('description', 'Description', 0, 255, false),
            'weight'           => $v->number('weight', 'Weight (kg)', 0.1, Parcel::MAX_WEIGHT_KG),
            'priority'         => $v->choice('priority', 'Priority', Parcel::PRIORITIES),
            'cod_amount'       => (float) ($input['cod_amount'] ?? 0)
        ];

        if ($data['cod_amount'] < 0 || $data['cod_amount'] > Parcel::MAX_COD) {
            $v->addError('cod_amount', 'COD amount must be between 0 and ' . Parcel::MAX_COD . '.');
        }

        return ['valid' => !$v->fails(), 'message' => $v->firstError(), 'errors' => $v->errors(), 'data' => $data];
    }

    public static function bookForCustomer($customer, $input)
    {
        $validation = self::validateParcelInput($input);

        if (!$validation['valid']) {
            return ['success' => false, 'message' => $validation['message'], 'errors' => $validation['errors']];
        }

        $data = $validation['data'];
        $data['customer_id'] = (int) $customer['id'];

        return ParcelService::create($data, 'customer portal');
    }

    public static function createByAdmin($input)
    {
        $validation = self::validateParcelInput($input);
        $customerId = filter_var($input['customer_id'] ?? null, FILTER_VALIDATE_INT);
        $customer = $customerId ? AccountService::findById($customerId) : null;

        if (!$customer || $customer['role'] !== 'customer') {
            return ['success' => false, 'message' => 'Please choose a customer.'];
        }

        if (!$validation['valid']) {
            return ['success' => false, 'message' => $validation['message'], 'errors' => $validation['errors']];
        }

        $data = $validation['data'];
        $data['customer_id'] = (int) $customerId;

        return ParcelService::create($data, 'Navix operations');
    }

    public static function updateByAdmin($parcelId, $input)
    {
        $validation = self::validateParcelInput($input);

        if (!$validation['valid']) {
            return ['success' => false, 'message' => $validation['message'], 'errors' => $validation['errors']];
        }

        return ParcelService::updateDetails((int) $parcelId, $validation['data']);
    }

    /**
     * Admin override: move a parcel to any of the canonical statuses.
     */
    public static function setStatusByAdmin($input)
    {
        $parcelId = filter_var($input['parcel_id'] ?? null, FILTER_VALIDATE_INT);
        $status = (string) ($input['status'] ?? '');

        if (!$parcelId || $parcelId <= 0) {
            return ['success' => false, 'message' => 'Parcel not found.'];
        }

        if (!in_array($status, Parcel::STATUSES, true)) {
            return ['success' => false, 'message' => 'Invalid status.'];
        }

        return ParcelService::setStatusByAdmin((int) $parcelId, $status);
    }

    public static function quote($input)
    {
        $type = (string) ($input['package_type'] ?? 'small_box');
        $priority = (string) ($input['priority'] ?? 'normal');
        $weight = (float) ($input['weight'] ?? 1);

        if (!isset(Parcel::PACKAGE_TYPES[$type]) || !in_array($priority, Parcel::PRIORITIES, true)) {
            return ['success' => false, 'message' => 'Invalid package details.'];
        }

        $weight = max(0.1, min(Parcel::MAX_WEIGHT_KG, $weight));
        $quote = ParcelService::quote((int) ($input['pickup_hub_id'] ?? 0), (int) ($input['delivery_hub_id'] ?? 0), $type, $weight, $priority);
        $quote['success'] = true;

        return $quote;
    }

    /*
    |----------------------------------------------------------------------
    | API ACTIONS  (routed by app/config/api_routes.php)
    |----------------------------------------------------------------------
    */

    /** GET parcels/quote - price + road distance before booking. */
    public static function apiQuote($user, $input)
    {
        return self::quote($input);
    }

    /** POST parcels/book - customer books a parcel. */
    public static function apiBook($user, $input)
    {
        return self::bookForCustomer($user, $input);
    }

    /** POST parcels/cancel - customer (own pending parcel) or admin. */
    public static function apiCancel($user, $input)
    {
        $customerId = $user['role'] === 'customer' ? (int) $user['id'] : null;

        return ParcelService::cancel((int) ($input['parcel_id'] ?? 0), $customerId);
    }

    /** POST parcels/create - admin creates a parcel for a customer. */
    public static function apiCreate($user, $input)
    {
        return self::createByAdmin($input);
    }

    /** POST parcels/update - admin edits a pending parcel. */
    public static function apiUpdate($user, $input)
    {
        return self::updateByAdmin((int) ($input['parcel_id'] ?? 0), $input);
    }

    /** POST parcels/status - admin moves a parcel to another status. */
    public static function apiStatus($user, $input)
    {
        return self::setStatusByAdmin($input);
    }
}
