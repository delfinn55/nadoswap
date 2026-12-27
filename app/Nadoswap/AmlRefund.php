<?php

declare(strict_types=1);

namespace App\Nadoswap;

enum AmlRefund
{
    case Guaranteed;
    case Conditional;
    case ServiceDecides;
    case DocumentsRequired;
    case Unknown;

    private const BONUS = 4;

    /** Apply a reviewed policy regardless of the previous label or bonus. */
    public function applyTo(array $card): array
    {
        $result = $this->present($card);
        $card['label'] = $result['label'];
        $card['trust_score'] = $result['score'];
        $card['code'] = $result['code'];
        $card['kyc_refund_aml_no_kyc'] = $result['guaranteed'];

        return $card;
    }

    /**
     * Replace only the AML component of a published score, exactly once.
     *
     * @param  array{trust_score:int, kyc_refund_aml_no_kyc:?bool}  $card
     * @return array{label:string, code:string, guaranteed:?bool, bonus:int, score:int}
     */
    public function present(array $card): array
    {
        [$label, $code, $guaranteed] = match ($this) {
            self::Guaranteed => ['Вернут без документов', 'refund_no_docs', true],
            self::Conditional => ['Возврат без документов возможен при определённых условиях', 'conditional', false],
            self::ServiceDecides => ['решает сервис', 'service_decides', false],
            self::DocumentsRequired => ['Для возврата нужны документы', 'refund_after_docs', false],
            self::Unknown => ['Условия возврата не подтверждены', 'not_described', null],
        };

        $oldBonus = $card['kyc_refund_aml_no_kyc'] === true ? self::BONUS : 0;
        $bonus = $guaranteed === true ? self::BONUS : 0;

        return [
            'label' => $label,
            'code' => $code,
            'guaranteed' => $guaranteed,
            'bonus' => $bonus,
            'score' => $card['trust_score'] - $oldBonus + $bonus,
        ];
    }
}
