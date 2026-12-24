<?php

namespace Oneri\Application\Controllers;

use Anagrafica\Application\Entities\Soggetto;
use Oneri\Application\BaseClasses\OneriController;
use Oneri\Application\Enumerations\StatoDocumento;
use Oneri\Application\Forms\RaccoltaDocumentiForm;
use Oneri\Application\Models\DocumentoRichiestoModel;
use Oneri\Application\Entities\RaccoltaDocumenti;
use Oneri\Application\Services\IndirizziPosta;
use Oneri\Application\Services\MessaggioRaccolta;
use Oneri\Application\Services\ProposteDocumenti;
use SismaFramework\Core\Enumerations\ResponseType;
use SismaFramework\Core\HttpClasses\Request;
use SismaFramework\Core\HttpClasses\Response;
use Telonio\Application\Enumerations\TipoCasellaPosta;
use Telonio\Application\Services\Posta\InvioPosta;
use Telonio\Application\Services\Posta\InvioPostaException;
use Telonio\Application\Services\Posta\Messaggio;

class RaccoltaDocumentiController extends OneriController
{

    public function show(Request $request, Soggetto $soggetto, int $anno): Response
    {
        $this->autorizzaSoggetto($soggetto);
        $anno = self::normalizzaAnno($anno);
        $raccolta = (new ProposteDocumenti($this->dataMapper))->getRaccolta($soggetto, $anno);
        $form = new RaccoltaDocumentiForm($raccolta);
        if ($this->isInvioValido($request, $form)) {
            $this->dataMapper->save($form->resolveEntity());
            $this->aggiungiMessaggio('Raccolta dei documenti salvata.');
            return $this->router->redirect('raccolta-documenti/show/soggetto/' . $soggetto->id . '/anno/' . $anno);
        }
        $this->impostaVariabiliForm($form, $raccolta);
        $documenti = isset($raccolta->id) ? iterator_to_array((new DocumentoRichiestoModel($this->dataMapper))->getElenco($raccolta)) : [];
        $this->vars += [
            'soggetto' => $soggetto,
            'anno' => $anno,
            'raccolta' => $raccolta,
            'documenti' => $documenti,
            'conteggio' => ProposteDocumenti::conteggio($documenti),
            'stati' => StatoDocumento::cases(),
            'pageTitle' => 'Documenti da raccogliere ' . $anno,
        ];
        $this->impostaBricioleContribuente($soggetto, $anno, 'Documenti');
        return $this->render->generateView('raccoltaDocumenti/show', $this->vars, $form->getResponseType());
    }

    public function proponi(Request $request, Soggetto $soggetto, int $anno): Response
    {
        $this->autorizzaSoggetto($soggetto);
        $this->verificaCsrf($request);
        $anno = self::normalizzaAnno($anno);
        $primaTransazione = $this->dataMapper->startTransaction();
        $aggiunti = (new ProposteDocumenti($this->dataMapper))->proponiDallAnnoPrecedente($soggetto, $anno);
        $this->dataMapper->commitTransaction($primaTransazione);
        $this->aggiungiMessaggio($aggiunti === 0 ? 'Nessun documento nuovo da proporre dall\'anno ' . ($anno - 1) . '.' : 'Proposti ' . $aggiunti . ' documenti dall\'anno ' . ($anno - 1) . '.', $aggiunti === 0 ? 'info' : 'success');
        return $this->router->redirect('raccolta-documenti/show/soggetto/' . $soggetto->id . '/anno/' . $anno);
    }

    public function stampa(Soggetto $soggetto, int $anno): Response
    {
        $this->autorizzaSoggetto($soggetto);
        $anno = self::normalizzaAnno($anno);
        $raccolta = (new ProposteDocumenti($this->dataMapper))->getRaccolta($soggetto, $anno);
        $documenti = isset($raccolta->id) ? iterator_to_array((new DocumentoRichiestoModel($this->dataMapper))->getElenco($raccolta)) : [];
        $this->vars += [
            'soggetto' => $soggetto,
            'anno' => $anno,
            'raccolta' => $raccolta,
            'documenti' => array_values(array_filter($documenti, fn($documento) => $documento->stato->isAperto())),
            'pageTitle' => 'Documenti da consegnare per la dichiarazione ' . ($anno + 1),
        ];
        return $this->render->generateView('raccoltaDocumenti/stampa', $this->vars);
    }

    public function invia(Request $request, Soggetto $soggetto, int $anno): Response
    {
        $this->autorizzaSoggetto($soggetto);
        $anno = self::normalizzaAnno($anno);
        $proposte = new ProposteDocumenti($this->dataMapper);
        $raccolta = $proposte->getRaccolta($soggetto, $anno);
        $documenti = $proposte->getDocumentiAperti($raccolta);
        if (count($documenti) === 0) {
            $this->aggiungiMessaggio('Nessun documento da richiedere al cliente.', 'warning');
            return $this->vaiAllaRaccolta($soggetto, $anno);
        }
        $invioPosta = $this->getInvioPosta();
        $caselle = array_values(array_filter(TipoCasellaPosta::cases(), fn(TipoCasellaPosta $tipo) => $invioPosta->getCasella($this->studio, $tipo) !== null));
        $indirizzi = (new IndirizziPosta($this->dataMapper))->getIndirizzi($soggetto);
        $dati = self::leggiDatiInvio($request, $caselle, $indirizzi, $raccolta, $documenti, $this->studio->denominazione);
        $errori = [];
        if (self::isPost($request)) {
            $this->verificaCsrf($request);
            $errori = self::verificaDatiInvio($dati, $caselle);
            if (count($errori) === 0) {
                try {
                    $invioPosta->invia($this->studio, $dati['tipoCasella'], new Messaggio($dati['destinatario'], $dati['oggetto'], $dati['testo']));
                    $segnati = $this->registraRichiesta($raccolta);
                    $this->aggiungiMessaggio(sprintf('Richiesta inviata via %s a %s: %d documenti segnati come richiesti al cliente.', $dati['tipoCasella']->getLabel(), $dati['destinatario'], $segnati));
                    return $this->vaiAllaRaccolta($soggetto, $anno);
                } catch (InvioPostaException $errore) {
                    $errori['invio'] = $errore->getMessage();
                }
            }
        }
        $this->vars = array_replace($this->vars, [
            'soggetto' => $soggetto,
            'anno' => $anno,
            'documenti' => $documenti,
            'caselle' => $caselle,
            'indirizzi' => $indirizzi,
            'dati' => $dati,
            'erroriInvio' => $errori,
            'pageTitle' => 'Richiedi i documenti al cliente',
        ]);
        $this->impostaBricioleContribuente($soggetto, $anno, 'Richiesta dei documenti');
        return $this->render->generateView('raccoltaDocumenti/invia', $this->vars, count($errori) > 0 ? ResponseType::httpBadRequest : ResponseType::httpOk);
    }

    public function segnaRichiesti(Request $request, Soggetto $soggetto, int $anno): Response
    {
        $this->autorizzaSoggetto($soggetto);
        $this->verificaCsrf($request);
        $anno = self::normalizzaAnno($anno);
        $raccolta = (new ProposteDocumenti($this->dataMapper))->getRaccolta($soggetto, $anno);
        if (isset($raccolta->id) === false) {
            return $this->vaiAllaRaccolta($soggetto, $anno);
        }
        $segnati = $this->registraRichiesta($raccolta);
        $this->aggiungiMessaggio(sprintf('%d documenti segnati come richiesti al cliente.', $segnati));
        return $this->vaiAllaRaccolta($soggetto, $anno);
    }

    protected function getInvioPosta(): InvioPosta
    {
        return new InvioPosta($this->dataMapper);
    }

    private function registraRichiesta(RaccoltaDocumenti $raccolta): int
    {
        $primaTransazione = $this->dataMapper->startTransaction();
        $segnati = (new ProposteDocumenti($this->dataMapper))->segnaRichiesti($raccolta);
        $this->dataMapper->commitTransaction($primaTransazione);
        return $segnati;
    }

    private function vaiAllaRaccolta(Soggetto $soggetto, int $anno): Response
    {
        return $this->router->redirect('raccolta-documenti/show/soggetto/' . $soggetto->id . '/anno/' . $anno);
    }

    private static function isPost(Request $request): bool
    {
        return ($request->server['REQUEST_METHOD'] ?? 'GET') === 'POST';
    }

    private static function leggiDatiInvio(Request $request, array $caselle, array $indirizzi, RaccoltaDocumenti $raccolta, array $documenti, string $studio): array
    {
        $tipo = TipoCasellaPosta::tryFrom((string) ($request->input['tipoCasella'] ?? '')) ?? IndirizziPosta::getCasellaProposta($caselle, $indirizzi);
        return [
            'tipoCasella' => $tipo,
            'destinatario' => trim((string) ($request->input['destinatario'] ?? ($tipo === null ? '' : ($indirizzi[$tipo->value][0] ?? '')))),
            'oggetto' => trim((string) ($request->input['oggetto'] ?? MessaggioRaccolta::getOggetto($raccolta))),
            'testo' => str_replace("\r\n", "\n", (string) ($request->input['testo'] ?? MessaggioRaccolta::getTesto($raccolta, $documenti, $studio))),
        ];
    }

    private static function verificaDatiInvio(array $dati, array $caselle): array
    {
        return array_filter([
            'tipoCasella' => ($dati['tipoCasella'] === null) || (in_array($dati['tipoCasella'], $caselle, true) === false) ? 'Scegliere una casella configurata dello studio.' : null,
            'destinatario' => filter_var($dati['destinatario'], FILTER_VALIDATE_EMAIL) === false ? 'Indirizzo del destinatario non valido.' : null,
            'oggetto' => ($dati['oggetto'] === '') || (mb_strlen($dati['oggetto']) > 255) ? 'Indicare l\'oggetto (al massimo 255 caratteri).' : null,
            'testo' => trim($dati['testo']) === '' ? 'Indicare il testo del messaggio.' : null,
        ]);
    }
}
