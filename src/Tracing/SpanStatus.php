<?php

declare(strict_types=1);

namespace MonkeysLegion\Telemetry\Tracing;

/**
 * Status of a span.
 */
enum SpanStatus: string
{
    case UNSET = 'UNSET';
    case OK = 'OK';
    case ERROR = 'ERROR';

    /**
     * Create status from HTTP status code.
     */
    public static function fromHttpStatus(int $code): self
    {
        return match (true) {
            $code >= 100 && $code < 400 => self::OK,
            $code >= 400 => self::ERROR,
            default => self::UNSET,
        };
    }

    /**
     * Create status from exception.
     */
    public static function fromException(\Throwable $e): self
    {
        return self::ERROR;
    }
}
