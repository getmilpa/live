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

namespace Milpa\Live\ValueObjects;

/**
 * Outcome of delegating a component action declaring {@see ActionContract::$invokes}
 * to a governed host operation (greenhouse decisions/0650).
 */
final readonly class OperationInvocationResult
{
    /**
     * @param array<string, mixed> $data
     * @param array<string, mixed> $errors
     */
    public function __construct(
        public bool $allowed,
        public int $statusCode = 200,
        public string $code = 'ok',
        public string $message = '',
        public array $data = [],
        public array $errors = [],
    ) {
    }

    /**
     * Builds a successful operation invocation result carrying the handler's returned data.
     *
     * @param array<string, mixed> $data
     */
    public static function ok(array $data = []): self
    {
        return new self(allowed: true, statusCode: 200, code: 'ok', message: '', data: $data);
    }

    /**
     * Builds a refused or failed operation invocation result with HTTP status, machine code, and details.
     *
     * @param array<string, mixed> $errors
     */
    public static function refused(int $statusCode, string $code, string $message, array $errors = []): self
    {
        return new self(
            allowed: false,
            statusCode: $statusCode,
            code: $code,
            message: $message,
            errors: $errors,
        );
    }
}
