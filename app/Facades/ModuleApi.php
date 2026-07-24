<?php

namespace App\Facades;

use App\Services\ModuleApi\ModuleApiClient;
use Illuminate\Support\Facades\Facade;

/**
 * @method static array call(string $module, string $endpoint, array $params = [])
 * @method static ?array callSoft(string $module, string $endpoint, array $params = [])
 *
 * @see ModuleApiClient
 */
class ModuleApi extends Facade
{
    protected static function getFacadeAccessor(): string
    {
        return ModuleApiClient::class;
    }
}
