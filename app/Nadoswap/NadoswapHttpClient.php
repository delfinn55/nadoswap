<?php

declare(strict_types=1);

namespace App\Nadoswap;

use App\Nadoswap\Exceptions\NadoswapException;
use Carbon\CarbonImmutable;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;

class NadoswapHttpClient
{
    public const ALLOWED_HOST = 'nadoswap.com';

    public const BASE_URL = 'https://nadoswap.com';

    private const MAX_REDIRECTS = 2;

    private ?float $lastRequestAt = null;

    public function __construct(
        private readonly int $timeoutSeconds = 20,
        private readonly int $delayMs = 350,
        private readonly int $maxRetries = 3,
    ) {}

    /**
     * Fetch a public page on nadoswap.com with timeouts, polite pacing, retries, and host enforcement.
     *
     * @return array{
     *     url: string,
     *     final_url: string,
     *     http_status: int,
     *     body: string,
     *     fetched_at: string,
     *     sha256: string
     * }
     */
    public function fetch(string $url): array
    {
        $this->assertAllowedUrl($url);

        $currentUrl = $url;
        $redirects = 0;

        while (true) {
            $response = $this->sendWithRetries($currentUrl);
            $status = $response->status();

            if ($status >= 300 && $status < 400 && $response->header('Location') !== '') {
                $location = $response->header('Location');
                $nextUrl = $this->resolveRedirectUrl($currentUrl, $location);
                $this->assertAllowedUrl($nextUrl);

                $redirects++;
                if ($redirects > self::MAX_REDIRECTS) {
                    throw new NadoswapException(sprintf('Превышено число перенаправлений (%d) для %s.', self::MAX_REDIRECTS, $url));
                }

                $currentUrl = $nextUrl;

                continue;
            }

            $body = $response->body();

            return [
                'url' => $url,
                'final_url' => $currentUrl,
                'http_status' => $status,
                'body' => $body,
                'fetched_at' => CarbonImmutable::now('UTC')->toIso8601String(),
                'sha256' => hash('sha256', $body),
            ];
        }
    }

    private function sendWithRetries(string $url): Response
    {
        $attempt = 0;
        $lastException = null;

        while (true) {
            $attempt++;
            $this->respectDelay();

            try {
                $response = Http::withHeaders([
                    'Accept' => 'text/html,application/xhtml+xml,application/xml;q=0.9,*/*;q=0.8',
                    'Accept-Language' => 'ru,en;q=0.8',
                    'User-Agent' => 'NadoswapSnapshotCollector/1.0 (+local-research)',
                ])
                    ->withOptions([
                        'allow_redirects' => false,
                    ])
                    ->connectTimeout(10)
                    ->timeout($this->timeoutSeconds)
                    ->get($url);

                $this->lastRequestAt = microtime(true);

                $status = $response->status();
                if ($this->shouldRetryStatus($status) && $attempt <= $this->maxRetries) {
                    $this->sleepBeforeRetry($attempt, $response->header('Retry-After'));

                    continue;
                }

                return $response;
            } catch (ConnectionException $e) {
                $this->lastRequestAt = microtime(true);
                $lastException = $e;

                if ($attempt > $this->maxRetries) {
                    break;
                }

                $this->sleepBeforeRetry($attempt, null);
            }
        }

        throw new NadoswapException(
            sprintf('Сетевая ошибка при запросе %s после %d попыток: %s', $url, $attempt, $lastException?->getMessage() ?? 'unknown'),
            0,
            $lastException,
        );
    }

    private function shouldRetryStatus(int $status): bool
    {
        return $status === 429 || $status === 408 || ($status >= 500 && $status < 600);
    }

    private function respectDelay(): void
    {
        if ($this->lastRequestAt === null || $this->delayMs <= 0) {
            return;
        }

        $elapsedMs = (microtime(true) - $this->lastRequestAt) * 1000.0;
        $remainingMs = $this->delayMs - $elapsedMs;
        if ($remainingMs > 0) {
            usleep((int) round($remainingMs * 1000));
        }
    }

    private function sleepBeforeRetry(int $attempt, ?string $retryAfterHeader): void
    {
        $seconds = null;
        if ($retryAfterHeader !== null && trim($retryAfterHeader) !== '' && ctype_digit(trim($retryAfterHeader))) {
            $seconds = min(30, max(1, (int) trim($retryAfterHeader)));
        }

        if ($seconds === null) {
            $seconds = min(16, (int) (2 ** ($attempt - 1)));
        }

        sleep($seconds);
    }

    private function assertAllowedUrl(string $url): void
    {
        $parts = parse_url($url);
        if (! is_array($parts)) {
            throw new NadoswapException(sprintf('Некорректный URL: "%s".', $url));
        }

        $scheme = strtolower((string) ($parts['scheme'] ?? ''));
        $host = strtolower((string) ($parts['host'] ?? ''));

        if ($scheme !== 'https' || $host !== self::ALLOWED_HOST) {
            throw new NadoswapException(sprintf(
                'Запрещённый переход за пределы https://%s: "%s".',
                self::ALLOWED_HOST,
                $url,
            ));
        }
    }

    private function resolveRedirectUrl(string $baseUrl, string $location): string
    {
        if (str_starts_with($location, 'http://') || str_starts_with($location, 'https://')) {
            return $location;
        }

        if (str_starts_with($location, '//')) {
            return 'https:'.$location;
        }

        if (str_starts_with($location, '/')) {
            return self::BASE_URL.$location;
        }

        $basePath = (string) (parse_url($baseUrl, PHP_URL_PATH) ?? '/');
        $dir = rtrim(dirname($basePath), '/');

        return self::BASE_URL.$dir.'/'.$location;
    }
}
