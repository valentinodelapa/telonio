<?php

namespace Oneri\Application\Services;

use Oneri\Application\Entities\RaccoltaDocumenti;
use Oneri\Application\Models\DocumentoRichiestoModel;
use Oneri\Application\Models\RaccoltaDocumentiModel;
use SismaFramework\Orm\BaseClasses\BaseEntity;
use SismaFramework\Orm\CustomTypes\SismaDate;
use SismaFramework\Orm\HelperClasses\DataMapper;
use Telonio\Application\Entities\Studio;
use Telonio\Application\Enumerations\ModuloSuite;
use Telonio\Application\Interfaces\FonteScadenze;
use Telonio\Application\Services\Scadenza;

class ScadenzeModulo implements FonteScadenze
{

    public function __construct(private DataMapper $dataMapper = new DataMapper())
    {

    }

    #[\Override]
    public function getScadenze(Studio $studio, SismaDate $dal, SismaDate $al, ?BaseEntity $soggetto = null): array
    {
        $model = new RaccoltaDocumentiModel($this->dataMapper);
        $raccolte = $soggetto === null ? $model->getPerStudio($studio) : $model->getBySoggetto($soggetto);
        $scadenze = [];
        foreach ($raccolte as $raccolta) {
            if ($this->isNelPeriodo($raccolta, $dal, $al)) {
                $scadenze[] = $this->creaScadenza($raccolta);
            }
        }
        return $scadenze;
    }

    private function isNelPeriodo(RaccoltaDocumenti $raccolta, SismaDate $dal, SismaDate $al): bool
    {
        $termine = $raccolta->termineConsegna?->format('Y-m-d');
        return ($termine !== null) && ($termine >= $dal->format('Y-m-d')) && ($termine <= $al->format('Y-m-d'));
    }

    private function creaScadenza(RaccoltaDocumenti $raccolta): Scadenza
    {
        $conteggio = ProposteDocumenti::conteggio((new DocumentoRichiestoModel($this->dataMapper))->getElenco($raccolta));
        return new Scadenza(
                modulo: ModuloSuite::oneri,
                riferimento: 'documenti-' . $raccolta->id,
                data: $raccolta->termineConsegna,
                descrizione: 'Consegna dei documenti delle spese ' . $raccolta->anno,
                soggetto: $raccolta->soggetto,
                url: '/raccolta-documenti/show/soggetto/' . $raccolta->soggetto->id . '/anno/' . $raccolta->anno,
                completata: ($conteggio['totale'] > 0) && ($conteggio['aperti'] === 0),
                dettaglio: sprintf('%d di %d documenti consegnati', $conteggio['consegnati'], $conteggio['totale']),
        );
    }
}
