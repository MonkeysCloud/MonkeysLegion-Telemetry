<?php

declare(strict_types=1);

namespace MonkeysLegion\Telemetry\Logging;

use Psr\Log\AbstractLogger;
use Psr\Log\LogLevel;
use Stringable;

/**
 * Simple PSR-3 logger that writes to a stream (file, stdout, stderr).
 */
final class StreamLogger extends AbstractLogger
{
    /** @var resource */
    private $stream;

    private bool $closeOnDestruct = false;

    /** @var array<string, int> */
    private const LEVEL_PRIORITY = [
        LogLevel::EMERGENCY => 800,
        LogLevel::ALERT => 700,
        LogLevel::CRITICAL => 600,
        LogLevel::ERROR => 500,
        LogLevel::WARNING => 400,
        LogLevel::NOTICE => 300,
        LogLevel::INFO => 200,
        LogLevel::DEBUG => 100,
    ];

    /**
     * @param resource|string $stream  File path or stream resource
     */
    public function __construct(
        mixed $stream = 'php://stderr',
        private readonly string $minLevel = LogLevel::DEBUG,
        private readonly ?JsonFormatter $formatter = null,
    ) {
        if (is_string($stream)) {
            $this->stream = fopen($stream, 'a');

            if ($this->stream === false) {
                throw new \RuntimeException("Failed to open log stream: {$stream}");
            }

            $this->closeOnDestruct = true;
        } else {
            $this->stream = $stream;
        }
    }

    public function __destruct()
    {
        if ($this->closeOnDestruct && is_resource($this->stream)) {
            fclose($this->stream);
        }
    }

    public function log($level, string|Stringable $message, array $context = []): void
    {
        if (!$this->shouldLog($level)) {
            return;
        }

        $record = [
            'level' => (string) $level,
            'message' => $this->interpolate((string) $message, $context),
            'context' => $context,
            'timestamp' => date('c'),
        ];

        if ($this->formatter !== null) {
            $line = $this->formatter->format($record);
        } else {
            $line = $this->formatLine($record);
        }

        fwrite($this->stream, $line);
    }

    /**
     * Check if the log level should be written.
     */
    private function shouldLog(mixed $level): bool
    {
        $level = (string) $level;
        $minPriority = self::LEVEL_PRIORITY[$this->minLevel] ?? 0;
        $currentPriority = self::LEVEL_PRIORITY[$level] ?? 0;

        return $currentPriority >= $minPriority;
    }

    /**
     * Format a simple log line.
     *
     * @param array{level: string, message: string, context: array<string, mixed>, timestamp: string} $record
     */
    private function formatLine(array $record): string
    {
        $level = strtoupper($record['level']);
        $context = '';

        if (!empty($record['context'])) {
            $contextData = array_filter(
                $record['context'],
                fn($v) => !$v instanceof \Throwable,
            );

            if (!empty($contextData)) {
                $context = ' ' . json_encode($contextData, JSON_UNESCAPED_SLASHES);
            }
        }

        return "[{$record['timestamp']}] {$level}: {$record['message']}{$context}\n";
    }

    /**
     * Interpolate context values into the message placeholders.
     *
     * @param array<string, mixed> $context
     */
    private function interpolate(string $message, array $context): string
    {
        $replace = [];

        foreach ($context as $key => $value) {
            if (!is_array($value) && (!is_object($value) || $value instanceof Stringable)) {
                $replace['{' . $key . '}'] = (string) $value;
            }
        }

        return strtr($message, $replace);
    }
}
