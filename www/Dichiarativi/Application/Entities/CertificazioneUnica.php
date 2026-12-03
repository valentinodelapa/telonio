<?php

namespace Dichiarativi\Application\Entities;

use Anagrafica\Application\Entities\Soggetto;
use SismaFramework\Orm\CustomTypes\SismaDate;
use SismaFramework\Orm\ExtendedClasses\ReferencedEntity;
use Telonio\Application\Entities\Studio;

/**
 * Certificazione Unica (lavoro dipendente, pensione e assimilati) ricevuta
 * dal contribuente per l'anno d'imposta: i dati sono nei punti della
 * certificazione (ValoreCertificazioneUnica, vedi
 * Services\Redditi\PuntiCertificazioneUnica) e alimentano il quadro RC, le
 * ritenute del rigo RN33 e le addizionali trattenute del quadro RV.
 *
 * Date di inizio e di cessazione del rapporto di lavoro (punti 8 e 9;
 * senza cessazione il lavoratore è in forza al 31 dicembre, punto 10): con
 * più certificazioni i giorni dei periodi contemporanei si contano una volta
 * sola nel rigo RC6 (istruzioni Redditi PF 2026).
 *
 * Una certificazione "conguagliata" è compresa in quella del sostituto
 * che ha effettuato il conguaglio e non si riporta nella dichiarazione.
 */
class CertificazioneUnica extends ReferencedEntity
{

    protected int $id;
    protected Studio $studio;
    protected Soggetto $soggetto;
    protected int $annoImposta;
    protected string $codiceFiscaleSostituto;
    protected string $denominazioneSostituto;
    protected bool $conguagliata = false;
    protected ?SismaDate $inizioRapporto = null;
    protected ?SismaDate $cessazioneRapporto = null;
    protected ?string $note = null;

    #[\Override]
    protected function setEncryptedProperties(): void
    {

    }

    #[\Override]
    protected function setPropertyDefaultValue(): void
    {

    }
}
