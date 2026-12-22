<?php

/*
|--------------------------------------------------------------------------
| NAVIX / ROUTEWISE BOOTSTRAP
|--------------------------------------------------------------------------
| Single depth-safe entry point for every page and API endpoint.
|
| Layering (classic PHP style):
|   pages / api  ->  controllers  ->  services  ->  DaoFactory  ->  DAOs  ->  AppDB  ->  PDO/MySQL
|   algorithms/  ->  Graph, MinHeap, Dijkstra, A*, RouteOptimizer (pure PHP, no DB)
*/

define('PROJECT_ROOT', dirname(__DIR__));

date_default_timezone_set('Asia/Karachi');

require_once PROJECT_ROOT . '/app/config/database.php';
require_once PROJECT_ROOT . '/app/config/app.php';

// Core
require_once PROJECT_ROOT . '/app/core/Database.php';
require_once PROJECT_ROOT . '/app/core/AppDB.php';
require_once PROJECT_ROOT . '/app/core/BaseDao.php';
require_once PROJECT_ROOT . '/app/core/Request.php';
require_once PROJECT_ROOT . '/app/core/Response.php';
require_once PROJECT_ROOT . '/app/core/Router.php';

// Models (domain constants and rules)
require_once PROJECT_ROOT . '/app/models/User.php';
require_once PROJECT_ROOT . '/app/models/Parcel.php';
require_once PROJECT_ROOT . '/app/models/Route.php';
require_once PROJECT_ROOT . '/app/models/Vehicle.php';
require_once PROJECT_ROOT . '/app/models/Driver.php';

// Data access objects + factory
$navixDaos = [
    'UserDao', 'RememberTokenDao', 'DriverDao', 'VehicleDao', 'HubDao', 'ParcelDao',
    'ParcelEventDao', 'RouteDao', 'DeliveryDao', 'RouteStopDao', 'DriverLocationDao', 'NotificationDao', 'SettlementDao'
];

foreach ($navixDaos as $daoName) {
    require_once PROJECT_ROOT . '/app/dao/' . $daoName . '.php';
}

require_once PROJECT_ROOT . '/app/factories/DaoFactory.php';

// Algorithms
require_once PROJECT_ROOT . '/app/algorithms/MinHeap.php';
require_once PROJECT_ROOT . '/app/algorithms/Graph.php';
require_once PROJECT_ROOT . '/app/algorithms/Dijkstra.php';
require_once PROJECT_ROOT . '/app/algorithms/AStar.php';
require_once PROJECT_ROOT . '/app/algorithms/RouteOptimizer.php';

// Auth (starts the session)
require_once PROJECT_ROOT . '/app/core/Auth.php';

// Helpers
require_once PROJECT_ROOT . '/app/helpers/view.php';
require_once PROJECT_ROOT . '/app/helpers/validation.php';
require_once PROJECT_ROOT . '/app/helpers/icons.php';
require_once PROJECT_ROOT . '/app/helpers/portal.php';

// Services
$navixServices = [
    'NotificationService', 'NetworkService', 'ParcelService', 'DispatchService', 'TrackingService',
    'DriverService', 'AccountService', 'FleetService', 'AnalyticsService',
    'SettlementService', 'ReportService'
];

foreach ($navixServices as $serviceName) {
    require_once PROJECT_ROOT . '/app/services/' . $serviceName . '.php';
}

// Controllers
$navixControllers = ['ParcelController', 'DispatchController', 'DriverController', 'AccountController', 'FleetController',
    'TrackingController', 'NetworkController', 'NotificationController', 'ReportController'];

foreach ($navixControllers as $controllerName) {
    require_once PROJECT_ROOT . '/app/controllers/' . $controllerName . '.php';
}
