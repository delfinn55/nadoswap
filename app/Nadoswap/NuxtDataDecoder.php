<?php

declare(strict_types=1);

namespace App\Nadoswap;

use App\Nadoswap\Exceptions\NadoswapException;
use JsonException;
use stdClass;

class NuxtDataDecoder
{
    private const UNDEFINED_SENTINEL = '__NUXT_UNDEFINED_SENTINEL__';

    /**
     * Extract and hydrate the __NUXT_DATA__ JSON payload from an HTML document.
     *
     * Uses stdClass for JSON objects and PHP arrays for JSON arrays so that
     * empty objects ({}) remain distinct from empty arrays ([]), missing keys
     * remain distinct from null, and scalar types are preserved verbatim.
     */
    public function decodeFromHtml(string $html): mixed
    {
        if (! preg_match('/<script\b[^>]*\bid=["\']__NUXT_DATA__["\'][^>]*>(.*?)<\/script>/si', $html, $matches)) {
            throw new NadoswapException('Блок <script id="__NUXT_DATA__"> не найден в HTML-ответе.');
        }

        return $this->decodeJson($matches[1]);
    }

    public function decodeJson(string $json): mixed
    {
        try {
            $raw = json_decode($json, false, 512, JSON_THROW_ON_ERROR);
        } catch (JsonException $e) {
            throw new NadoswapException('Ошибка декодирования JSON из __NUXT_DATA__: '.$e->getMessage(), 0, $e);
        }

        if (! is_array($raw) || count($raw) === 0) {
            throw new NadoswapException('Полезная нагрузка __NUXT_DATA__ не является непустым JSON-массивом.');
        }

        $cache = [];
        $resolving = [];

        return $this->hydrate($raw, 0, $cache, $resolving);
    }

    /**
     * @param  array<int, mixed>  $raw
     * @param  array<int, mixed>  $cache
     * @param  array<int, bool>  $resolving
     */
    private function hydrate(array &$raw, int $index, array &$cache, array &$resolving): mixed
    {
        if ($index < 0) {
            return match ($index) {
                -1 => self::UNDEFINED_SENTINEL,
                -5 => 0,
                default => null,
            };
        }

        if (array_key_exists($index, $cache)) {
            return $cache[$index];
        }

        if (! array_key_exists($index, $raw)) {
            throw new NadoswapException(sprintf('Ссылка __NUXT_DATA__ указывает на несуществующий индекс %d.', $index));
        }

        if (isset($resolving[$index])) {
            return null;
        }

        $resolving[$index] = true;
        $value = $raw[$index];

        try {
            if ($value instanceof stdClass) {
                $object = new stdClass;
                $cache[$index] = $object;

                foreach (get_object_vars($value) as $key => $refIndex) {
                    if (! is_int($refIndex)) {
                        $object->{$key} = $refIndex;

                        continue;
                    }

                    $resolved = $this->hydrate($raw, $refIndex, $cache, $resolving);
                    if ($resolved === self::UNDEFINED_SENTINEL) {
                        continue;
                    }

                    $object->{$key} = $resolved;
                }

                return $object;
            }

            if (is_array($value)) {
                if (count($value) > 0 && is_string($value[0])) {
                    $resolved = $this->hydrateTagged($raw, $value, $cache, $resolving);
                    $cache[$index] = $resolved;

                    return $resolved;
                }

                $list = [];
                foreach ($value as $itemRef) {
                    if (! is_int($itemRef)) {
                        $list[] = $itemRef;

                        continue;
                    }

                    $resolved = $this->hydrate($raw, $itemRef, $cache, $resolving);
                    $list[] = $resolved === self::UNDEFINED_SENTINEL ? null : $resolved;
                }

                $cache[$index] = $list;

                return $list;
            }

            $cache[$index] = $value;

            return $value;
        } finally {
            unset($resolving[$index]);
        }
    }

    /**
     * @param  array<int, mixed>  $raw
     * @param  array<int, mixed>  $tuple
     * @param  array<int, mixed>  $cache
     * @param  array<int, bool>  $resolving
     */
    private function hydrateTagged(array &$raw, array $tuple, array &$cache, array &$resolving): mixed
    {
        $tag = $tuple[0];

        if (in_array($tag, ['Reactive', 'ShallowReactive', 'Ref', 'ShallowRef', 'NuxtError'], true)) {
            $ref = $tuple[1] ?? -1;
            if (! is_int($ref)) {
                return $ref;
            }

            $resolved = $this->hydrate($raw, $ref, $cache, $resolving);

            return $resolved === self::UNDEFINED_SENTINEL ? null : $resolved;
        }

        if (in_array($tag, ['EmptyRef', 'EmptyShallowRef'], true)) {
            $rawValue = $tuple[1] ?? '_';
            if ($rawValue === '_' || $rawValue === null) {
                return null;
            }

            try {
                return json_decode((string) $rawValue, false, 512, JSON_THROW_ON_ERROR);
            } catch (JsonException) {
                return $rawValue;
            }
        }

        if (in_array($tag, ['Date', 'URL', 'BigInt'], true)) {
            return $tuple[1] ?? null;
        }

        if ($tag === 'RegExp') {
            $pattern = (string) ($tuple[1] ?? '');
            $flags = (string) ($tuple[2] ?? '');

            return '/'.$pattern.'/'.$flags;
        }

        if ($tag === 'Set') {
            $items = [];
            $count = count($tuple);
            for ($i = 1; $i < $count; $i++) {
                $ref = $tuple[$i];
                $resolved = is_int($ref) ? $this->hydrate($raw, $ref, $cache, $resolving) : $ref;
                $items[] = $resolved === self::UNDEFINED_SENTINEL ? null : $resolved;
            }

            return $items;
        }

        if ($tag === 'Map') {
            $map = new stdClass;
            $count = count($tuple);
            for ($i = 1; $i + 1 < $count; $i += 2) {
                $keyRef = $tuple[$i];
                $valRef = $tuple[$i + 1];
                $key = is_int($keyRef) ? $this->hydrate($raw, $keyRef, $cache, $resolving) : $keyRef;
                $val = is_int($valRef) ? $this->hydrate($raw, $valRef, $cache, $resolving) : $valRef;
                if ($val === self::UNDEFINED_SENTINEL) {
                    continue;
                }
                $map->{(string) $key} = $val;
            }

            return $map;
        }

        if (count($tuple) === 2 && is_int($tuple[1])) {
            $resolved = $this->hydrate($raw, $tuple[1], $cache, $resolving);

            return $resolved === self::UNDEFINED_SENTINEL ? null : $resolved;
        }

        return $tuple;
    }
}
