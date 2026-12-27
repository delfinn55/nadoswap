<?php

declare(strict_types=1);

namespace App\Nadoswap;

use App\Nadoswap\Exceptions\NadoswapException;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\Filesystem\Filesystem;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use stdClass;
use Throwable;

class NadoswapCollector
{
    private const JSON_FLAGS = JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR;

    private Filesystem $disk;

    public function __construct(
        private readonly NadoswapHttpClient $httpClient,
        private readonly NuxtDataDecoder $decoder,
        private readonly ExchangerPayloadExtractor $extractor,
        string $diskName = 'nadoswap',
    ) {
        $this->disk = Storage::disk($diskName);
    }

    /**
     * Collect a single exchanger card without requesting the catalog or other exchangers.
     *
     * @param  null|callable(string): void  $onProgress
     * @return array<string, mixed>
     */
    public function collectSingle(string $slug, ?callable $onProgress = null): array
    {
        $cleanSlug = trim($slug, " \t\n\r\0\x0B/");
        if ($cleanSlug === '' || ! preg_match('/^[a-zA-Z0-9._-]+$/', $cleanSlug)) {
            throw new NadoswapException(sprintf('Недопустимый slug обменника: "%s".', $slug));
        }

        $snapshotId = $this->generateUniqueSnapshotId();
        $startedAt = CarbonImmutable::now('UTC')->toIso8601String();
        $errors = [];
        $exchangers = [];

        $this->disk->makeDirectory($snapshotId);

        $url = NadoswapHttpClient::BASE_URL.'/'.$cleanSlug;
        if ($onProgress !== null) {
            $onProgress(sprintf('Сбор карточки %s (%s)...', $cleanSlug, $url));
        }

        $result = $this->collectCard($snapshotId, $cleanSlug, null, $url);
        $exchangers[] = $result['manifest_entry'];
        if ($result['error'] !== null) {
            $errors[] = $result['error'];
        }

        $succeededCount = $result['error'] === null ? 1 : 0;
        $failedCount = $result['error'] === null ? 0 : 1;
        $complete = $failedCount === 0;

        $manifest = [
            'snapshot_id' => $snapshotId,
            'mode' => 'single',
            'requested_slug' => $cleanSlug,
            'started_at' => $startedAt,
            'finished_at' => CarbonImmutable::now('UTC')->toIso8601String(),
            'status' => $complete ? 'complete' : 'incomplete',
            'complete' => $complete,
            'catalog_pages_expected' => null,
            'catalog_pages_fetched' => 0,
            'catalog_responses' => [],
            'catalog_duplicates' => [],
            'exchangers_total' => 1,
            'succeeded_count' => $succeededCount,
            'failed_count' => $failedCount,
            'exchangers' => $exchangers,
            'errors' => $errors,
        ];

        $this->writeJson($snapshotId.'/manifest.json', $manifest);

        return $manifest;
    }

    /**
     * Collect all catalog pages dynamically and then every discovered exchanger card.
     *
     * @param  null|callable(string): void  $onProgress
     * @return array<string, mixed>
     */
    public function collectCatalog(?callable $onProgress = null): array
    {
        $snapshotId = $this->generateUniqueSnapshotId();
        $startedAt = CarbonImmutable::now('UTC')->toIso8601String();
        $errors = [];
        $catalogResponses = [];
        $catalogRawItems = [];
        $catalogDuplicates = [];
        $seenSlugs = [];
        $uniqueTargets = [];
        $catalogMeta = null;
        $expectedPages = null;

        $this->disk->makeDirectory($snapshotId);

        $page = 1;
        $catalogOk = true;

        while (true) {
            $pageUrl = $page === 1
                ? NadoswapHttpClient::BASE_URL.'/exchangers'
                : NadoswapHttpClient::BASE_URL.'/exchangers?page='.$page;

            if ($onProgress !== null) {
                $onProgress(sprintf('Загрузка страницы каталога %d (%s)...', $page, $pageUrl));
            }

            try {
                $fetched = $this->httpClient->fetch($pageUrl);
            } catch (Throwable $e) {
                $catalogOk = false;
                $errors[] = [
                    'stage' => 'catalog',
                    'slug' => null,
                    'url' => $pageUrl,
                    'http_status' => null,
                    'reason' => $e->getMessage(),
                    'occurred_at' => CarbonImmutable::now('UTC')->toIso8601String(),
                ];
                break;
            }

            $relativeHtmlPath = $expectedPages === 1
                ? 'catalog/response.html'
                : sprintf('catalog/response-page-%d.html', $page);

            $this->disk->put($snapshotId.'/'.$relativeHtmlPath, $fetched['body']);

            $responseRecord = [
                'path' => $relativeHtmlPath,
                'url' => $fetched['final_url'],
                'http_status' => $fetched['http_status'],
                'fetched_at' => $fetched['fetched_at'],
                'sha256' => $fetched['sha256'],
            ];
            $catalogResponses[] = $responseRecord;

            if ($fetched['http_status'] !== 200) {
                $catalogOk = false;
                $errors[] = [
                    'stage' => 'catalog',
                    'slug' => null,
                    'url' => $fetched['final_url'],
                    'http_status' => $fetched['http_status'],
                    'reason' => sprintf('Ожидался HTTP 200, получен HTTP %d.', $fetched['http_status']),
                    'occurred_at' => CarbonImmutable::now('UTC')->toIso8601String(),
                ];
                break;
            }

            try {
                $decoded = $this->decoder->decodeFromHtml($fetched['body']);
                $pageData = $this->extractor->extractCatalogPage($decoded);
            } catch (Throwable $e) {
                $catalogOk = false;
                $errors[] = [
                    'stage' => 'catalog',
                    'slug' => null,
                    'url' => $fetched['final_url'],
                    'http_status' => $fetched['http_status'],
                    'reason' => $e->getMessage(),
                    'occurred_at' => CarbonImmutable::now('UTC')->toIso8601String(),
                ];
                break;
            }

            if ($page === 1) {
                $catalogMeta = $pageData['meta'];
                $expectedPages = property_exists($catalogMeta, 'last_page') && is_int($catalogMeta->last_page) && $catalogMeta->last_page >= 1
                    ? $catalogMeta->last_page
                    : 1;

                if ($expectedPages === 1 && $relativeHtmlPath !== 'catalog/response.html') {
                    $this->disk->move($snapshotId.'/'.$relativeHtmlPath, $snapshotId.'/catalog/response.html');
                    $catalogResponses[0]['path'] = 'catalog/response.html';
                }
            }

            foreach ($pageData['items'] as $item) {
                $slug = (string) $item->slug;
                $id = (int) $item->id;
                $name = property_exists($item, 'name') && is_string($item->name) ? $item->name : $slug;
                $cardUrl = NadoswapHttpClient::BASE_URL.'/'.$slug;

                $catalogRawItems[] = [
                    'id' => $id,
                    'slug' => $slug,
                    'name' => $name,
                    'url' => $cardUrl,
                    'page' => $page,
                    'raw' => $item,
                ];

                $normalizedSlug = strtolower($slug);
                if (isset($seenSlugs[$normalizedSlug])) {
                    $catalogDuplicates[] = [
                        'id' => $id,
                        'slug' => $slug,
                        'name' => $name,
                        'page' => $page,
                    ];

                    continue;
                }

                $seenSlugs[$normalizedSlug] = true;
                $uniqueTargets[] = [
                    'id' => $id,
                    'slug' => $slug,
                    'name' => $name,
                    'url' => $cardUrl,
                ];
            }

            if ($expectedPages !== null && $page >= $expectedPages) {
                break;
            }

            if (count($pageData['items']) === 0) {
                break;
            }

            $page++;
        }

        $catalogSummary = [
            'fetched_at' => CarbonImmutable::now('UTC')->toIso8601String(),
            'pages_expected' => $expectedPages,
            'pages_fetched' => count($catalogResponses),
            'total_items_in_pages' => count($catalogRawItems),
            'unique_exchangers_count' => count($uniqueTargets),
            'duplicates' => $catalogDuplicates,
            'meta' => $catalogMeta ?? new stdClass,
            'exchangers' => array_map(
                static fn (array $entry): array => [
                    'id' => $entry['id'],
                    'slug' => $entry['slug'],
                    'name' => $entry['name'],
                    'url' => $entry['url'],
                    'page' => $entry['page'],
                    'item' => $entry['raw'],
                ],
                $catalogRawItems,
            ),
        ];

        $this->writeJson($snapshotId.'/catalog/exchangers.json', $catalogSummary);

        $exchangersManifest = [];
        $succeededCount = 0;
        $failedCount = 0;
        $totalTargets = count($uniqueTargets);

        foreach ($uniqueTargets as $idx => $target) {
            if ($onProgress !== null) {
                $onProgress(sprintf(
                    '[%d/%d] Сбор карточки %s (id=%d)...',
                    $idx + 1,
                    $totalTargets,
                    $target['slug'],
                    $target['id'],
                ));
            }

            $result = $this->collectCard($snapshotId, $target['slug'], $target['id'], $target['url']);
            $exchangersManifest[] = $result['manifest_entry'];

            if ($result['error'] === null) {
                $succeededCount++;
            } else {
                $failedCount++;
                $errors[] = $result['error'];
            }
        }

        $expectedTotal = ($catalogMeta instanceof stdClass && property_exists($catalogMeta, 'total') && is_int($catalogMeta->total))
            ? $catalogMeta->total
            : null;

        $complete = $catalogOk
            && $failedCount === 0
            && count($errors) === 0
            && ($expectedPages === null || count($catalogResponses) === $expectedPages)
            && ($expectedTotal === null || $succeededCount === $expectedTotal);

        $manifest = [
            'snapshot_id' => $snapshotId,
            'mode' => 'catalog',
            'requested_slug' => null,
            'started_at' => $startedAt,
            'finished_at' => CarbonImmutable::now('UTC')->toIso8601String(),
            'status' => $complete ? 'complete' : 'incomplete',
            'complete' => $complete,
            'catalog_pages_expected' => $expectedPages,
            'catalog_pages_fetched' => count($catalogResponses),
            'catalog_total_reported' => $expectedTotal,
            'catalog_responses' => $catalogResponses,
            'catalog_duplicates' => $catalogDuplicates,
            'exchangers_total' => $totalTargets,
            'succeeded_count' => $succeededCount,
            'failed_count' => $failedCount,
            'exchangers' => $exchangersManifest,
            'errors' => $errors,
        ];

        $this->writeJson($snapshotId.'/manifest.json', $manifest);

        return $manifest;
    }

    /**
     * @return array{
     *     manifest_entry: array<string, mixed>,
     *     error: null|array<string, mixed>
     * }
     */
    private function collectCard(string $snapshotId, string $slug, ?int $expectedId, string $url): array
    {
        $cardDir = 'exchangers/'.$slug;
        $rawRelPath = $cardDir.'/response.html';
        $responses = [];
        $httpStatus = null;

        try {
            $fetched = $this->httpClient->fetch($url);
            $httpStatus = $fetched['http_status'];

            // Save raw response body BEFORE attempting any decoding.
            $this->disk->put($snapshotId.'/'.$rawRelPath, $fetched['body']);

            $responses[] = [
                'path' => $rawRelPath,
                'url' => $fetched['final_url'],
                'http_status' => $fetched['http_status'],
                'fetched_at' => $fetched['fetched_at'],
                'sha256' => $fetched['sha256'],
            ];

            if ($fetched['http_status'] !== 200) {
                throw new NadoswapException(sprintf('Ожидался HTTP 200, получен HTTP %d.', $fetched['http_status']));
            }

            $decoded = $this->decoder->decodeFromHtml($fetched['body']);
            $extracted = $this->extractor->extractExchangerCard($decoded, $slug, $expectedId);

            $this->writeJson($snapshotId.'/'.$cardDir.'/profile.json', $extracted['profile']);
            $this->writeJson($snapshotId.'/'.$cardDir.'/trust-signals.json', $extracted['trust_signals']);

            $metadata = [
                'id' => $extracted['id'],
                'name' => $extracted['name'],
                'slug' => $extracted['slug'],
                'url' => $fetched['final_url'],
                'profile_key' => $extracted['profile_key'],
                'signals_key' => $extracted['signals_key'],
                'responses' => $responses,
            ];
            $this->writeJson($snapshotId.'/'.$cardDir.'/metadata.json', $metadata);

            return [
                'manifest_entry' => [
                    'id' => $extracted['id'],
                    'name' => $extracted['name'],
                    'slug' => $extracted['slug'],
                    'url' => $fetched['final_url'],
                    'status' => 'ok',
                    'path' => $cardDir,
                ],
                'error' => null,
            ];
        } catch (Throwable $e) {
            if (count($responses) > 0) {
                $this->writeJson($snapshotId.'/'.$cardDir.'/metadata.json', [
                    'id' => $expectedId,
                    'name' => null,
                    'slug' => $slug,
                    'url' => $url,
                    'error' => $e->getMessage(),
                    'responses' => $responses,
                ]);
            }

            return [
                'manifest_entry' => [
                    'id' => $expectedId,
                    'name' => null,
                    'slug' => $slug,
                    'url' => $url,
                    'status' => 'failed',
                    'path' => $cardDir,
                    'error' => $e->getMessage(),
                ],
                'error' => [
                    'stage' => 'exchanger',
                    'slug' => $slug,
                    'url' => $url,
                    'http_status' => $httpStatus,
                    'reason' => $e->getMessage(),
                    'occurred_at' => CarbonImmutable::now('UTC')->toIso8601String(),
                ],
            ];
        }
    }

    private function generateUniqueSnapshotId(): string
    {
        for ($attempt = 0; $attempt < 10; $attempt++) {
            $id = CarbonImmutable::now('UTC')->format('Ymd-His').'-'.Str::lower(Str::random(6));
            if (! $this->disk->exists($id)) {
                return $id;
            }
        }

        throw new NadoswapException('Не удалось сгенерировать уникальный идентификатор снимка.');
    }

    private function writeJson(string $relativePath, mixed $data): void
    {
        $encoded = json_encode($data, self::JSON_FLAGS);
        $this->disk->put($relativePath, $encoded."\n");
    }
}
