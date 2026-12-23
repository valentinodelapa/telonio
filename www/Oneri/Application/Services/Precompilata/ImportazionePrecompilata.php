<?php

namespace Oneri\Application\Services\Precompilata;

use Anagrafica\Application\Entities\Soggetto;
use Anagrafica\Application\Models\SoggettoModel;
use Oneri\Application\Entities\Precompilata;
use Oneri\Application\Entities\VocePrecompilata;
use Oneri\Application\Models\PrecompilataModel;
use Oneri\Application\Models\TipoSpesaModel;
use SismaFramework\Orm\HelperClasses\DataMapper;
use Telonio\Application\Entities\Studio;

class ImportazionePrecompilata
{

    public function __construct(private DataMapper $dataMapper = new DataMapper(), private LettorePrecompilata $lettore = new LettorePrecompilata())
    {

    }

    public function importa(Studio $studio, string $contenuto, string $nomeFile): array
    {
        $esiti = [];
        foreach ($this->lettore->leggi($contenuto) as $documento) {
            $esiti[] = $this->importaDocumento($studio, $documento, $nomeFile);
        }
        return $esiti;
    }

    private function importaDocumento(Studio $studio, array $documento, string $nomeFile): array
    {
        $soggetto = (new SoggettoModel($this->dataMapper))->getByStudioAndCodiceFiscale($studio, $documento['codiceFiscale'])[0] ?? null;
        $esito = ['codiceFiscale' => $documento['codiceFiscale'], 'anno' => $documento['anno'], 'soggetto' => $soggetto, 'importata' => false, 'avvisi' => []];
        if ($soggetto === null) {
            $esito['messaggio'] = 'Contribuente non presente nell\'anagrafica dello studio.';
            return $esito;
        }
        if ($documento['documento'] === false) {
            $esito['messaggio'] = 'Precompilata non fornita' . ($documento['stato'] === '' ? '.' : ' (stato ' . $documento['stato'] . ').');
            return $esito;
        }
        $primaTransazione = $this->dataMapper->startTransaction();
        $precompilata = $this->sostituisciPrecompilata($studio, $soggetto, $documento['anno'], $nomeFile);
        $esito['avvisi'] = $this->registraVoci($precompilata, $documento['voci']);
        $this->dataMapper->commitTransaction($primaTransazione);
        $esito['importata'] = true;
        $esito['precompilata'] = $precompilata;
        $esito['messaggio'] = 'Importata: ' . count($documento['voci']) . ' importi del quadro E.';
        return $esito;
    }

    private function sostituisciPrecompilata(Studio $studio, Soggetto $soggetto, int $anno, string $nomeFile): Precompilata
    {
        $esistente = (new PrecompilataModel($this->dataMapper))->getPerAnno($soggetto, $anno);
        if ($esistente !== null) {
            $this->dataMapper->delete($esistente);
        }
        $precompilata = new Precompilata($this->dataMapper);
        $precompilata->studio = $studio;
        $precompilata->soggetto = $soggetto;
        $precompilata->anno = $anno;
        $precompilata->nomeFile = mb_substr($nomeFile, 0, 100);
        $this->dataMapper->save($precompilata);
        return $precompilata;
    }

    private function registraVoci(Precompilata $precompilata, array $voci): array
    {
        $tipoSpesaModel = new TipoSpesaModel($this->dataMapper);
        $avvisi = [];
        $aggregate = [];
        foreach ($voci as $voce) {
            $tipo = $tipoSpesaModel->getPerCampo($voce['campo'], $voce['codice'], $precompilata->anno);
            if ($tipo === null) {
                $avvisi[] = sprintf('Campo %s%s di %d euro non riconosciuto: non importato.', $voce['campo'], $voce['codice'] === null ? '' : ' codice ' . $voce['codice'], $voce['importo']);
                continue;
            }
            $chiave = $tipo->id . '|' . $voce['codiceFiscale'];
            $aggregate[$chiave] ??= ['tipo' => $tipo, 'importo' => 0, 'codiceFiscale' => $voce['codiceFiscale']];
            $aggregate[$chiave]['importo'] += $voce['importo'];
        }
        foreach ($aggregate as ['tipo' => $tipo, 'importo' => $importo, 'codiceFiscale' => $codiceFiscale]) {
            $vocePrecompilata = new VocePrecompilata($this->dataMapper);
            $vocePrecompilata->precompilata = $precompilata;
            $vocePrecompilata->tipoSpesa = $tipo;
            $vocePrecompilata->importo = (float) $importo;
            $vocePrecompilata->codiceFiscale = $codiceFiscale;
            $this->dataMapper->save($vocePrecompilata);
        }
        return $avvisi;
    }
}
