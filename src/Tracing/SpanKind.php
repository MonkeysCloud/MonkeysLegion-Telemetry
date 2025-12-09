<?php

declare(strict_types=1);

namespace MonkeysLegion\Telemetry\Tracing;

/**
 * Type/kind of a span.
 */
enum SpanKind: string
{
    /**
     * Default span kind, internal operation.
     */
    case INTERNAL = 'INTERNAL';

    /**
     * Indicates that the span covers server-side handling of an RPC/HTTP request.
     */
    case SERVER = 'SERVER';

    /**
     * Indicates that the span describes a request to some remote service.
     */
    case CLIENT = 'CLIENT';

    /**
     * Indicates that the span describes a producer sending a message to a broker.
     */
    case PRODUCER = 'PRODUCER';

    /**
     * Indicates that the span describes a consumer receiving a message from a broker.
     */
    case CONSUMER = 'CONSUMER';
}
