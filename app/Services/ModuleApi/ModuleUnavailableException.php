<?php

namespace App\Services\ModuleApi;

/**
 * The called module is not installed, is disabled, or does not offer the
 * endpoint. Callers that can degrade gracefully should use
 * ModuleApi::callSoft() and treat null as "module unavailable".
 */
class ModuleUnavailableException extends \RuntimeException
{
}
