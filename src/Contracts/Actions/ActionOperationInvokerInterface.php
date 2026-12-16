<?php

/**
 * This file is part of Milpa Live — the render-target-agnostic live component core of the Milpa PHP framework.
 *
 * (c) Rodrigo Vicente - TeamX Agency — https://teamx.agency <hola@teamx.agency>
 *
 * @license Apache-2.0
 *
 * @link    https://github.com/getmilpa/live
 */

declare(strict_types=1);

namespace Milpa\Live\Contracts\Actions;

use Milpa\Live\ValueObjects\InteractionRequest;
use Milpa\Live\ValueObjects\OperationInvocationResult;
use Milpa\Live\ValueObjects\SecurityPrincipal;

/**
 * Host bridge that executes a governed operation named by {@see \Milpa\Live\ValueObjects\ActionContract::$invokes}
 * (greenhouse decisions/0214, 0650).
 *
 * Keeps `milpa/live` and `milpa/live-web` decoupled from `milpa/console` and `milpa/app-runtime`
 * while letting any live surface invoke the exact governed `Operation` (with its scopes,
 * permission policy, consent gate, and event trail) that an action delegates to.
 */
interface ActionOperationInvokerInterface
{
    /**
     * Invokes the named operation under `$principal` using `$interaction->payload` as arguments.
     */
    public function invoke(
        string $operationName,
        InteractionRequest $interaction,
        ?SecurityPrincipal $principal = null,
    ): OperationInvocationResult;
}
