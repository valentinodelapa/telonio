<?php

namespace Oneri\Application\Services;

use Anagrafica\Application\Entities\Soggetto;
use Oneri\Application\Entities\DocumentoRichiesto;
use Oneri\Application\Entities\RaccoltaDocumenti;
use Oneri\Application\Entities\Spesa;
use Oneri\Application\Entities\TipoSpesa;
use Oneri\Application\Enumerations\StatoDocumento;
use Oneri\Application\Models\DocumentoRichiestoModel;
use Oneri\Application\Models\RaccoltaDocumentiModel;
use Oneri\Application\Models\SpesaModel;
use SismaFramework\Orm\CustomTypes\SismaDate;
use SismaFramework\Orm\HelperClasses\DataMapper;

class ProposteDocumenti
{

    public function __construct(private DataMapper $dataMapper = new DataMapper())
    {

    }

    public function getRaccolta(Soggetto $soggetto, int $anno): RaccoltaDocumenti
    {
        $raccolta = (new RaccoltaDocumentiModel($this->dataMapper))->getPerAnno($soggetto, $anno);
        if ($raccolta === null) {
            $raccolta = new RaccoltaDocumenti($this->dataMapper);
            $raccolta->studio = $soggetto->studio;
            $raccolta->soggetto = $soggetto;
            $raccolta->anno = $anno;
        }
        return $raccolta;
    }

    public function proponiDallAnnoPrecedente(Soggetto $soggetto, int $anno): int
    {
        $raccolta = $this->getRaccolta($soggetto, $anno);
        $this->dataMapper->save($raccolta);
        $presenti = $this->chiaviPresenti($raccolta);
        $aggiunti = 0;
        foreach ($this->candidati($soggetto, $anno - 1) as $chiave => $candidato) {
            if (isset($presenti[$chiave])) {
                continue;
            }
            $documento = new DocumentoRichiesto($this->dataMapper);
            $documento->raccoltaDocumenti = $raccolta;
            $documento->descrizione = $candidato['descrizione'];
            $documento->tipoSpesa = $candidato['tipoSpesa'];
            $documento->familiare = $candidato['familiare'];
            $this->dataMapper->save($documento);
            $presenti[$chiave] = true;
            $aggiunti++;
        }
        return $aggiunti;
    }

    public function segnaConsegnato(Spesa $spesa): bool
    {
        $raccolta = (new RaccoltaDocumentiModel($this->dataMapper))->getPerAnno($spesa->soggetto, $spesa->anno);
        if ($raccolta === null) {
            return false;
        }
        foreach ((new DocumentoRichiestoModel($this->dataMapper))->getElenco($raccolta) as $documento) {
            if ($documento->stato->isAperto() && self::corrisponde($documento, $spesa)) {
                $documento->stato = StatoDocumento::consegnato;
                $documento->dataConsegna = new SismaDate();
                $this->dataMapper->save($documento);
                return true;
            }
        }
        return false;
    }

    public function segnaRichiesti(RaccoltaDocumenti $raccolta): int
    {
        $segnati = 0;
        foreach ((new DocumentoRichiestoModel($this->dataMapper))->getElenco($raccolta) as $documento) {
            if ($documento->stato === StatoDocumento::daRichiedere) {
                $documento->stato = StatoDocumento::richiesto;
                $this->dataMapper->save($documento);
                $segnati++;
            }
        }
        $raccolta->dataRichiesta = new SismaDate();
        $this->dataMapper->save($raccolta);
        return $segnati;
    }

    public function getDocumentiAperti(RaccoltaDocumenti $raccolta): array
    {
        if (isset($raccolta->id) === false) {
            return [];
        }
        $documenti = iterator_to_array((new DocumentoRichiestoModel($this->dataMapper))->getElenco($raccolta));
        return array_values(array_filter($documenti, fn(DocumentoRichiesto $documento) => $documento->stato->isAperto()));
    }

    public static function descrizione(TipoSpesa $tipo, ?Soggetto $familiare): string
    {
        return mb_substr($tipo->descrizione . ($familiare === null ? '' : ' - ' . $familiare->nominativo), 0, 150);
    }

    public static function conteggio(iterable $documenti): array
    {
        $totale = 0;
        $consegnati = 0;
        $aperti = 0;
        foreach ($documenti as $documento) {
            $totale++;
            $consegnati += $documento->stato === StatoDocumento::consegnato ? 1 : 0;
            $aperti += $documento->stato->isAperto() ? 1 : 0;
        }
        return ['totale' => $totale, 'consegnati' => $consegnati, 'aperti' => $aperti];
    }

    private static function corrisponde(DocumentoRichiesto $documento, Spesa $spesa): bool
    {
        return ($documento->tipoSpesa !== null) && ($documento->tipoSpesa->id === $spesa->tipoSpesa->id)
                && (($documento->familiare === null) || ($documento->familiare->id === $spesa->familiare?->id));
    }

    private function candidati(Soggetto $soggetto, int $annoPrecedente): array
    {
        $candidati = [];
        foreach ((new SpesaModel($this->dataMapper))->getPerAnno($soggetto, $annoPrecedente) as $spesa) {
            $candidati[self::chiave($spesa->tipoSpesa, $spesa->familiare, null)] = ['descrizione' => self::descrizione($spesa->tipoSpesa, $spesa->familiare), 'tipoSpesa' => $spesa->tipoSpesa, 'familiare' => $spesa->familiare];
        }
        $raccoltaPrecedente = (new RaccoltaDocumentiModel($this->dataMapper))->getPerAnno($soggetto, $annoPrecedente);
        if ($raccoltaPrecedente !== null) {
            foreach ((new DocumentoRichiestoModel($this->dataMapper))->getElenco($raccoltaPrecedente) as $documento) {
                $candidati[self::chiave($documento->tipoSpesa, $documento->familiare, $documento->descrizione)] ??= ['descrizione' => $documento->descrizione, 'tipoSpesa' => $documento->tipoSpesa, 'familiare' => $documento->familiare];
            }
        }
        return $candidati;
    }

    private function chiaviPresenti(RaccoltaDocumenti $raccolta): array
    {
        $presenti = [];
        foreach ((new DocumentoRichiestoModel($this->dataMapper))->getElenco($raccolta) as $documento) {
            $presenti[self::chiave($documento->tipoSpesa, $documento->familiare, $documento->descrizione)] = true;
        }
        return $presenti;
    }

    private static function chiave(?TipoSpesa $tipo, ?Soggetto $familiare, ?string $descrizione): string
    {
        return $tipo === null ? 'testo|' . mb_strtolower((string) $descrizione) : 'tipo|' . $tipo->id . '|' . ($familiare?->id ?? '');
    }
}
