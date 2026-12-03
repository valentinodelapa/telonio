<?php

namespace Dichiarativi\Tests;

use Dichiarativi\Application\Services\Redditi\CalcoloQuadroRc;
use Dichiarativi\Application\Services\Redditi\PuntiCertificazioneUnica;
use PHPUnit\Framework\TestCase;

/**
 * Colonne calcolate del quadro RC secondo le specifiche tecniche del
 * modello Redditi PF 2026 (par. 8.1 premi di risultato, 8.2 mance, 8.3
 * erogazioni in natura, 34.3 e 34.4 lavoro sportivo), con valori
 * calcolati a mano dalle formule.
 */
class QuadroRcTest extends TestCase
{

    public function testPremiDiRisultato(): void
    {
        // premio di 2.000 euro già tassato al 5% dal sostituto (100 euro): nessuna differenza
        $this->assertSame([10 => 0, 11 => 0, 12 => 0, 13 => 0], CalcoloQuadroRc::premi([[1, 0, 2000, 100, 0, 0]], false, true, false));
        // 1.500 euro tassati in via ordinaria: entro la capienza di 3.000 euro (1.000) passano all'imposta sostitutiva, 5% di 3.000 meno 100
        $this->assertSame([10 => 0, 11 => 1000, 12 => 50, 13 => 0], CalcoloQuadroRc::premi([[1, 1500, 2000, 100, 0, 0]], false, true, false));
        // opzione per la tassazione ordinaria: le somme a imposta sostitutiva al reddito, l'imposta trattenuta tra le ritenute
        $this->assertSame([10 => 2000, 11 => 0, 12 => 0, 13 => 100], CalcoloQuadroRc::premi([[1, 0, 2000, 100, 0, 0]], true, false, false));
        // assenza dei requisiti: anche i benefit al reddito
        $this->assertSame([10 => 2500, 11 => 0, 12 => 0, 13 => 100], CalcoloQuadroRc::premi([[1, 0, 2000, 100, 500, 0]], false, true, true));
        // benefit di 3.500 euro con il codice 1: 500 oltre il limite al reddito, capienza esaurita, somme a imposta sostitutiva al reddito
        $this->assertSame([10 => 1500, 11 => 0, 12 => 0, 13 => 50], CalcoloQuadroRc::premi([[1, 0, 1000, 50, 3500, 0]], false, true, false));
        // codice 2 (3.500 euro): limite pari al premio, imposta sul 5% di 3.500 meno 75 trattenuti
        $this->assertSame([10 => 0, 11 => 1500, 12 => 100, 13 => 0], CalcoloQuadroRc::premi([[2, 1500, 2000, 75, 0, 0]], false, true, false));
        // codici 2 e 3 insieme entro 4.000 euro: limite pari alla somma (1.000 + 2.500)
        $this->assertSame([10 => 0, 11 => 1500, 12 => 75, 13 => 0], CalcoloQuadroRc::premi([[2, 0, 1000, 50, 0, 0], [3, 1500, 1000, 50, 0, 0]], false, true, false));
    }

    public function testMance(): void
    {
        // 30% di 20.000 euro di redditi del settore: 6.000 euro agevolabili
        $this->assertSame([8 => 0, 9 => 0, 10 => 0, 11 => 0], CalcoloQuadroRc::mance([[20000, 0, 5000, 250]], false, true, false));
        // 7.000 euro a imposta sostitutiva: 1.000 oltre il limite al reddito, 300 euro di imposta contro 350 trattenuti
        $this->assertSame([8 => 1000, 9 => 0, 10 => 0, 11 => 50], CalcoloQuadroRc::mance([[20000, 0, 7000, 350]], false, true, false));
        // 2.000 euro tassati in via ordinaria entro il limite: escono dal reddito, imposta del 5%
        $this->assertSame([8 => 0, 9 => 2000, 10 => 100, 11 => 0], CalcoloQuadroRc::mance([[20000, 2000, 3000, 150]], false, true, false));
        // tassazione ordinaria
        $this->assertSame([8 => 7000, 9 => 0, 10 => 0, 11 => 350], CalcoloQuadroRc::mance([[20000, 0, 7000, 350]], true, false, false));
    }

    public function testErogazioniInNatura(): void
    {
        // due datori di lavoro, 1.500 euro oltre il limite di 1.000: tutto al reddito
        $this->assertSame([3 => 1500, 4 => 0], CalcoloQuadroRc::erogazioniInNatura([[800, 0], [700, 0]]));
        // con figli a carico (limite 2.000) 1.800 euro: escono i 1.500 tassati dal primo datore di lavoro
        $this->assertSame([3 => 0, 4 => 1500], CalcoloQuadroRc::erogazioniInNatura([[1500, 0], [0, 300]]));
        $this->assertSame([3 => 0, 4 => 0], CalcoloQuadroRc::erogazioniInNatura([[600, 0]]));
    }

    public function testQuotaEsenteSportivi(): void
    {
        // dilettanti nel quadro RC (20.000) e nel quadro LM (10.000): 15.000 ripartiti, due terzi al quadro RC
        $this->assertSame(10000, CalcoloQuadroRc::quotaEsenteSportivi(20000, 0, 10000));
        $this->assertSame(8000, CalcoloQuadroRc::quotaEsenteSportivi(8000, 0, 0));
        // professionisti under 23
        $this->assertSame(15000, CalcoloQuadroRc::quotaEsenteSportivi(0, 18000, 0));
    }

    public function testCodiciDeiPunti(): void
    {
        $this->assertFalse(PuntiCertificazioneUnica::leggi(PuntiCertificazioneUnica::PREMI_CODICE, '4'));
        $this->assertSame(3.0, PuntiCertificazioneUnica::leggi(PuntiCertificazioneUnica::CODICE_PREVIDENZA, '3'));
        $this->assertFalse(PuntiCertificazioneUnica::leggi(PuntiCertificazioneUnica::SPORT_GIORNI, '366'));
        $this->assertSame(count(PuntiCertificazioneUnica::getPunti()), count(array_unique(PuntiCertificazioneUnica::getPunti())));
    }
}
