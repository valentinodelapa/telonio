<?php

namespace Dichiarativi\Application\Services\Modello730;

use Dichiarativi\Application\Entities\Dichiarazione;
use Dichiarativi\Application\Entities\ModuloDichiarazione;
use Dichiarativi\Application\Entities\ValoreDichiarazione;
use Dichiarativi\Application\Enumerations\ModelloDichiarativo;
use Dichiarativi\Application\Models\ModuloDichiarazioneModel;
use Dichiarativi\Application\Models\ValoreDichiarazioneModel;
use SismaFramework\Orm\HelperClasses\DataMapper;

/**
 * Versioni successive di un 730 presentato: 730 integrativo (codice 1 nella
 * casella "730 integrativo", da cambiare nel frontespizio per i codici 2 e
 * 3), 730 rettificativo (codice 1 nella casella "730 rettificativo") e
 * comunicazione dei dati rettificati del CAF o del professionista. Ognuna è
 * una copia del 730 con frontespizio, quadri e moduli (nella congiunta
 * anche del 730 del coniuge), collegata al 730 originario e riproposta.
 */
final class Versioni730
{

    public const TIPI = ['integrativo', 'rettificativo', 'comunicazione'];

    public function __construct(private DataMapper $dataMapper = new DataMapper())
    {

    }

    /**
     * Motivo per cui dal 730 non si può creare la versione, null se si può.
     */
    public function getImpedimento(Dichiarazione $dichiarazione, string $tipo): ?string
    {
        $altra = (new Proposta730($this->dataMapper))->getAltraDichiarazione($dichiarazione);
        return match (true) {
            $dichiarazione->modello !== ModelloDichiarativo::modello730 => 'Il 730 integrativo, rettificativo e la comunicazione dei dati rettificati si creano da un modello 730.',
            in_array($tipo, self::TIPI, true) === false => 'Tipo di 730 non previsto.',
            $dichiarazione->isModificabile() => 'Il 730 è in bozza: si integra o si rettifica un 730 presentato (segnalalo come presentato).',
            ($altra !== null) && ($dichiarazione->dichiarazioneConiuge === null) => 'È il 730 del coniuge nella dichiarazione congiunta: crea la nuova versione dal 730 del dichiarante.',
            default => null,
        };
    }

    /**
     * @throws \InvalidArgumentException se dal 730 non si può creare la versione
     */
    public function crea(Dichiarazione $dichiarazione, string $tipo): Dichiarazione
    {
        $impedimento = $this->getImpedimento($dichiarazione, $tipo);
        if ($impedimento !== null) {
            throw new \InvalidArgumentException($impedimento);
        }
        $proposta = new Proposta730($this->dataMapper);
        $altra = $proposta->getAltraDichiarazione($dichiarazione);
        $primaTransazione = $this->dataMapper->startTransaction();
        $coniuge = $altra === null ? null : $this->copia($altra, $tipo);
        $copia = $this->copia($dichiarazione, $tipo);
        $copia->dichiarazioneConiuge = $coniuge;
        $this->dataMapper->save($copia);
        if ($coniuge !== null) {
            $proposta->proponi($coniuge);
        }
        $proposta->proponi($copia);
        $this->dataMapper->commitTransaction($primaTransazione);
        return $copia;
    }

    /**
     * Copia del 730 in bozza, con i valori dei quadri e i moduli.
     */
    private function copia(Dichiarazione $originale, string $tipo): Dichiarazione
    {
        $copia = new Dichiarazione($this->dataMapper);
        foreach (['studio', 'soggetto', 'modello', 'anno', 'tipologia', 'dichiarante', 'codiceCarica', 'intermediario', 'impegno', 'dataImpegno', 'flagConferma',
            'vistoProfessionista', 'vistoCaf', 'vistoResponsabileCaf', 'annotazioni', 'ottoPerMille', 'finalitaStato', 'cinquePerMille', 'beneficiarioCinquePerMille',
            'duePerMille', 'sostituto', 'senzaSostituto', 'dataConsegna', 'codiceIntegrativo', 'codiceRettificativo', 'associazioneProfessionale', 'numeroAlboCaf',
            'societaServiziCaf', 'sedePerifericaCaf'] as $proprieta) {
            $copia->$proprieta = $originale->$proprieta;
        }
        $copia->dichiarazioneOriginale = $originale;
        if ($tipo === 'integrativo') {
            $copia->codiceIntegrativo = 1;
            $copia->codiceRettificativo = null;
        } elseif ($tipo === 'rettificativo') {
            $copia->codiceRettificativo = 1;
        } else {
            $copia->comunicazioneRettificati = true;
            $copia->codiceIntegrativo = null;
            $copia->codiceRettificativo = null;
        }
        $this->dataMapper->save($copia);
        foreach ((new ValoreDichiarazioneModel($this->dataMapper))->getValori($originale) as $valore) {
            $nuovo = new ValoreDichiarazione($this->dataMapper);
            $nuovo->dichiarazione = $copia;
            $nuovo->modulo = $valore->modulo;
            $nuovo->codice = $valore->codice;
            $nuovo->valore = $valore->valore;
            $nuovo->manuale = $valore->manuale;
            $this->dataMapper->save($nuovo);
        }
        foreach ((new ModuloDichiarazioneModel($this->dataMapper))->getModuli($originale) as $modulo) {
            $nuovo = new ModuloDichiarazione($this->dataMapper);
            foreach (['numero', 'tipo', 'soggettoFonte', 'dataOperazione', 'descrizione', 'attivita'] as $proprieta) {
                $nuovo->$proprieta = $modulo->$proprieta;
            }
            $nuovo->dichiarazione = $copia;
            $this->dataMapper->save($nuovo);
        }
        return $copia;
    }
}
