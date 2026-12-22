<?php

/*
|--------------------------------------------------------------------------
| DAO FACTORY
|--------------------------------------------------------------------------
| One place that creates (and caches) every Data Access Object.
|   Page / API  ->  Controller  ->  Service  ->  DaoFactory  ->  DAO  ->  AppDB  ->  MySQL
*/

class DaoFactory
{
    private static $instances = [];

    private static function make($className)
    {
        if (!isset(self::$instances[$className])) {
            self::$instances[$className] = new $className();
        }

        return self::$instances[$className];
    }

    /** @return UserDao */
    public static function getUserDao() { return self::make('UserDao'); }

    /** @return RememberTokenDao */
    public static function getRememberTokenDao() { return self::make('RememberTokenDao'); }

    /** @return DriverDao */
    public static function getDriverDao() { return self::make('DriverDao'); }

    /** @return VehicleDao */
    public static function getVehicleDao() { return self::make('VehicleDao'); }

    /** @return HubDao */
    public static function getHubDao() { return self::make('HubDao'); }

    /** @return ParcelDao */
    public static function getParcelDao() { return self::make('ParcelDao'); }

    /** @return ParcelEventDao */
    public static function getParcelEventDao() { return self::make('ParcelEventDao'); }

    /** @return RouteDao */
    public static function getRouteDao() { return self::make('RouteDao'); }

    /** @return DeliveryDao */
    public static function getDeliveryDao() { return self::make('DeliveryDao'); }

    /** @return RouteStopDao */
    public static function getRouteStopDao() { return self::make('RouteStopDao'); }

    /** @return DriverLocationDao */
    public static function getDriverLocationDao() { return self::make('DriverLocationDao'); }

    /** @return NotificationDao */
    public static function getNotificationDao() { return self::make('NotificationDao'); }

    /** @return SettlementDao */
    public static function getSettlementDao() { return self::make('SettlementDao'); }
}
