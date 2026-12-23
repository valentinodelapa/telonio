<?php

namespace Oneri\Application\Enumerations;

enum ModelloPrecompilata: string
{

    case modello730 = '730';
    case redditiPf = 'RPF';

    public function getLabel(): string
    {
        return match ($this) {
            self::modello730 => 'Modello 730 precompilato',
            self::redditiPf => 'Modello Redditi PF precompilato',
        };
    }

    public function getCodiceFornitura(int $annoImposta): string
    {
        $prefisso = match ($this) {
            self::modello730 => 'CRP',
            self::redditiPf => 'CRF',
        };
        return $prefisso . sprintf('%02d', ($annoImposta + 1) % 100);
    }
}
