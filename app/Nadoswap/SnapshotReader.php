<?php

declare(strict_types=1);

namespace App\Nadoswap;

use App\Nadoswap\Exceptions\SnapshotReadException;
use Illuminate\Contracts\Filesystem\Filesystem;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Storage;
use JsonException;

class SnapshotReader
{
    private Filesystem $disk;

    public function __construct(
        private readonly string $snapshotId,
        string $diskName = 'nadoswap',
    ) {
        if ($snapshotId === '' || str_contains($snapshotId, '/') || str_contains($snapshotId, '\\') || str_contains($snapshotId, '..')) {
            throw new SnapshotReadException($snapshotId, 'manifest.json', 'Недопустимый идентификатор снимка.');
        }

        $this->disk = Storage::disk($diskName);
    }

    public static function open(string $snapshotId, string $diskName = 'nadoswap'): self
    {
        return new self($snapshotId, $diskName);
    }

    /**
     * List snapshot IDs currently stored on disk without using the network.
     *
     * @return Collection<int, string>
     */
    public static function availableSnapshots(string $diskName = 'nadoswap'): Collection
    {
        return collect(Storage::disk($diskName)->directories())
            ->sort()
            ->values();
    }

    public function snapshotId(): string
    {
        return $this->snapshotId;
    }

    /**
     * Read and decode manifest.json for this snapshot.
     *
     * @return array<string, mixed>
     */
    public function manifest(): array
    {
        $decoded = $this->readJsonFile('manifest.json');
        if (! is_array($decoded)) {
            throw new SnapshotReadException($this->snapshotId, $this->displayPath('manifest.json'), 'Ожидался JSON-объект manifest.json.');
        }

        return $decoded;
    }

    /**
     * Return a Collection of all exchangers stored in this snapshot with their metadata, profile, and trust signals.
     *
     * Works strictly offline without network requests.
     *
     * @return Collection<int, array{
     *     id: int|null,
     *     name: string|null,
     *     slug: string,
     *     metadata: array<string, mixed>,
     *     profile: array<string, mixed>,
     *     card_label?: string|null,
     *     trust_signals: array<string, mixed>
     * }>
     */
    public function all(bool $withCardLabels = false): Collection
    {
        $manifest = $this->manifest();

        if (! isset($manifest['exchangers']) || ! is_array($manifest['exchangers'])) {
            throw new SnapshotReadException(
                $this->snapshotId,
                $this->displayPath('manifest.json'),
                'Отсутствует или повреждён список exchangers.',
            );
        }

        return collect($manifest['exchangers'])->map(function (mixed $entry, int $index) use ($withCardLabels): array {
            if (! is_array($entry) || ! isset($entry['slug']) || ! is_string($entry['slug']) || $entry['slug'] === '') {
                throw new SnapshotReadException(
                    $this->snapshotId,
                    $this->displayPath('manifest.json'),
                    sprintf('Запись exchangers[%d] не содержит корректный slug.', $index),
                );
            }

            return $this->find($entry['slug'], $withCardLabels);
        })->values();
    }

    /**
     * Load a single exchanger record (metadata, profile, trust_signals) by slug.
     *
     * Works strictly offline without network requests.
     *
     * @return array{
     *     id: int|null,
     *     name: string|null,
     *     slug: string,
     *     metadata: array<string, mixed>,
     *     profile: array<string, mixed>,
     *     card_label?: string|null,
     *     trust_signals: array<string, mixed>
     * }
     */
    public function find(string $slug, bool $withCardLabel = false): array
    {
        $cleanSlug = trim($slug);
        if ($cleanSlug === '' || str_contains($cleanSlug, '/') || str_contains($cleanSlug, '\\') || str_contains($cleanSlug, '..')) {
            throw new SnapshotReadException($this->snapshotId, 'exchangers/'.$slug, 'Недопустимый slug обменника.');
        }

        // Verify the snapshot exists and has a valid manifest before reading card files.
        $this->manifest();

        $base = 'exchangers/'.$cleanSlug;
        $metadata = $this->readJsonFile($base.'/metadata.json');
        $profile = $this->readJsonFile($base.'/profile.json');
        $trustSignals = $this->readJsonFile($base.'/trust-signals.json');

        $card = [
            'id' => isset($metadata['id']) && is_int($metadata['id']) ? $metadata['id'] : (isset($profile['id']) && is_int($profile['id']) ? $profile['id'] : null),
            'name' => isset($metadata['name']) && is_string($metadata['name']) ? $metadata['name'] : (isset($profile['name']) && is_string($profile['name']) ? $profile['name'] : null),
            'slug' => isset($metadata['slug']) && is_string($metadata['slug']) ? $metadata['slug'] : $cleanSlug,
            'metadata' => $metadata,
            'profile' => $profile,
            'trust_signals' => $trustSignals,
        ];

        if ($withCardLabel) {
            // Only the saved page contains the rendered chip, including the refund period.
            $path = $this->snapshotId.'/'.$base.'/response.html';
            $html = $this->disk->exists($path) ? $this->disk->get($path) : null;
            $card['card_label'] = preg_match('~<span\b[^>]*>Проверка KYC и AML:\s*([^<]+)</span>~u', $html ?? '', $match)
                ? trim(html_entity_decode($match[1], ENT_QUOTES | ENT_HTML5, 'UTF-8'))
                : null;
        }

        return $card;
    }

    /**
     * @return array<string, mixed>
     */
    private function readJsonFile(string $relativePath): array
    {
        $diskPath = $this->snapshotId.'/'.$relativePath;
        $displayPath = $this->displayPath($relativePath);

        if (! $this->disk->exists($diskPath)) {
            throw new SnapshotReadException($this->snapshotId, $displayPath, 'Файл не найден.');
        }

        $contents = $this->disk->get($diskPath);
        if ($contents === null || trim($contents) === '') {
            throw new SnapshotReadException($this->snapshotId, $displayPath, 'Файл пуст или недоступен для чтения.');
        }

        try {
            $decoded = json_decode($contents, true, 512, JSON_THROW_ON_ERROR);
        } catch (JsonException $e) {
            throw new SnapshotReadException($this->snapshotId, $displayPath, 'Повреждённый JSON: '.$e->getMessage(), $e);
        }

        if (! is_array($decoded)) {
            throw new SnapshotReadException($this->snapshotId, $displayPath, 'Содержимое файла не является JSON-объектом или массивом.');
        }

        return $decoded;
    }

    private function displayPath(string $relativePath): string
    {
        return 'storage/app/nadoswap/'.$this->snapshotId.'/'.$relativePath;
    }
}
