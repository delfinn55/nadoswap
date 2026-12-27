<?php

declare(strict_types=1);

namespace App\Nadoswap;

use App\Nadoswap\Exceptions\NadoswapException;
use stdClass;

class ExchangerPayloadExtractor
{
    /**
     * Extract catalog page items and pagination metadata from a decoded __NUXT_DATA__ root.
     *
     * @return array{key: string, meta: stdClass, items: array<int, stdClass>}
     */
    public function extractCatalogPage(mixed $nuxtRoot): array
    {
        $data = $this->requireDataObject($nuxtRoot);

        $catalogKey = null;
        $catalogPayload = null;

        foreach (get_object_vars($data) as $key => $value) {
            if (! str_starts_with($key, 'exchangers-catalog-')) {
                continue;
            }

            if ($value instanceof stdClass && property_exists($value, 'data') && is_array($value->data)) {
                $catalogKey = $key;
                $catalogPayload = $value;
                break;
            }
        }

        if ($catalogKey === null || $catalogPayload === null) {
            throw new NadoswapException('В __NUXT_DATA__ каталога не найден ключ exchangers-catalog-*.');
        }

        $meta = property_exists($catalogPayload, 'meta') && $catalogPayload->meta instanceof stdClass
            ? $catalogPayload->meta
            : new stdClass;

        $items = [];
        foreach ($catalogPayload->data as $idx => $item) {
            if (! $item instanceof stdClass) {
                throw new NadoswapException(sprintf('Элемент каталога #%d не является объектом.', $idx));
            }

            if (! property_exists($item, 'id') || ! property_exists($item, 'slug') || ! is_string($item->slug) || $item->slug === '') {
                throw new NadoswapException(sprintf('У элемента каталога #%d отсутствуют обязательные поля id/slug.', $idx));
            }

            $items[] = $item;
        }

        return [
            'key' => $catalogKey,
            'meta' => $meta,
            'items' => $items,
        ];
    }

    /**
     * Extract the exact exchanger profile and trust signals for the requested slug/ID.
     *
     * Never falls back to the "similar" exchangers list.
     *
     * @return array{
     *     id: int,
     *     name: string,
     *     slug: string,
     *     profile_key: string,
     *     signals_key: string,
     *     profile: stdClass,
     *     trust_signals: stdClass
     * }
     */
    public function extractExchangerCard(mixed $nuxtRoot, string $expectedSlug, ?int $expectedId = null): array
    {
        $data = $this->requireDataObject($nuxtRoot);
        $normalizedExpectedSlug = strtolower(trim($expectedSlug));

        $profileKey = $this->findProfileKey($data, $normalizedExpectedSlug);
        if ($profileKey === null) {
            throw new NadoswapException(
                sprintf('В __NUXT_DATA__ не найден ключ профиля для slug "%s".', $expectedSlug)
            );
        }

        $profileContainer = $data->{$profileKey};
        if (! $profileContainer instanceof stdClass || ! property_exists($profileContainer, 'data') || ! $profileContainer->data instanceof stdClass) {
            throw new NadoswapException(
                sprintf('Ключ "%s" не содержит объект data с профилем обменника.', $profileKey)
            );
        }

        $profile = $profileContainer->data;

        if (! property_exists($profile, 'id') || ! is_int($profile->id)) {
            throw new NadoswapException(sprintf('В профиле "%s" отсутствует целочисленный id.', $profileKey));
        }

        if (! property_exists($profile, 'slug') || ! is_string($profile->slug) || $profile->slug === '') {
            throw new NadoswapException(sprintf('В профиле "%s" отсутствует строковый slug.', $profileKey));
        }

        if (strtolower($profile->slug) !== $normalizedExpectedSlug) {
            throw new NadoswapException(sprintf(
                'Несовпадение slug профиля: ожидался "%s", получен "%s" (ключ "%s").',
                $expectedSlug,
                $profile->slug,
                $profileKey,
            ));
        }

        if ($expectedId !== null && $profile->id !== $expectedId) {
            throw new NadoswapException(sprintf(
                'Несовпадение ID профиля для "%s": ожидался %d, получен %d.',
                $expectedSlug,
                $expectedId,
                $profile->id,
            ));
        }

        $exchangerId = $profile->id;
        $signalsKey = 'trust-signals-'.$exchangerId;

        if (! property_exists($data, $signalsKey)) {
            throw new NadoswapException(
                sprintf('В __NUXT_DATA__ отсутствует ключ "%s" для обменника "%s".', $signalsKey, $profile->slug)
            );
        }

        $trustSignals = $data->{$signalsKey};
        if (! $trustSignals instanceof stdClass) {
            throw new NadoswapException(
                sprintf('Ключ "%s" не содержит объект сигналов для обменника "%s".', $signalsKey, $profile->slug)
            );
        }

        if (property_exists($trustSignals, 'exchanger_id') && $trustSignals->exchanger_id !== null && (int) $trustSignals->exchanger_id !== $exchangerId) {
            throw new NadoswapException(sprintf(
                'Несовпадение exchanger_id в "%s": ожидался %d, получен %s.',
                $signalsKey,
                $exchangerId,
                (string) $trustSignals->exchanger_id,
            ));
        }

        $name = property_exists($profile, 'name') && is_string($profile->name)
            ? $profile->name
            : $profile->slug;

        return [
            'id' => $exchangerId,
            'name' => $name,
            'slug' => $profile->slug,
            'profile_key' => $profileKey,
            'signals_key' => $signalsKey,
            'profile' => $profile,
            'trust_signals' => $trustSignals,
        ];
    }

    private function requireDataObject(mixed $nuxtRoot): stdClass
    {
        if (! $nuxtRoot instanceof stdClass || ! property_exists($nuxtRoot, 'data') || ! $nuxtRoot->data instanceof stdClass) {
            throw new NadoswapException('Декодированный объект __NUXT_DATA__ не содержит секцию data.');
        }

        return $nuxtRoot->data;
    }

    private function findProfileKey(stdClass $data, string $normalizedSlug): ?string
    {
        $preferred = 'exchanger-catalog-profile-'.$normalizedSlug.'-ru';
        if (property_exists($data, $preferred)) {
            return $preferred;
        }

        $prefix = 'exchanger-catalog-profile-'.$normalizedSlug.'-';
        foreach (array_keys(get_object_vars($data)) as $key) {
            if (strtolower($key) === $preferred || str_starts_with(strtolower($key), $prefix)) {
                return $key;
            }
        }

        return null;
    }
}
