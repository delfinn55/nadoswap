<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Nadoswap\Exceptions\SnapshotReadException;
use App\Nadoswap\SnapshotReader;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\View\View;

class ExchangerSnapshotController extends Controller
{
    public function index(Request $request): View
    {
        $requestedSnapshot = $request->query('snapshot');

        return view(
            'exchangers.index',
            $this->buildViewData(is_string($requestedSnapshot) ? $requestedSnapshot : null)
        );
    }

    /**
     * @return array{
     *     snapshots: Collection<int, array<string, mixed>>,
     *     selectedSnapshotId: string|null,
     *     olderSnapshotId: string|null,
     *     newerSnapshotId: string|null,
     *     manifest: array<string, mixed>|null,
     *     rows: Collection<int, array<string, mixed>>,
     *     readError: string|null
     * }
     */
    public function buildViewData(?string $requestedSnapshot = null, string $diskName = 'nadoswap'): array
    {
        $availableIds = SnapshotReader::availableSnapshots($diskName)->reverse()->values();

        $snapshots = $availableIds->map(function (string $id) use ($diskName): array {
            try {
                $reader = SnapshotReader::open($id, $diskName);
                $manifest = $reader->manifest();
                try {
                    $averageScore = $reader->all()
                        ->map(fn (array $item) => $this->mapRow($item)['trust_score'])
                        ->filter(fn ($value) => is_numeric($value))
                        ->avg();
                } catch (SnapshotReadException) {
                    $averageScore = null;
                }

                return [
                    'id' => $id,
                    'mode' => (string) ($manifest['mode'] ?? 'unknown'),
                    'status' => (string) ($manifest['status'] ?? 'unknown'),
                    'complete' => (bool) ($manifest['complete'] ?? false),
                    'exchangers_total' => (int) ($manifest['exchangers_total'] ?? 0),
                    'average_score' => $averageScore,
                    'started_at' => (string) ($manifest['started_at'] ?? ''),
                    'finished_at' => (string) ($manifest['finished_at'] ?? ''),
                    'error' => null,
                ];
            } catch (SnapshotReadException $e) {
                return [
                    'id' => $id,
                    'mode' => 'unknown',
                    'status' => 'error',
                    'complete' => false,
                    'exchangers_total' => 0,
                    'average_score' => null,
                    'started_at' => '',
                    'finished_at' => '',
                    'error' => $e->getMessage(),
                ];
            }
        });

        $selectedId = is_string($requestedSnapshot) && trim($requestedSnapshot) !== ''
            ? trim($requestedSnapshot)
            : $this->pickDefaultSnapshotId($snapshots);

        $manifest = null;
        $rows = collect();
        $readError = null;

        if ($selectedId !== null) {
            try {
                $reader = SnapshotReader::open($selectedId, $diskName);
                $manifest = $reader->manifest();
                $rows = $reader->all(withCardLabels: true)
                    ->map(fn (array $item): array => $this->mapRow($item))
                    ->sortBy([
                        fn (array $a, array $b): int => ($b['trust_score'] ?? -1) <=> ($a['trust_score'] ?? -1),
                        fn (array $a, array $b): int => strcmp((string) ($a['name'] ?? ''), (string) ($b['name'] ?? '')),
                    ])
                    ->values();
            } catch (SnapshotReadException $e) {
                $readError = $e->getMessage();
            }
        }

        $selectedIndex = $selectedId !== null
            ? $snapshots->search(fn (array $s): bool => $s['id'] === $selectedId)
            : false;

        $newerSnapshotId = is_int($selectedIndex) && $selectedIndex > 0
            ? $snapshots->get($selectedIndex - 1)['id']
            : null;

        $olderSnapshotId = is_int($selectedIndex) && $selectedIndex < $snapshots->count() - 1
            ? $snapshots->get($selectedIndex + 1)['id']
            : null;

        return [
            'snapshots' => $snapshots,
            'selectedSnapshotId' => $selectedId,
            'olderSnapshotId' => $olderSnapshotId,
            'newerSnapshotId' => $newerSnapshotId,
            'manifest' => $manifest,
            'rows' => $rows,
            'readError' => $readError,
        ];
    }

    /**
     * @param  Collection<int, array<string, mixed>>  $snapshots
     */
    private function pickDefaultSnapshotId(Collection $snapshots): ?string
    {
        $preferred = $snapshots->first(
            fn (array $s): bool => $s['mode'] === 'catalog' && $s['complete'] === true
        );

        if ($preferred !== null) {
            return $preferred['id'];
        }

        $catalog = $snapshots->first(fn (array $s): bool => $s['mode'] === 'catalog');
        if ($catalog !== null) {
            return $catalog['id'];
        }

        $first = $snapshots->first();

        return $first !== null ? $first['id'] : null;
    }

    /**
     * @param  array<string, mixed>  $item
     * @return array<string, mixed>
     */
    private function mapRow(array $item): array
    {
        $profile = is_array($item['profile'] ?? null) ? $item['profile'] : [];
        $signals = is_array($item['trust_signals'] ?? null) ? $item['trust_signals'] : [];
        $canonical = is_array($signals['canonical_signals'] ?? null) ? $signals['canonical_signals'] : [];
        $amlCheck = is_array($profile['refund_info']['aml_check'] ?? null) ? $profile['refund_info']['aml_check'] : [];
        $kycInfo = is_array($profile['kyc_info'] ?? null) ? $profile['kyc_info'] : [];
        $scoreChanges = is_array($signals['score_changes'] ?? null) ? $signals['score_changes'] : [];

        return [
            'id' => $item['id'] ?? ($profile['id'] ?? null),
            'name' => $item['name'] ?? ($profile['name'] ?? $item['slug']),
            'slug' => $item['slug'] ?? '',
            'domain_name' => $profile['domain_name'] ?? null,
            'city' => $profile['city'] ?? null,
            'trust_score' => $profile['trust_score'] ?? ($canonical['trust_score'] ?? null),
            'trust_tier' => $profile['trust_tier'] ?? null,
            'refund_label' => $profile['refund']['label'] ?? null,
            'refund_tone' => $profile['refund']['tone'] ?? null,
            'refund_coverage_score' => $profile['refund_info']['coverage_score'] ?? ($canonical['refund_coverage_score'] ?? null),
            'refund_fee_max_pct' => $amlCheck['refund_fee_max_pct'] ?? ($profile['refund_info']['fee_max_pct'] ?? null),
            'kyc_label' => $profile['kyc']['label'] ?? null,
            'kyc_tone' => $profile['kyc']['tone'] ?? null,
            'kyc_mode' => $kycInfo['mode'] ?? ($canonical['kyc_mode'] ?? null),
            'card_label' => $item['card_label'] ?? null,
            'aml_label' => $profile['aml']['label'] ?? null,
            'aml_tone' => $profile['aml']['tone'] ?? null,
            'aml_code' => $amlCheck['code'] ?? null,
            'aml_no_docs' => $amlCheck['aml_no_docs'] ?? null,
            'kyc_info_refund_aml_no_kyc' => array_key_exists('refund_aml_no_kyc', $kycInfo) ? $kycInfo['refund_aml_no_kyc'] : '__missing__',
            'canonical_kyc_refund_aml_no_kyc' => array_key_exists('kyc_refund_aml_no_kyc', $canonical) ? $canonical['kyc_refund_aml_no_kyc'] : '__missing__',
            'total_reviews' => $canonical['total_reviews_count'] ?? null,
            'negative_30d' => $canonical['negative_reviews_last_30d'] ?? null,
            'open_disputes' => $canonical['open_disputes_count'] ?? ($profile['open_disputes'] ?? null),
            'on_bestchange' => $canonical['on_bestchange'] ?? null,
            'score_changes_count' => count($scoreChanges),
            'last_score_change_date' => isset($scoreChanges[0]['date']) && is_string($scoreChanges[0]['date'])
                ? substr($scoreChanges[0]['date'], 0, 10)
                : null,
        ];
    }
}
