<?php

declare(strict_types=1);

namespace App\Nadoswap;

// Reconstructed from the public fields. Load only with PHPUnit --bootstrap.
enum AmlRefund
{
    case Guaranteed;
    case Conditional;
    case DocumentsRequired;
    case Unknown;

    public function present(array $card): array
    {
        return [
            'label' => $card['label'],
            'bonus' => $card['kyc_refund_aml_no_kyc'] === true ? 4 : 0,
            'score' => $card['trust_score'],
        ];
    }
}
