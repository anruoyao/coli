<?php

namespace App\Services\Admin;

use Composer\Autoload\ClassLoader;
use Illuminate\Contracts\Config\Repository;
use Illuminate\Database\ConnectionResolverInterface;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Carbon;
use Throwable;

final class FailedQueueDiagnostics
{
    public const NAME_PATTERN = '/\A[A-Za-z0-9_{}][A-Za-z0-9_.:{}-]{0,119}\z/';

    public const PAGE_LIMIT = 1000;

    private const PAYLOAD_LIMIT = 65536;

    private const PHP_CLASS = '[A-Za-z_][A-Za-z0-9_]*(?:\\\\[A-Za-z_][A-Za-z0-9_]*)*';

    public function __construct(private ConnectionResolverInterface $database, private Repository $config) {}

    public function query(): ?Builder
    {
        if (! in_array($this->config->get('queue.failed.driver'), ['database', 'database-uuids'], true)) {
            return null;
        }

        return $this->database->connection($this->config->get('queue.failed.database'))
            ->table($this->config->get('queue.failed.table', 'failed_jobs'));
    }

    public function inspect(array $filters, int $page, ?int $selectedId): array
    {
        $result = ['state' => 'unavailable', 'jobs' => null, 'detail_state' => null, 'detail' => null];

        try {
            $query = $this->query();
            if ($query === null) {
                return array_replace($result, ['state' => 'unsupported']);
            }

            $columns = ['id', 'connection', 'queue', 'failed_at'];
            if ($this->config->get('queue.failed.driver') === 'database-uuids') {
                $columns[] = 'uuid';
            }

            foreach (['connection', 'queue'] as $column) {
                if (isset($filters[$column])) {
                    $query->where($column, $filters[$column]);
                }
            }
            if (isset($filters['from'])) {
                $query->where('failed_at', '>=', $filters['from'].' 00:00:00');
            }
            if (isset($filters['to'])) {
                $query->where('failed_at', '<', Carbon::createFromFormat('!Y-m-d', $filters['to'])->addDay()->toDateTimeString());
            }

            $result['jobs'] = (clone $query)->orderByDesc('failed_at')->orderByDesc('id')
                ->simplePaginate(20, $columns, 'failed_page', $page)->through($this->summary(...));
            if ($page >= self::PAGE_LIMIT) {
                $result['jobs']->hasMorePagesWhen(false);
            }
            $result['state'] = 'available';
        } catch (Throwable) {
            return $result;
        }

        if ($selectedId !== null) {
            try {
                // Never load payloads on the list query. Bound each text prefix for one
                // selected detail, and do not pass raw fields to the result or a view.
                $substring = $query->getConnection()->getDriverName() === 'sqlsrv' ? 'SUBSTRING' : 'SUBSTR';
                $job = $query->where('id', $selectedId)->select($columns)
                    ->selectRaw("{$substring}(payload, 1, ?) AS payload_prefix", [self::PAYLOAD_LIMIT + 1])
                    ->selectRaw("{$substring}(exception, 1, ?) AS exception_prefix", [512])->first();

                $result['detail_state'] = $job ? 'available' : 'missing';
                if ($job) {
                    $result['detail'] = $this->summary($job) + $this->metadata($job);
                }
            } catch (Throwable) {
                $result['detail_state'] = 'unavailable';
            }
        }

        return $result;
    }

    private function summary(object $job): array
    {
        return [
            'id' => (int) $job->id,
            'uuid' => preg_match('/\A[0-9a-f]{8}(?:-[0-9a-f]{4}){3}-[0-9a-f]{12}\z/i', (string) ($job->uuid ?? '')) ? $job->uuid : null,
            'connection' => preg_match(self::NAME_PATTERN, (string) $job->connection) ? $job->connection : null,
            'queue' => preg_match(self::NAME_PATTERN, (string) $job->queue) ? $job->queue : null,
            'failed_at' => preg_match('/\A\d{4}-\d{2}-\d{2} \d{2}:\d{2}:\d{2}(?:\.\d{1,6})?\z/', (string) $job->failed_at) ? $job->failed_at : null,
        ];
    }

    private function metadata(object $job): array
    {
        $prefix = (string) $job->payload_prefix;
        $payload = strlen($prefix) <= self::PAYLOAD_LIMIT ? json_decode($prefix, true, 32) : null;

        // Laravel sets data.commandName to get_class($job). displayName, command,
        // and exception messages are arbitrary content and are never returned.
        $class = $this->installedClass($payload['data']['commandName'] ?? null);

        $exception = null;
        if (preg_match('/\A('.self::PHP_CLASS.')(?::[ \t\r\n]| in )/', (string) $job->exception_prefix, $matches)
            && preg_match('/(?:Exception|Error)\z/', $matches[1])) {
            $exception = $this->installedClass($matches[1]);
        }

        return ['job_class' => $class, 'exception_class' => $exception];
    }

    private function installedClass(mixed $name): ?string
    {
        if (! is_string($name) || strlen($name) > 200 || ! preg_match('/\A'.self::PHP_CLASS.'\z/', $name)) {
            return null;
        }
        if (class_exists($name, false)) {
            return $name;
        }
        // Resolve metadata against installed code without loading or instantiating
        // a class named by untrusted data. Renamed and forged types stay hidden.
        foreach (ClassLoader::getRegisteredLoaders() as $loader) {
            if ($loader->findFile($name) !== false) {
                return $name;
            }
        }

        return null;
    }
}
