<?php

declare(strict_types=1);

namespace Airbox\Laravel\Tests\Support;

/**
 * Runs PHP's built-in server on localhost as a stand-in API, and reads back what the client sent to it.
 */
trait RecordsRequests
{
    /** @var resource|null */
    private $server = null;

    private string $recordDir = '';

    private string $apiUrl = '';

    protected function startApi(): void
    {
        $this->recordDir = sys_get_temp_dir().'/airbox-laravel-'.bin2hex(random_bytes(6));
        mkdir($this->recordDir);

        $probe = stream_socket_server('tcp://127.0.0.1:0');
        $port = (int) substr((string) stream_socket_get_name($probe, false), strrpos((string) stream_socket_get_name($probe, false), ':') + 1);
        fclose($probe);

        $this->server = proc_open(
            [PHP_BINARY, '-S', '127.0.0.1:'.$port, __DIR__.'/recorder.php'],
            [['pipe', 'r'], ['file', '/dev/null', 'w'], ['file', '/dev/null', 'w']],
            $pipes,
            null,
            ['AIRBOX_RECORD_DIR' => $this->recordDir],
        );

        $this->apiUrl = 'http://127.0.0.1:'.$port;

        for ($i = 0; $i < 100; $i++) {
            $socket = @fsockopen('127.0.0.1', $port);

            if ($socket !== false) {
                fclose($socket);

                return;
            }

            usleep(50_000);
        }

        $this->fail('The stand-in API did not start.');
    }

    protected function stopApi(): void
    {
        if (is_resource($this->server)) {
            proc_terminate($this->server);
            proc_close($this->server);
        }

        foreach (glob($this->recordDir.'/*') ?: [] as $file) {
            unlink($file);
        }

        @rmdir($this->recordDir);
    }

    protected function apiRefuses(): void
    {
        touch($this->recordDir.'/fail');
    }

    /**
     * @return list<array{method: string, path: string, headers: array<string, string>, body: array<string, mixed>|null}>
     */
    protected function sent(): array
    {
        $file = $this->recordDir.'/requests.jsonl';

        if (! is_file($file)) {
            return [];
        }

        return array_map(
            static fn (string $line): array => json_decode($line, true),
            file($file, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES),
        );
    }
}
