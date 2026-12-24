<?php

namespace Oneri\Application\Services;

use Anagrafica\Application\Entities\Soggetto;
use Oneri\Application\Entities\FileAllegato;
use Oneri\Application\Entities\Spesa;
use Oneri\Application\Entities\TipoSpesa;
use SismaFramework\Orm\HelperClasses\DataMapper;

class CaricamentoDocumenti
{

    private const LUNGHEZZA_DESCRIZIONE = 150;

    public function __construct(private DataMapper $dataMapper = new DataMapper())
    {

    }

    public function carica(Soggetto $soggetto, int $anno, TipoSpesa $tipoSpesa, ?Soggetto $familiare, array $fileLetti): array
    {
        $spese = [];
        $primaTransazione = $this->dataMapper->startTransaction();
        foreach ($fileLetti as $file) {
            $spese[] = $this->creaSpesa($soggetto, $anno, $tipoSpesa, $familiare, $file);
        }
        $this->dataMapper->commitTransaction($primaTransazione);
        return $spese;
    }

    public static function descrizioneDalNomeFile(string $nomeFile): string
    {
        $nome = trim(preg_replace('/[\s_]+/u', ' ', pathinfo($nomeFile, PATHINFO_FILENAME)));
        return mb_substr($nome === '' ? $nomeFile : $nome, 0, self::LUNGHEZZA_DESCRIZIONE);
    }

    private function creaSpesa(Soggetto $soggetto, int $anno, TipoSpesa $tipoSpesa, ?Soggetto $familiare, array $file): Spesa
    {
        $spesa = new Spesa($this->dataMapper);
        $spesa->studio = $soggetto->studio;
        $spesa->soggetto = $soggetto;
        $spesa->anno = $anno;
        $spesa->tipoSpesa = $tipoSpesa;
        $spesa->familiare = $familiare;
        $spesa->importo = 0.0;
        $spesa->daCompletare = true;
        $spesa->descrizione = self::descrizioneDalNomeFile($file['nomeFile']);
        $spesa->fileAllegato = FileAllegato::daContenuto($file['contenuto'], $this->dataMapper);
        $spesa->nomeFileAllegato = $file['nomeFile'];
        $spesa->tipoMimeAllegato = $file['tipoMime'];
        $this->dataMapper->save($spesa->fileAllegato);
        $this->dataMapper->save($spesa);
        return $spesa;
    }
}
