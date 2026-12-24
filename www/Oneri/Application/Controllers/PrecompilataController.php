<?php

namespace Oneri\Application\Controllers;

use Oneri\Application\BaseClasses\OneriController;
use Oneri\Application\Entities\Precompilata;
use Oneri\Application\Entities\TipoSpesa;
use Oneri\Application\Models\TipoSpesaModel;
use Oneri\Application\Models\VocePrecompilataModel;
use Oneri\Application\Services\Precompilata\ConfrontoPrecompilata;
use Oneri\Application\Services\Precompilata\ImportazionePrecompilata;
use SismaFramework\Core\HttpClasses\Request;
use SismaFramework\Core\HttpClasses\Response;

class PrecompilataController extends OneriController
{

    private const TIPI_FILE = ['application/xml', 'text/xml', 'text/plain', 'application/zip', 'application/pkcs7-mime', 'application/pkcs7-signature', 'application/octet-stream'];

    public function importa(Request $request): Response
    {
        $this->vars['esiti'] = [];
        if (($request->server['REQUEST_METHOD'] ?? 'GET') === 'POST') {
            $this->verificaCsrf($request);
            $this->vars['esiti'] = $this->importaFile($request);
        }
        $this->vars['pageTitle'] = 'Importa precompilata';
        $this->vars['briciole'] = ['Oneri' => '/contribuente-oneri/index', 'Importa precompilata' => null];
        return $this->render->generateView('precompilata/importa', $this->vars);
    }

    public function show(Precompilata $precompilata): Response
    {
        $this->autorizzaSoggetto($precompilata->soggetto);
        $this->vars += [
            'precompilata' => $precompilata,
            'soggetto' => $precompilata->soggetto,
            'anno' => $precompilata->anno,
            'righe' => (new ConfrontoPrecompilata($this->dataMapper))->getRighe($precompilata),
            'voci' => iterator_to_array((new VocePrecompilataModel($this->dataMapper))->getElenco($precompilata)),
            'pageTitle' => 'Confronto con la precompilata ' . $precompilata->anno,
        ];
        $this->impostaBricioleContribuente($precompilata->soggetto, $precompilata->anno, 'Precompilata');
        return $this->render->generateView('precompilata/show', $this->vars);
    }

    public function integra(Request $request, Precompilata $precompilata): Response
    {
        $this->autorizzaSoggetto($precompilata->soggetto);
        $this->verificaCsrf($request);
        $tipo = isset($request->input['tipoSpesa']) ? (new TipoSpesaModel($this->dataMapper))->getEntityById((int) $request->input['tipoSpesa']) : null;
        $primaTransazione = $this->dataMapper->startTransaction();
        $integrate = (new ConfrontoPrecompilata($this->dataMapper))->integra($precompilata, $tipo instanceof TipoSpesa ? $tipo : null);
        $this->dataMapper->commitTransaction($primaTransazione);
        $this->aggiungiMessaggio($integrate === 0 ? 'Nessuna differenza da integrare.' : 'Integrate ' . $integrate . ' spese dalla precompilata.', $integrate === 0 ? 'info' : 'success');
        return $this->router->redirect('precompilata/show/precompilata/' . $precompilata->id);
    }

    public function delete(Request $request, Precompilata $precompilata): Response
    {
        $this->autorizzaSoggetto($precompilata->soggetto);
        $this->verificaCsrf($request);
        $this->dataMapper->delete($precompilata);
        $this->aggiungiMessaggio('Precompilata eliminata: le spese già integrate restano nell\'archivio.');
        return $this->vaiAlContribuente($precompilata->soggetto, $precompilata->anno);
    }

    private function importaFile(Request $request): array
    {
        try {
            $file = $this->leggiAllegato($request, 'file', self::TIPI_FILE);
        } catch (\UnexpectedValueException $errore) {
            $this->aggiungiMessaggio($errore->getMessage(), 'danger');
            return [];
        }
        if ($file === null) {
            $this->aggiungiMessaggio('Scegli il file della precompilata (XML, ZIP o file firmato .p7m).', 'warning');
            return [];
        }
        try {
            return (new ImportazionePrecompilata($this->dataMapper))->importa($this->studio, $file['contenuto'], $file['nomeFile']);
        } catch (\UnexpectedValueException $errore) {
            $this->aggiungiMessaggio($file['nomeFile'] . ': ' . $errore->getMessage(), 'danger');
            return [];
        }
    }
}
