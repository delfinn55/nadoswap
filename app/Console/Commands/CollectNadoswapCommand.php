<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Nadoswap\ExchangerPayloadExtractor;
use App\Nadoswap\NadoswapCollector;
use App\Nadoswap\NadoswapHttpClient;
use App\Nadoswap\NuxtDataDecoder;
use Illuminate\Console\Command;
use Throwable;

class CollectNadoswapCommand extends Command
{
    protected $signature = 'nadoswap:collect
        {--slug= : Собрать только одну карточку обменника по slug без запроса каталога}
        {--delay-ms=350 : Пауза между HTTP-запросами в миллисекундах}
        {--timeout=20 : Таймаут одного HTTP-запроса в секундах}
        {--retries=3 : Количество повторов при временных ошибках (429/5xx/сеть)}';

    protected $description = 'Собрать публичные данные каталога и карточек обменников Nadoswap в новый снимок.';

    public function handle(): int
    {
        $slug = $this->option('slug');
        $delayMs = max(0, (int) $this->option('delay-ms'));
        $timeout = max(1, (int) $this->option('timeout'));
        $retries = max(0, (int) $this->option('retries'));

        $collector = new NadoswapCollector(
            new NadoswapHttpClient(
                timeoutSeconds: $timeout,
                delayMs: $delayMs,
                maxRetries: $retries,
            ),
            new NuxtDataDecoder,
            new ExchangerPayloadExtractor,
        );

        try {
            $progress = fn (string $message) => $this->line($message);

            $manifest = is_string($slug) && trim($slug) !== ''
                ? $collector->collectSingle($slug, $progress)
                : $collector->collectCatalog($progress);
        } catch (Throwable $e) {
            $this->error('Ошибка сбора: '.$e->getMessage());

            return self::FAILURE;
        }

        $snapshotPath = storage_path('app/nadoswap/'.$manifest['snapshot_id']);

        $this->newLine();
        $this->info('Снимок сохранён: '.$manifest['snapshot_id']);
        $this->line('Путь: '.$snapshotPath);
        $this->line(sprintf(
            'Режим: %s | Статус: %s | Успешно: %d | Ошибок: %d | Всего: %d',
            $manifest['mode'],
            $manifest['status'],
            $manifest['succeeded_count'],
            $manifest['failed_count'],
            $manifest['exchangers_total'],
        ));

        if (! $manifest['complete']) {
            $this->warn('Снимок помечен как неполный (incomplete). Подробности в manifest.json:');
            foreach ($manifest['errors'] as $error) {
                $this->error(sprintf(
                    '  - [%s] %s — %s',
                    $error['stage'] ?? 'unknown',
                    $error['url'] ?? '-',
                    $error['reason'] ?? 'unknown error',
                ));
            }

            return self::FAILURE;
        }

        return self::SUCCESS;
    }
}
