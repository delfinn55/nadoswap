<?php

declare(strict_types=1);

namespace App\Nadoswap;

enum AmlRefund
{
    case Guaranteed;
    case Conditional;
    case DocumentsRequired;
    case Unknown;

    /** Apply reviewed decisions only to the disputed promises in this snapshot. */
    public static function correct(array $card, array $reviews): array
    {
        if ($card['code'] !== 'refund_no_docs' || $card['kyc_refund_aml_no_kyc'] === true) {
            return $card;
        }

        $policy = $reviews[$card['slug']]['policy'] ?? self::Unknown;
        $result = $policy->present($card);
        $card['label'] = $result['label'];
        $card['trust_score'] = $result['score'];
        $card['code'] = match ($policy) {
            self::Guaranteed => 'refund_no_docs',
            self::Conditional => 'conditional',
            self::DocumentsRequired => 'refund_after_docs',
            self::Unknown => 'not_described',
        };
        $card['kyc_refund_aml_no_kyc'] = $policy === self::Unknown ? null : $result['bonus'] === 4;

        return $card;
    }

    /** Replace only the AML component of a published score, exactly once.
     *
     * @param  array{trust_score:int, kyc_refund_aml_no_kyc:?bool}  $card
     * @return array{label:string, bonus:int, score:int}
     */
    public function present(array $card): array
    {
        $oldBonus = $card['kyc_refund_aml_no_kyc'] === true ? 4 : 0;
        $bonus = $this === self::Guaranteed ? 4 : 0;

        return [
            'label' => match ($this) {
                self::Guaranteed => 'Вернут без документов',
                self::Conditional => 'Возврат без документов возможен при определённых условиях',
                self::DocumentsRequired => 'Для возврата нужны документы',
                self::Unknown => 'Условия возврата не подтверждены',
            },
            'bonus' => $bonus,
            'score' => $card['trust_score'] - $oldBonus + $bonus,
        ];
    }
}
