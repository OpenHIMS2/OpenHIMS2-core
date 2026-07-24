<?php

use App\Services\ModuleApi\Core\DrugsApi;
use App\Services\ModuleApi\Core\PatientsApi;
use App\Services\ModuleApi\Core\UnitsApi;
use App\Services\ModuleApi\Core\VisitsApi;

/*
|--------------------------------------------------------------------------
| Installable unit-template modules
|--------------------------------------------------------------------------
| Single source of truth for the module system, in the same spirit as
| config/fhir.php: the admin cards page, the installer and the inter-module
| API gateway are all driven from here plus each package's module.json.
*/

return [

    // Version of the GMC core. Manifests declare `requires.core` against it.
    'core_version' => '2.0.0',

    // Where module packages live (source of truth; copied on install).
    'path' => base_path('modules'),

    /*
    | How ModuleApi::call() reaches another module.
    |
    | internal — resolve the registered handler in-process (default; a single
    |            XAMPP server calling itself over HTTP would deadlock under
    |            `php artisan serve` and doubles latency under Apache).
    | http     — send the identical call over the wire to `api_base`, signed
    |            with `service_key`. Same endpoints, same payloads; use when
    |            modules are split across servers.
    */
    'api_driver' => env('MODULES_API_DRIVER', 'internal'),
    'api_base'    => env('MODULES_API_BASE', 'http://localhost/OpenHIMS2'),
    'service_key' => env('MODULES_API_KEY'),

    /*
    | Core API endpoints — what the GMC core offers to modules. Handlers take
    | one array of params and return a plain serializable array; nothing
    | Eloquent crosses the module boundary. Exposed over HTTP at
    | /api/modules/core/{endpoint} with the listed scope.
    */
    'core_endpoints' => [
        'patients.get'          => ['method' => 'GET',  'handler' => [PatientsApi::class, 'get'],           'scope' => 'core.patients.read'],
        'patients.search'       => ['method' => 'GET',  'handler' => [PatientsApi::class, 'search'],        'scope' => 'core.patients.read'],
        'visits.queue'          => ['method' => 'GET',  'handler' => [VisitsApi::class, 'queue'],           'scope' => 'core.visits.read'],
        'visits.search'         => ['method' => 'GET',  'handler' => [VisitsApi::class, 'search'],          'scope' => 'core.visits.read'],
        'visits.get'            => ['method' => 'GET',  'handler' => [VisitsApi::class, 'get'],             'scope' => 'core.visits.read'],
        'visits.batch'          => ['method' => 'GET',  'handler' => [VisitsApi::class, 'batch'],           'scope' => 'core.visits.read'],
        'visits.mark-dispensed' => ['method' => 'POST', 'handler' => [VisitsApi::class, 'markDispensed'],   'scope' => 'core.visits.dispense'],
        'drugs.search'          => ['method' => 'GET',  'handler' => [DrugsApi::class, 'search'],           'scope' => 'core.drugs.read'],
        'drugs.defaults'        => ['method' => 'GET',  'handler' => [DrugsApi::class, 'defaults'],         'scope' => 'core.drugs.read'],
        'units.view'            => ['method' => 'GET',  'handler' => [UnitsApi::class, 'view'],             'scope' => 'core.units.read'],
        'units.views-for-institution' => ['method' => 'GET', 'handler' => [UnitsApi::class, 'viewsForInstitution'], 'scope' => 'core.units.read'],
    ],
];
