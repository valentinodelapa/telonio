<?php

namespace Oneri\Application\Services\Telematico;

final class TracciatoRichiestaPrecompilata
{

    public const RECORD_A = [
        'tipoRecord' => [1, 1, 'AN'],
        'codiceFornitura' => [16, 5, 'AN'],
        'tipoFornitore' => [21, 2, 'NU'],
        'codiceFiscaleFornitore' => [23, 16, 'AN'],
        'fillerInvii' => [522, 4, 'NU'],
        'fillerProgressivo' => [526, 4, 'NU'],
    ];
    public const RECORD_B = [
        'tipoRecord' => [1, 1, 'AN'],
        'codiceFiscaleRichiedente' => [2, 16, 'AN'],
        'progressivoModulo' => [18, 8, 'NU'],
        'tipoRichiedente' => [91, 1, 'NU'],
        'cognome' => [92, 24, 'AN'],
        'nome' => [116, 20, 'AN'],
        'denominazione' => [136, 60, 'AN'],
        'cellulare' => [196, 12, 'AN'],
        'email' => [208, 50, 'AN'],
        'protocolloAnnullamento' => [258, 17, 'NU'],
        'progressivoAnnullamento' => [275, 6, 'NU'],
        'numeroRichieste' => [281, 4, 'NU'],
        'impegnoRiservatezza' => [285, 1, 'NU'],
    ];
    public const RECORD_C = [
        'tipoRecord' => [1, 1, 'AN'],
        'codiceFiscaleRichiedente' => [2, 16, 'AN'],
        'progressivoModulo' => [18, 8, 'NU'],
        'campiNonPosizionali' => [90, 1800, 'AN'],
    ];
    public const RECORD_Z = [
        'tipoRecord' => [1, 1, 'AN'],
        'numeroRecordB' => [16, 9, 'NU'],
        'numeroRecordC' => [25, 9, 'NU'],
    ];
    public const ELEMENTI_PER_RECORD = 75;
    public const CONTRIBUENTI_PER_MODULO = 10;
    public const CONTRIBUENTI_PER_RICHIESTA = 2500;
}
