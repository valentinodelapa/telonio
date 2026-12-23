<?php

namespace Oneri\Application\Fixtures;

use Anagrafica\Application\Entities\Soggetto;
use Anagrafica\Application\Fixtures\SoggettoRossiFixture;
use Oneri\Application\Entities\DocumentoRichiesto;
use Oneri\Application\Entities\RaccoltaDocumenti;
use Oneri\Application\Enumerations\StatoDocumento;
use Oneri\Application\Models\TipoSpesaModel;
use SismaFramework\Core\BaseClasses\BaseFixture;
use SismaFramework\Orm\CustomTypes\SismaDate;

class RaccoltaDocumentiRossiFixture extends BaseFixture
{

    #[\Override]
    protected function setDependencies(): void
    {
        $this->addDependency(SoggettoRossiFixture::class)
                ->addDependency(SpeseRossi2025Fixture::class);
    }

    #[\Override]
    public function setEntity(): void
    {
        $rossi = $this->getEntityByFixtureName(SoggettoRossiFixture::class);
        $raccolta2025 = $this->raccolta($rossi, 2025, '2026-02-10', '2026-04-30');
        $this->documenti($raccolta2025, [
            ['Certificazione Unica 2026 del datore di lavoro', null, StatoDocumento::consegnato, '2026-03-20'],
            ['Spese sanitarie con la prova del pagamento', 1, StatoDocumento::consegnato, '2026-04-02'],
            ['Interessi passivi del mutuo', 7, StatoDocumento::consegnato, '2026-04-02'],
            ['Premi assicurativi', 34, StatoDocumento::consegnato, '2026-04-02'],
            ['Contributi alla previdenza complementare', 68, StatoDocumento::consegnato, '2026-04-15'],
            ['Spese veterinarie', 28, StatoDocumento::nonDisponibile, null],
        ]);
        $raccolta2026 = $this->raccolta($rossi, 2026, '2026-12-15', '2027-04-30');
        $this->documenti($raccolta2026, [
            ['Certificazione Unica 2027 del datore di lavoro', null, StatoDocumento::richiesto, null],
            ['Spese sanitarie con la prova del pagamento', 1, StatoDocumento::richiesto, null],
            ['Interessi passivi del mutuo', 7, StatoDocumento::richiesto, null],
            ['Premi assicurativi', 34, StatoDocumento::richiesto, null],
            ['Contributi alla previdenza complementare', 68, StatoDocumento::richiesto, null],
            ['Erogazioni liberali a ETS', 72, StatoDocumento::daRichiedere, null],
        ]);
        $this->addEntity($raccolta2026);
    }

    private function raccolta(Soggetto $soggetto, int $anno, string $dataRichiesta, string $termine): RaccoltaDocumenti
    {
        $raccolta = new RaccoltaDocumenti($this->dataMapper);
        $raccolta->studio = $soggetto->studio;
        $raccolta->soggetto = $soggetto;
        $raccolta->anno = $anno;
        $raccolta->dataRichiesta = new SismaDate($dataRichiesta);
        $raccolta->termineConsegna = new SismaDate($termine);
        $this->dataMapper->save($raccolta);
        return $raccolta;
    }

    private function documenti(RaccoltaDocumenti $raccolta, array $elenco): void
    {
        $tipoSpesaModel = new TipoSpesaModel($this->dataMapper);
        foreach ($elenco as [$descrizione, $idTipo, $stato, $dataConsegna]) {
            $documento = new DocumentoRichiesto($this->dataMapper);
            $documento->raccoltaDocumenti = $raccolta;
            $documento->descrizione = $descrizione;
            $documento->tipoSpesa = $idTipo === null ? null : $tipoSpesaModel->getEntityById($idTipo);
            $documento->stato = $stato;
            $documento->dataConsegna = $dataConsegna === null ? null : new SismaDate($dataConsegna);
            $this->dataMapper->save($documento);
        }
    }
}
