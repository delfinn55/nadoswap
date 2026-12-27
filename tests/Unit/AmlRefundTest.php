<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Nadoswap\AmlRefund;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class AmlRefundTest extends TestCase
{
    public static function conflicts(): iterable
    {
        $cards = json_decode(file_get_contents(__DIR__.'/../Fixtures/aml-20261227.json'), true, flags: JSON_THROW_ON_ERROR);

        foreach ($cards as $card) {
            if ($card['code'] === 'refund_no_docs' && $card['kyc_refund_aml_no_kyc'] !== true) {
                yield $card['slug'] => [$card];
            }
        }
    }

    #[DataProvider('conflicts')]
    public function test_conditional_refund_never_promises_a_guarantee(array $card): void
    {
        $reviews = require __DIR__.'/../../resources/data/aml-reviews.php';
        $result = $reviews[$card['slug']]['policy']->present($card);

        self::assertSame('Возврат без документов возможен при определённых условиях', $result['label']);
        self::assertSame(0, $result['bonus']);
        self::assertSame($card['trust_score'], $result['score']);
    }

    public function test_snapshot_contains_all_four_cases(): void
    {
        self::assertSame(['onemoment', 'catchange', 'metka', 'crystalmoney'], array_keys(iterator_to_array(self::conflicts())));
    }

    public function test_catalogue_keeps_the_other_seventy_cards_unchanged(): void
    {
        $cards = json_decode(file_get_contents(__DIR__.'/../Fixtures/aml-20261227.json'), true, flags: JSON_THROW_ON_ERROR);
        $reviews = require __DIR__.'/../../resources/data/aml-reviews.php';
        self::assertCount(74, $cards);
        $kept = $promises = 0;

        foreach ($cards as $card) {
            $policy = $reviews[$card['slug']]['policy'] ?? null;
            $fixed = $policy?->applyTo($card) ?? $card;
            if ($policy === null) {
                self::assertSame($card, $fixed);
                $kept++;
            }
            if (str_starts_with(mb_strtolower($fixed['label']), 'вернут без документов')) {
                self::assertTrue($fixed['kyc_refund_aml_no_kyc']);
                $promises++;
            }
            self::assertSame($fixed, $policy?->applyTo($fixed) ?? $fixed);
            if ($card['slug'] === 'cyber-money') {
                // The reverse case is a separate preview, outside the four-card migration.
                $preview = AmlRefund::ServiceDecides->applyTo($card);
                self::assertSame('решает сервис', $preview['label']);
                self::assertSame('service_decides', $preview['code']);
                self::assertFalse($preview['kyc_refund_aml_no_kyc']);
                self::assertSame(71, $preview['trust_score']);
                self::assertSame($preview, AmlRefund::ServiceDecides->applyTo($preview));
            }
        }

        self::assertSame(70, $kept);
        self::assertSame(13, $promises);
    }

    public function test_only_a_guarantee_earns_four_points_and_it_is_never_counted_twice(): void
    {
        foreach ([null, false, true] as $old) {
            $card = ['trust_score' => $old ? 81 : 77, 'kyc_refund_aml_no_kyc' => $old];

            foreach (AmlRefund::cases() as $policy) {
                $result = $policy->present($card);
                $guaranteed = $policy === AmlRefund::Guaranteed;
                self::assertSame($guaranteed, $result['label'] === 'Вернут без документов');
                self::assertSame($guaranteed ? 4 : 0, $result['bonus']);
                self::assertSame($guaranteed ? 81 : 77, $result['score']);

                $fixed = $policy->applyTo($card);
                self::assertSame($guaranteed, $fixed['code'] === 'refund_no_docs');
                self::assertSame($guaranteed, $fixed['kyc_refund_aml_no_kyc'] === true);
                self::assertSame($fixed, $policy->applyTo($fixed));
            }
        }
    }
}
