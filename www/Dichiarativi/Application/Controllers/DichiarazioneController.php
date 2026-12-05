<?php

namespace Dichiarativi\Application\Controllers;

use Anagrafica\Application\Entities\Soggetto;
use Anagrafica\Application\Models\SoggettoModel;
use Contabilita\Application\Enumerations\CodiceCaricaIva;
use Contabilita\Application\Enumerations\ImpegnoPresentazione;
use Deleghe\Application\Models\IntermediarioModel;
use Deleghe\Application\Models\VersamentoModel;
use Deleghe\Application\Services\ArchivioVersamenti;
use Contabilita\Application\Entities\Attivita;
use Contabilita\Application\Services\AttivitaSeparate;
use Dichiarativi\Application\BaseClasses\DichiarativiController;
use Dichiarativi\Application\Entities\Dichiarazione;
use Dichiarativi\Application\Entities\ModuloDichiarazione;
use Dichiarativi\Application\Entities\RettificaDetrazione;
use Dichiarativi\Application\Entities\SottoscrizioneControllo;
use Dichiarativi\Application\Enumerations\CanoneRai;
use Dichiarativi\Application\Services\Irap\AliquoteIrap;
use Dichiarativi\Application\Enumerations\ModalitaSaldo;
use Dichiarativi\Application\Enumerations\CinquePerMille;
use Dichiarativi\Application\Enumerations\ModelloDichiarativo;
use Dichiarativi\Application\Enumerations\OttoPerMille;
use Dichiarativi\Application\Services\Redditi\PartitiDuePerMille;
use Dichiarativi\Application\Enumerations\StatoDichiarazione;
use Dichiarativi\Application\Enumerations\TipoModulo;
use Dichiarativi\Application\Enumerations\TipologiaDichiarazione;
use Dichiarativi\Application\Forms\DichiarazioneForm;
use Dichiarativi\Application\Models\CampoModelloModel;
use Dichiarativi\Application\Models\DichiarazioneModel;
use Dichiarativi\Application\Models\ModuloDichiarazioneModel;
use Dichiarativi\Application\Models\QuadroModelloModel;
use Dichiarativi\Application\Models\RettificaDetrazioneModel;
use Dichiarativi\Application\Models\SottoscrizioneControlloModel;
use Dichiarativi\Application\Models\ValoreDichiarazioneModel;
use Dichiarativi\Application\Services\Frontespizio;
use Dichiarativi\Application\Services\Iva\ControlliIva;
use Dichiarativi\Application\Services\Iva\ControlliTr;
use Dichiarativi\Application\Services\Iva\PropostaIva;
use Dichiarativi\Application\Services\Redditi\ControlliRedditi;
use Dichiarativi\Application\Services\Irap\PropostaIrap;
use Dichiarativi\Application\Services\Redditi\PropostaConsolidato;
use Dichiarativi\Application\Services\Redditi\PropostaRedditi;
use Dichiarativi\Application\Services\Redditi\PropostaRedditiEnc;
use Dichiarativi\Application\Services\Redditi\PropostaRedditiSocieta;
use Dichiarativi\Application\Services\Redditi\VersamentiRedditi;
use Dichiarativi\Application\Services\Iva\PropostaTr;
use Dichiarativi\Application\Services\Iva\ProspettoRettifiche;
use Dichiarativi\Application\Services\Iva\VersamentiIva;
use Dichiarativi\Application\Services\Iva\VersamentiTr;
use Dichiarativi\Application\Services\Isa\CalcoloIsa;
use Dichiarativi\Application\Services\Isa\ConcordatoIsa;
use Dichiarativi\Application\Services\Isa\ControlliIsa;
use Dichiarativi\Application\Services\Isa\MotoreIsa;
use Dichiarativi\Application\Services\Isa\PrecalcolateIsa;
use Dichiarativi\Application\Services\Isa\ModelliIsa;
use Dichiarativi\Application\Services\Isa\PropostaIsa;
use Dichiarativi\Application\Models\IndiceIsaModel;
use Dichiarativi\Application\Services\ModelliContribuente;
use Dichiarativi\Application\Services\QuadriDichiarazione;
use Dichiarativi\Application\Services\Telematico\GeneratoreIva;
use Dichiarativi\Application\Services\Stampa\PdfDichiarazione;
use Dichiarativi\Application\Services\Telematico\GeneratoreTr;
use Dichiarativi\Application\Services\Telematico\GeneratoreSostituti;
use Dichiarativi\Application\Services\Modello730\Controlli730;
use Dichiarativi\Application\Services\Modello730\Liquidazione730;
use Dichiarativi\Application\Services\Modello730\Proposta730;
use Dichiarativi\Application\Services\Modello730\Versioni730;
use Dichiarativi\Application\Services\Sostituti\ControlliSostituti;
use Dichiarativi\Application\Services\Sostituti\Proposta770;
use Dichiarativi\Application\Services\Sostituti\PropostaCu;
use Telonio\Application\HelperClasses\CodiceFiscale;
use Dichiarativi\Application\Services\Telematico\Generatore730;
use Dichiarativi\Application\Services\Telematico\GeneratoreIrap;
use Dichiarativi\Application\Services\Telematico\GeneratoreRedditi;
use SismaFramework\Core\HttpClasses\Request;
use SismaFramework\Core\HttpClasses\Response;
use SismaFramework\Orm\CustomTypes\SismaDate;

/**
 * Dichiarazione del contribuente: creazione con la proposta dai dati della
 * suite, quadri (valori proposti e corretti a mano), frontespizio,
 * controlli, versamenti e crediti per Deleghe F24, stato di
 * presentazione, file telematico e stampa di controllo.
 */
class DichiarazioneController extends DichiarativiController
{

    /**
     * Crea la dichiarazione del modello per l'anno e ne propone i quadri.
     */
    public function crea(Request $request, Soggetto $soggetto, string $modello, int $anno, int $trimestre = 0): Response
    {
        $this->autorizzaSoggetto($soggetto);
        $this->verificaCsrf($request);
        $anno = self::normalizzaAnno($anno);
        $modello = ModelloDichiarativo::tryFrom($modello);
        $trimestre = ($modello?->isTrimestrale() ?? false) ? $trimestre : null;
        if (($trimestre !== null) && (($trimestre < 1) || ($trimestre > 3))) {
            $this->aggiungiMessaggio('Trimestre non valido: il modello IVA TR si presenta per i primi tre trimestri.', 'warning');
            return $this->vaiAlContribuente($soggetto, $anno);
        }
        $model = new DichiarazioneModel($this->dataMapper);
        if (($modello === null) || ($modello->isGestito() === false)) {
            $this->aggiungiMessaggio($modello === ModelloDichiarativo::isa ? 'Il modello ISA si crea dalla dichiarazione Redditi a cui è allegato.' : 'Modello di dichiarazione non ancora gestito.', 'warning');
            return $this->vaiAlContribuente($soggetto, $anno);
        }
        if (($esistente = $model->getPerModello($soggetto, $modello, $anno, $trimestre)) !== null) {
            return $this->vaiAllaDichiarazione($esistente);
        }
        $motivo = (new ModelliContribuente($this->dataMapper))->getModelli($soggetto, $anno)[$modello->value];
        if ($motivo !== null) {
            $this->aggiungiMessaggio($motivo, 'warning');
            return $this->vaiAlContribuente($soggetto, $anno);
        }
        if ((new CampoModelloModel($this->dataMapper))->contaPerModello($modello, ModelloDichiarativo::getAnnoModello($anno, $modello)) === 0) {
            $this->aggiungiMessaggio(sprintf('Catalogo dei campi del modello %s %d non installato: eseguire "sisma tabelle-dichiarativi".', $modello->getSigla(), ModelloDichiarativo::getAnnoModello($anno, $modello)), 'danger');
            return $this->vaiAlContribuente($soggetto, $anno);
        }
        $primaTransazione = $this->dataMapper->startTransaction();
        $dichiarazione = new Dichiarazione($this->dataMapper);
        $dichiarazione->studio = $soggetto->studio;
        $dichiarazione->soggetto = $soggetto;
        $dichiarazione->modello = $modello;
        $dichiarazione->anno = $anno;
        $dichiarazione->trimestre = $trimestre;
        (new Frontespizio($this->dataMapper))->proponi($dichiarazione);
        $this->dataMapper->save($dichiarazione);
        $this->proponiQuadri($dichiarazione);
        $this->dataMapper->commitTransaction($primaTransazione);
        $this->aggiungiMessaggio('Dichiarazione ' . $dichiarazione->getDescrizione() . ' proposta dai dati della suite: verificare quadri e avvisi.');
        return $this->vaiAllaDichiarazione($dichiarazione);
    }

    /**
     * Crea (o apre) il modello ISA del quadro contabile della dichiarazione
     * Redditi (RG, RF o RE) e ne propone i quadri.
     */
    public function creaIsa(Request $request, Dichiarazione $dichiarazione, string $quadro): Response
    {
        $this->autorizza($dichiarazione);
        $this->verificaCsrf($request);
        try {
            $esistenti = array_map(fn(Dichiarazione $isa) => $isa->id, (new ModelliIsa($this->dataMapper))->getDichiarazioni($dichiarazione));
            $isa = (new ModelliIsa($this->dataMapper))->crea($dichiarazione, $quadro);
        } catch (\DomainException $errore) {
            $this->aggiungiMessaggio($errore->getMessage(), 'warning');
            return $this->vaiAllaDichiarazione($dichiarazione);
        }
        if (in_array($isa->id, $esistenti, true) === false) {
            $this->aggiungiMessaggio('Modello ' . $isa->getDescrizione() . ' proposto dalla dichiarazione Redditi: completare i quadri indicati negli avvisi.');
        }
        return $this->vaiAllaDichiarazione($isa);
    }

    /**
     * Calcolo del modello ISA con il software ufficiale: punteggio,
     * indicatori e record da allegare al file Redditi, o i messaggi dei
     * controlli del software.
     */
    public function calcolaIsa(Request $request, Dichiarazione $dichiarazione): Response
    {
        $this->autorizza($dichiarazione);
        $this->verificaCsrf($request);
        if (($bloccata = $this->verificaModificabile($dichiarazione)) !== null) {
            return $bloccata;
        }
        if ($dichiarazione->modello !== ModelloDichiarativo::isa) {
            return $this->vaiAllaDichiarazione($dichiarazione);
        }
        if ((new MotoreIsa())->isDisponibile($dichiarazione->getAnnoModello()) === false) {
            $this->aggiungiMessaggio(sprintf('Software di calcolo "Il tuo ISA %d" non installato: ricostruire l\'immagine PHP (stage "iltuoisa" del Dockerfile).', $dichiarazione->getAnnoModello()), 'danger');
            return $this->vaiAllaDichiarazione($dichiarazione);
        }
        try {
            $elaborato = (new CalcoloIsa($this->dataMapper))->calcola($dichiarazione);
            $this->aggiungiMessaggio($elaborato ? 'Modello ISA calcolato: punteggio di affidabilità ' . CalcoloIsa::getPunteggio($dichiarazione) . '.'
                    : 'Il software non ha elaborato il modello: correggere i dati indicati negli errori e ricalcolare.', $elaborato ? 'success' : 'warning');
        } catch (\InvalidArgumentException | \RuntimeException $errore) {
            $this->aggiungiMessaggio('Calcolo non eseguito: ' . $errore->getMessage(), 'danger');
        }
        return $this->vaiAllaDichiarazione($dichiarazione);
    }

    /**
     * Importazione delle variabili precalcolate dell'ISA dal file XML
     * dell'Agenzia delle Entrate.
     */
    public function precalcolateIsa(Request $request, Dichiarazione $dichiarazione): Response
    {
        $this->autorizza($dichiarazione);
        $this->verificaCsrf($request);
        if (($bloccata = $this->verificaModificabile($dichiarazione)) !== null) {
            return $bloccata;
        }
        $file = $request->files['precalcolate'] ?? null;
        if (($dichiarazione->modello !== ModelloDichiarativo::isa) || !is_array($file) || (($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK)
                || (is_uploaded_file((string) $file['tmp_name']) === false) || ((int) $file['size'] > 5 * 1024 * 1024)) {
            $this->aggiungiMessaggio('Scegliere il file XML delle variabili precalcolate (al massimo 5 MB).', 'warning');
            return $this->vaiAllaDichiarazione($dichiarazione);
        }
        try {
            $importate = (new PrecalcolateIsa($this->dataMapper))->importa($dichiarazione, (string) file_get_contents((string) $file['tmp_name']));
            $this->aggiungiMessaggio(sprintf('Importate %d variabili precalcolate dell\'ISA %s: ricalcolare il modello.', $importate, $dichiarazione->isa));
        } catch (\DomainException $errore) {
            $this->aggiungiMessaggio($errore->getMessage(), 'warning');
        }
        return $this->vaiAllaDichiarazione($dichiarazione);
    }

    /**
     * Concordato preventivo biennale nel modello ISA: adesione alla
     * proposta calcolata ("aderisci") o rinuncia/revoca ("rinuncia"), poi
     * il calcolo rifatto.
     */
    public function concordatoIsa(Request $request, Dichiarazione $dichiarazione, string $scelta): Response
    {
        $this->autorizza($dichiarazione);
        $this->verificaCsrf($request);
        if (($bloccata = $this->verificaModificabile($dichiarazione)) !== null) {
            return $bloccata;
        }
        if ($dichiarazione->modello !== ModelloDichiarativo::isa) {
            return $this->vaiAllaDichiarazione($dichiarazione);
        }
        try {
            $scelta === 'aderisci' ? (new ConcordatoIsa($this->dataMapper))->aderisci($dichiarazione) : (new ConcordatoIsa($this->dataMapper))->rinuncia($dichiarazione);
        } catch (\DomainException $errore) {
            $this->aggiungiMessaggio($errore->getMessage(), 'warning');
            return $this->vaiAllaDichiarazione($dichiarazione);
        }
        $elaborato = (new MotoreIsa())->isDisponibile($dichiarazione->getAnnoModello()) && (new CalcoloIsa($this->dataMapper))->calcola($dichiarazione);
        $this->aggiungiMessaggio(($scelta === 'aderisci' ? 'Adesione alla proposta di concordato preventivo biennale registrata nel quadro P' : 'Dati del concordato preventivo biennale tolti dal quadro P')
                . ($elaborato ? '; modello ricalcolato.' : ': ricalcolare il modello.'), $elaborato ? 'success' : 'warning');
        return $this->vaiAllaDichiarazione($dichiarazione);
    }

    /**
     * File della comunicazione del concordato preventivo biennale con invio
     * autonomo, dal modello ISA: adesione ("adesione") o revoca ("revoca"),
     * con il frontespizio della dichiarazione Redditi collegata.
     */
    public function comunicazioneCpb(Dichiarazione $dichiarazione, string $tipo): Response
    {
        $this->autorizza($dichiarazione);
        if ($dichiarazione->modello !== ModelloDichiarativo::isa) {
            return $this->vaiAllaDichiarazione($dichiarazione);
        }
        $revoca = $tipo === 'revoca';
        try {
            $this->vars['contenuto'] = (new GeneratoreRedditi($this->dataMapper))->generaComunicazioneCpb($dichiarazione, $revoca);
        } catch (\InvalidArgumentException | \LengthException $errore) {
            $this->aggiungiMessaggio('File non generato: ' . $errore->getMessage(), 'danger');
            return $this->vaiAllaDichiarazione($dichiarazione);
        }
        $this->vars['nomeFile'] = GeneratoreRedditi::getNomeFileComunicazioneCpb($dichiarazione, $revoca);
        return $this->render->generateData('dichiarazione/scarica', $this->vars);
    }

    /**
     * Note aggiuntive del modello ISA per l'Agenzia delle Entrate (record
     * R): cambiandole il calcolo va rifatto.
     */
    public function noteIsa(Request $request, Dichiarazione $dichiarazione): Response
    {
        $this->autorizza($dichiarazione);
        $this->verificaCsrf($request);
        if (($bloccata = $this->verificaModificabile($dichiarazione)) !== null) {
            return $bloccata;
        }
        if ($dichiarazione->modello === ModelloDichiarativo::isa) {
            $note = trim((string) ($request->input['note'] ?? ''));
            $dichiarazione->annotazioni = $note === '' ? null : mb_substr($note, 0, 1768);
            $this->dataMapper->save($dichiarazione);
            $this->aggiungiMessaggio('Note aggiuntive salvate: ricalcolare il modello ISA.');
        }
        return $this->vaiAllaDichiarazione($dichiarazione);
    }

    /**
     * Stampa del software ufficiale: modello ISA compilato ("modello") o
     * esito del calcolo ("esito"), in PDF.
     */
    public function stampaIsa(Dichiarazione $dichiarazione, string $tipo): Response
    {
        $this->autorizza($dichiarazione);
        if (($dichiarazione->modello !== ModelloDichiarativo::isa) || ($dichiarazione->calcoloIsa === null)) {
            $this->aggiungiMessaggio('Stampa disponibile dopo il calcolo del modello ISA.', 'warning');
            return $this->vaiAllaDichiarazione($dichiarazione);
        }
        $motore = new MotoreIsa();
        try {
            $this->vars['contenuto'] = $tipo === 'esito' ? $motore->stampaEsito($dichiarazione->getAnnoModello(), $dichiarazione->calcoloIsa)
                    : $motore->stampaModello($dichiarazione->getAnnoModello(), $dichiarazione->calcoloIsa);
        } catch (\RuntimeException $errore) {
            $this->aggiungiMessaggio('Stampa non riuscita: ' . $errore->getMessage(), 'danger');
            return $this->vaiAllaDichiarazione($dichiarazione);
        }
        $this->vars['nomeFile'] = sprintf('ISA_%s_%s_%d_%s.pdf', $dichiarazione->isa, preg_replace('/\W+/', '', (string) $dichiarazione->soggetto->codiceFiscale), $dichiarazione->anno, $tipo === 'esito' ? 'esito' : 'modello');
        return $this->render->generateData('dichiarazione/modello', $this->vars);
    }

    public function show(Dichiarazione $dichiarazione, string $quadro = '', int $modulo = 1): Response
    {
        $this->autorizza($dichiarazione);
        $quadri = new QuadriDichiarazione($dichiarazione, $this->dataMapper);
        $this->vars['modelloUfficiale'] = (new PdfDichiarazione($this->dataMapper))->isDisponibile($dichiarazione);
        $moduli = $this->getModuli($dichiarazione, $quadri);
        $modulo = isset($moduli[$modulo]) ? $modulo : 1;
        $quadri->usaModulo($modulo);
        $elencoQuadri = $this->getElencoQuadri($dichiarazione, $quadri, $modulo);
        $quadro = isset($elencoQuadri[$quadro]) ? $quadro : array_key_first($elencoQuadri);
        $controlli = $this->getControlli($dichiarazione);
        $this->vars['dichiarazione'] = $dichiarazione;
        $this->vars['soggetto'] = $dichiarazione->soggetto;
        $this->vars['anno'] = $dichiarazione->anno;
        $this->vars['quadri'] = $quadri;
        $this->vars['elencoQuadri'] = $elencoQuadri;
        $this->vars['quadro'] = $quadro;
        $this->vars['righe'] = $this->getRighe($quadri, $quadro, false);
        $this->vars['modulo'] = $modulo;
        $this->vars['moduliDichiarazione'] = $moduli;
        $this->vars['altriQuadri'] = array_diff_key((new QuadroModelloModel($this->dataMapper))->getDenominazioni($dichiarazione->modello, $dichiarazione->getAnnoModello()), $elencoQuadri);
        $this->vars['tipiModulo'] = array_values(array_filter(TipoModulo::cases(), fn(TipoModulo $tipo) => in_array($tipo, [TipoModulo::principale, TipoModulo::societaGruppo], true) === false));
        $this->vars['sottoscrizioni'] = (new SottoscrizioneControlloModel($this->dataMapper))->getSottoscrizioni($dichiarazione);
        $this->vars['tipiSottoscrizione'] = SottoscrizioneControllo::SOGGETTI;
        $this->vars['modalitaSaldo'] = ModalitaSaldo::cases();
        $this->vars['dataDifferimento'] = VersamentiIva::getDataDifferimento($dichiarazione);
        $this->vars['errori'] = $controlli->getErrori($dichiarazione, $quadri);
        $this->vars['segnalazioni'] = $controlli->getSegnalazioni($quadri);
        $quadri->usaModulo($modulo);
        $this->vars['avvertenze'] = $controlli->getAvvertenze($quadri, $dichiarazione);
        $this->vars['versamenti'] = iterator_to_array((new VersamentoModel($this->dataMapper))->getGenerati($dichiarazione->soggetto, Dichiarazione::ORIGINE, $dichiarazione->getRiferimento()), false);
        $this->vars['credito'] = match (true) {
            $dichiarazione->modello->isRedditi(), $dichiarazione->modello->isSostituti(), $dichiarazione->modello === ModelloDichiarativo::modello730 => null,
            $dichiarazione->modello->isTrimestrale() => (new VersamentiTr($this->dataMapper))->getCredito($dichiarazione),
            default => (new VersamentiIva($this->dataMapper))->getCredito($dichiarazione),
        };
        $this->vars['riepilogoRedditi'] = match (true) {
            $dichiarazione->modello === ModelloDichiarativo::redditiPf => PropostaRedditi::getRiepilogo($quadri),
            $dichiarazione->modello === ModelloDichiarativo::modello730 => Liquidazione730::getRiepilogo($quadri,
                    $dichiarazione->dichiarazioneConiuge === null ? null : new QuadriDichiarazione($dichiarazione->dichiarazioneConiuge, $this->dataMapper), $dichiarazione->senzaSostituto,
                    $this->getRisultatoIntegrativo($dichiarazione, $quadri)),
            $dichiarazione->modello === ModelloDichiarativo::redditiEnc => PropostaRedditiEnc::getRiepilogo($quadri),
            $dichiarazione->modello->isRedditiSocieta() => PropostaRedditiSocieta::getRiepilogo($quadri),
            $dichiarazione->modello === ModelloDichiarativo::consolidato => PropostaConsolidato::getRiepilogo($quadri),
            $dichiarazione->modello === ModelloDichiarativo::irap => PropostaIrap::getRiepilogo($quadri),
            $dichiarazione->modello === ModelloDichiarativo::certificazioneUnica => PropostaCu::getRiepilogo($quadri),
            $dichiarazione->modello === ModelloDichiarativo::modello770 => Proposta770::getRiepilogo($quadri),
            default => [],
        };
        // IRAP: codici aliquota della regione del rigo IR1 (tabella del Dipartimento delle Finanze)
        $regioneIrap = $dichiarazione->modello === ModelloDichiarativo::irap ? $quadri->get('IR001001', 1) : null;
        $this->vars['aliquoteIrap'] = $regioneIrap === null ? [] : (new AliquoteIrap())->getElenco($dichiarazione->getAnnoModello(), $regioneIrap);
        $this->vars['codiceAliquotaIrap'] = $dichiarazione->modello === ModelloDichiarativo::irap ? $quadri->get('IR001006', 1) : null;
        $this->vars['modelliIsa'] = $dichiarazione->modello->isRedditi() && ($dichiarazione->modello !== ModelloDichiarativo::irap) ? (new ModelliIsa($this->dataMapper))->getModelli($dichiarazione) : [];
        $this->vars['esitoIsa'] = $dichiarazione->modello === ModelloDichiarativo::isa ? CalcoloIsa::getEsito($dichiarazione) : null;
        $this->vars['propostaCpb'] = $dichiarazione->modello === ModelloDichiarativo::isa ? ConcordatoIsa::getProposta($dichiarazione) : null;
        $this->vars['cpbAccettato'] = ($dichiarazione->modello === ModelloDichiarativo::isa) && ConcordatoIsa::isAccettata($quadri);
        $this->vars['calcoloIsaAggiornato'] = ($dichiarazione->modello === ModelloDichiarativo::isa) && (new CalcoloIsa($this->dataMapper))->isAggiornato($dichiarazione, $quadri);
        $this->vars['indiceIsa'] = $dichiarazione->modello === ModelloDichiarativo::isa ? current(iterator_to_array((new IndiceIsaModel($this->dataMapper))->getByAnnoAndCodice($dichiarazione->getAnnoModello(), (string) $dichiarazione->isa), false)) ?: null : null;
        $this->vars['naturaGiuridica'] = $dichiarazione->naturaGiuridica === null ? null : (Frontespizio::TABELLA_NATURA_GIURIDICA[$dichiarazione->naturaGiuridica] ?? null);
        // modello 730: 730 originario e versioni successive (integrativo, rettificativo, comunicazione dei dati rettificati)
        $this->vars['versioni730'] = $dichiarazione->modello === ModelloDichiarativo::modello730 ? iterator_to_array((new DichiarazioneModel($this->dataMapper))->getVersioni($dichiarazione), false) : [];
        $this->vars['creaVersioni730'] = ($dichiarazione->modello === ModelloDichiarativo::modello730) && ($dichiarazione->isModificabile() === false)
                && (($dichiarazione->dichiarazioneConiuge !== null) || ((new Proposta730($this->dataMapper))->getAltraDichiarazione($dichiarazione) === null));
        $this->vars['pageTitle'] = $dichiarazione->getDescrizione() . ' · ' . $dichiarazione->soggetto->nominativo;
        $this->impostaBricioleContribuente($dichiarazione->soggetto, $dichiarazione->anno, $dichiarazione->getDescrizione());
        return $this->render->generateView('dichiarazione/show', $this->vars);
    }

    /**
     * Modifica dei campi di un quadro: i valori cambiati diventano manuali
     * (la proposta non li sovrascrive), "ripristina" li riporta al valore
     * proposto; poi i quadri sono ricalcolati.
     */
    public function quadro(Request $request, Dichiarazione $dichiarazione, string $quadro, int $modulo = 1): Response
    {
        $this->autorizza($dichiarazione);
        if (($bloccata = $this->verificaModificabile($dichiarazione)) !== null) {
            return $bloccata;
        }
        $quadri = new QuadriDichiarazione($dichiarazione, $this->dataMapper);
        $moduli = $this->getModuli($dichiarazione);
        $denominazioni = (new QuadroModelloModel($this->dataMapper))->getDenominazioni($dichiarazione->modello, $dichiarazione->getAnnoModello());
        if ((isset($denominazioni[$quadro]) === false) || (isset($moduli[$modulo]) === false)) {
            return $this->vaiAllaDichiarazione($dichiarazione);
        }
        $quadri->usaModulo($modulo);
        $errori = [];
        if (($request->server['REQUEST_METHOD'] ?? 'GET') === 'POST') {
            $this->verificaCsrf($request);
            $valori = is_array($request->input['valori'] ?? null) ? $request->input['valori'] : [];
            $ripristina = is_array($request->input['ripristina'] ?? null) ? $request->input['ripristina'] : [];
            $modificati = 0;
            foreach ($this->getRighe($quadri, $quadro, true) as $riga) {
                $codice = $riga['campo']->codice;
                if (in_array($codice, $ripristina, true)) {
                    $quadri->ripristina($codice);
                    $modificati++;
                    continue;
                }
                $inviato = $riga['campo']->formato?->isCasella() ? (isset($valori[$codice]) ? '1' : '') : (string) ($valori[$codice] ?? '');
                try {
                    $normalizzato = $riga['campo']->formato?->normalizza($inviato);
                } catch (\InvalidArgumentException $errore) {
                    $errori[$codice] = $errore->getMessage();
                    continue;
                }
                $attuale = $quadri->get($codice);
                if ($normalizzato !== (($attuale === '') ? null : $attuale)) {
                    $quadri->imposta($codice, $inviato);
                    $modificati++;
                }
            }
            if (count($errori) === 0) {
                $primaTransazione = $this->dataMapper->startTransaction();
                $quadri->salva();
                $this->proponiQuadri($dichiarazione);
                $this->dataMapper->commitTransaction($primaTransazione);
                $this->aggiungiMessaggio($modificati === 0 ? 'Nessun campo modificato.' : 'Quadro ' . $quadro . ' salvato e totali ricalcolati (' . $modificati . ' campi modificati).');
                return $this->vaiAllaDichiarazione($dichiarazione, $quadro, $modulo);
            }
        }
        $this->vars['dichiarazione'] = $dichiarazione;
        $this->vars['soggetto'] = $dichiarazione->soggetto;
        $this->vars['anno'] = $dichiarazione->anno;
        $this->vars['quadri'] = $quadri;
        $this->vars['quadro'] = $quadro;
        $this->vars['modulo'] = $modulo;
        $this->vars['etichettaModulo'] = $moduli[$modulo];
        $this->vars['denominazioneQuadro'] = $denominazioni[$quadro];
        $this->vars['righe'] = $this->getRighe($quadri, $quadro, true);
        $this->vars['erroriCampi'] = $errori;
        $this->vars['inviati'] = $request->input['valori'] ?? null;
        $this->vars['pageTitle'] = 'Quadro ' . $dichiarazione->modello->getSiglaQuadro($quadro) . ' · ' . $dichiarazione->getDescrizione();
        $this->impostaBricioleContribuente($dichiarazione->soggetto, $dichiarazione->anno, $this->vars['pageTitle']);
        return $this->render->generateView('dichiarazione/quadro', $this->vars);
    }

    /**
     * Prospetto D delle rettifiche della detrazione: il totale va nel rigo
     * VF70 del modulo, ricalcolando i quadri.
     */
    public function rettifiche(Request $request, Dichiarazione $dichiarazione, int $modulo = 1): Response
    {
        $this->autorizza($dichiarazione);
        if (($bloccata = $this->bloccaIsa($dichiarazione)) !== null) {
            return $bloccata;
        }
        if (($bloccata = $this->verificaModificabile($dichiarazione)) !== null) {
            return $bloccata;
        }
        $moduli = $this->getModuli($dichiarazione);
        if (($dichiarazione->modello->isTrimestrale()) || (isset($moduli[$modulo]) === false)) {
            return $this->vaiAllaDichiarazione($dichiarazione);
        }
        $model = new RettificaDetrazioneModel($this->dataMapper);
        $esistenti = $model->getRighi($dichiarazione, $modulo);
        $errori = [];
        $prospetto = new ProspettoRettifiche($this->dataMapper);
        $proposta = $prospetto->getProposta($dichiarazione->soggetto, $dichiarazione->anno, $this->getAttivitaModulo($dichiarazione, $modulo), $esistenti[3]->valoreRimanenze ?? null, $esistenti[3]->aliquotaRimanenze ?? null);
        if (($request->server['REQUEST_METHOD'] ?? 'GET') === 'POST') {
            $this->verificaCsrf($request);
            $importi = is_array($request->input['importi'] ?? null) ? $request->input['importi'] : [];
            $note = is_array($request->input['note'] ?? null) ? $request->input['note'] : [];
            $valori = [];
            foreach (array_keys(ProspettoRettifiche::RIGHI) as $rigo) {
                $valori[$rigo] = $this->leggiImporto($importi[$rigo] ?? '', $errori, $rigo, 'Importo non valido nel rigo ' . $rigo . '.');
            }
            $rimanenze = is_array($request->input['rimanenze'] ?? null) ? $request->input['rimanenze'] : [];
            $valoreRimanenze = $this->leggiImporto($rimanenze['valore'] ?? '', $errori, 'rimanenze', 'Valore delle rimanenze non valido.');
            $aliquotaRimanenze = $this->leggiImporto($rimanenze['aliquota'] ?? '', $errori, 'rimanenze', 'Aliquota delle rimanenze non valida.');
            if (($aliquotaRimanenze !== null) && (($aliquotaRimanenze < 0) || ($aliquotaRimanenze > 100))) {
                $errori['rimanenze'] = 'Aliquota delle rimanenze non valida.';
            }
            if (count($errori) === 0) {
                // valore e aliquota uguali alla proposta (o vuoti) la seguono anche dopo
                $proposte = $proposta['rimanenze'] ?? ['valoreProposto' => null, 'aliquotaProposta' => null];
                $valoreRimanenze = ($valoreRimanenze === null) || (abs($valoreRimanenze - $proposte['valoreProposto']) < 0.005) ? null : $valoreRimanenze;
                $aliquotaRimanenze = ($aliquotaRimanenze === null) || (abs($aliquotaRimanenze - ($proposte['aliquotaProposta'] ?? -1.0)) < 0.005) ? null : $aliquotaRimanenze;
                $primaTransazione = $this->dataMapper->startTransaction();
                $aggiornata = ProspettoRettifiche::impostaRimanenze($prospetto->salvaEsclusi($proposta, is_array($request->input['esclusi'] ?? null) ? $request->input['esclusi'] : []), $valoreRimanenze, $aliquotaRimanenze);
                // il rigo 3 segue la proposta finché non è stato cambiato a mano
                if (($valori[3] !== null) && ProspettoRettifiche::haProposta($proposta) && (abs($valori[3] - $proposta['totale']) < 0.005)) {
                    $valori[3] = (float) $aggiornata['totale'];
                }
                foreach ($valori as $rigo => $valore) {
                    $this->salvaRettifica($dichiarazione, $modulo, $rigo, $valore, trim((string) ($note[$rigo] ?? '')), $esistenti[$rigo] ?? null, $rigo === 3 ? [$valoreRimanenze, $aliquotaRimanenze] : [null, null]);
                }
                $this->proponiQuadri($dichiarazione);
                $this->dataMapper->commitTransaction($primaTransazione);
                $this->aggiungiMessaggio('Prospetto D salvato e quadri ricalcolati.');
                return $this->vaiAllaDichiarazione($dichiarazione, 'VF', $modulo);
            }
        }
        $this->vars['dichiarazione'] = $dichiarazione;
        $this->vars['soggetto'] = $dichiarazione->soggetto;
        $this->vars['anno'] = $dichiarazione->anno;
        $this->vars['modulo'] = $modulo;
        $this->vars['etichettaModulo'] = $moduli[$modulo];
        $this->vars['righi'] = ProspettoRettifiche::RIGHI;
        $this->vars['esistenti'] = $esistenti;
        $this->vars['proposta'] = $proposta;
        $this->vars['erroriCampi'] = $errori;
        $this->vars['pageTitle'] = 'Prospetto D · ' . $dichiarazione->getDescrizione();
        $this->impostaBricioleContribuente($dichiarazione->soggetto, $dichiarazione->anno, $this->vars['pageTitle']);
        return $this->render->generateView('dichiarazione/rettifiche', $this->vars);
    }

    /**
     * Attività separata del modulo: la prima è il modulo 1.
     */
    private function getAttivitaModulo(Dichiarazione $dichiarazione, int $modulo): ?Attivita
    {
        if ($modulo === 1) {
            $attivita = (new AttivitaSeparate($this->dataMapper))->getAttivita($dichiarazione->soggetto, $dichiarazione->anno);
            return count($attivita) === 0 ? null : reset($attivita);
        }
        foreach ((new ModuloDichiarazioneModel($this->dataMapper))->getModuli($dichiarazione) as $moduloDichiarazione) {
            if ($moduloDichiarazione->numero === $modulo) {
                return $moduloDichiarazione->attivita;
            }
        }
        return null;
    }

    /**
     * Importo scritto all'italiana (punto delle migliaia, virgola decimale);
     * vuoto: null. Se non è un numero registra l'errore sotto la chiave.
     */
    private function leggiImporto(mixed $testo, array &$errori, int|string $chiave, string $messaggio): ?float
    {
        $testo = str_replace(['.', ','], ['', '.'], trim(is_scalar($testo) ? (string) $testo : ''));
        if (($testo !== '') && (is_numeric($testo) === false)) {
            $errori[$chiave] = $messaggio;
            return null;
        }
        return $testo === '' ? null : (float) $testo;
    }

    /**
     * @param array{0: ?float, 1: ?float} $rimanenze valore e aliquota corretti a mano (solo rigo 3)
     */
    private function salvaRettifica(Dichiarazione $dichiarazione, int $modulo, int $rigo, ?float $importo, string $nota, ?RettificaDetrazione $rettifica, array $rimanenze = [null, null]): void
    {
        if ($importo === null) {
            if ($rettifica !== null) {
                $this->dataMapper->delete($rettifica);
            }
            return;
        }
        $rettifica ??= new RettificaDetrazione($this->dataMapper);
        $rettifica->dichiarazione = $dichiarazione;
        $rettifica->modulo = $modulo;
        $rettifica->rigo = $rigo;
        $rettifica->importo = $importo;
        $rettifica->nota = $nota === '' ? null : mb_substr($nota, 0, 255);
        [$rettifica->valoreRimanenze, $rettifica->aliquotaRimanenze] = $rimanenze;
        $this->dataMapper->save($rettifica);
    }

    /**
     * Ripropone i quadri dai dati della suite (i valori manuali restano).
     */
    public function proponi(Request $request, Dichiarazione $dichiarazione): Response
    {
        $this->autorizza($dichiarazione);
        $this->verificaCsrf($request);
        if (($bloccata = $this->verificaModificabile($dichiarazione)) !== null) {
            return $bloccata;
        }
        $this->proponiQuadri($dichiarazione);
        $this->aggiungiMessaggio('Quadri riproposti dai dati della suite; i valori inseriti a mano sono stati mantenuti.');
        return $this->vaiAllaDichiarazione($dichiarazione);
    }

    public function update(Request $request, Dichiarazione $dichiarazione): Response
    {
        $this->autorizza($dichiarazione);
        if (($bloccata = $this->bloccaIsa($dichiarazione)) !== null) {
            return $bloccata;
        }
        if (($bloccata = $this->verificaModificabile($dichiarazione)) !== null) {
            return $bloccata;
        }
        $form = new DichiarazioneForm($dichiarazione);
        if ($this->isInvioValido($request, $form)) {
            $dichiarazione = $form->resolveEntity();
            foreach ([$dichiarazione->dichiarante, $dichiarazione->intermediario?->soggetto, $dichiarazione->vistoProfessionista, $dichiarazione->vistoCaf, $dichiarazione->vistoResponsabileCaf, $dichiarazione->sostituto, $dichiarazione->dichiarazioneConiuge?->soggetto, $dichiarazione->associazioneProfessionale] as $collegato) {
                if (($collegato !== null) && ($collegato->studio->id !== $this->studio->id)) {
                    return $this->vaiAllaDichiarazione($dichiarazione);
                }
            }
            $this->dataMapper->save($dichiarazione);
            $this->aggiungiMessaggio('Frontespizio salvato.');
            return $this->vaiAllaDichiarazione($dichiarazione);
        }
        $this->vars['formEntity'] = $form->isSubmitted() ? $form->getEntityDataToStandardEntity() : $dichiarazione;
        $this->vars['errors'] = $form->getFilterErrors();
        $this->vars['dichiarazione'] = $dichiarazione;
        $this->vars['soggetto'] = $dichiarazione->soggetto;
        $this->vars['anno'] = $dichiarazione->anno;
        $this->vars['tipologie'] = TipologiaDichiarazione::cases();
        $this->vars['codiciCarica'] = CodiceCaricaIva::cases();
        $this->vars['impegni'] = ImpegnoPresentazione::cases();
        $this->vars['canoniRai'] = CanoneRai::cases();
        $this->vars['nature'] = Frontespizio::TABELLA_NATURA_GIURIDICA;
        $this->vars['istituzioniOttoPerMille'] = OttoPerMille::cases();
        $this->vars['finalitaStato'] = OttoPerMille::getFinalitaStato();
        $this->vars['finalitaCinquePerMille'] = CinquePerMille::cases();
        $partiti = [];
        foreach (PartitiDuePerMille::getPartiti($dichiarazione->anno) as $codice => $partito) {
            $partiti[$codice] = $partito . ' (' . $codice . ')';
        }
        $this->vars['partitiDuePerMille'] = $partiti;
        $this->vars['intermediari'] = iterator_to_array((new IntermediarioModel($this->dataMapper))->getElenco($this->studio));
        // modello 730: i 730 dello stesso anno degli altri contribuenti dello studio, per la dichiarazione congiunta
        $this->vars['dichiarazioniConiuge'] = [];
        if ($dichiarazione->modello === ModelloDichiarativo::modello730) {
            foreach ((new DichiarazioneModel($this->dataMapper))->getByModello(ModelloDichiarativo::modello730) as $altra) {
                if (($altra->studio->id === $this->studio->id) && ($altra->anno === $dichiarazione->anno) && ($altra->soggetto->id !== $dichiarazione->soggetto->id)) {
                    $this->vars['dichiarazioniConiuge'][$altra->id] = $altra->soggetto->nominativo . ' - ' . $altra->soggetto->codiceFiscale . ' · ' . $altra->getDescrizione();
                }
            }
        }
        // caselle "730 integrativo" e "730 rettificativo" (istruzioni 730, frontespizio; circolare per la liquidazione, par. 21.5)
        $this->vars['codiciIntegrativo'] = [1 => '1 - maggior credito, minor debito o imposta invariata', 2 => '2 - solo i dati del sostituto d\'imposta', 3 => '3 - dati del sostituto e altri dati (maggior credito, minor debito o imposta invariata)'];
        $this->vars['codiciRettificativo'] = [1 => '1 - errori senza visto infedele', 2 => '2 - errori con visto infedele', 3 => '3 - errori con e senza visto infedele'];
        $this->vars['pageTitle'] = 'Frontespizio · ' . $dichiarazione->getDescrizione();
        $this->impostaBricioleContribuente($dichiarazione->soggetto, $dichiarazione->anno, $this->vars['pageTitle']);
        return $this->render->generateView('dichiarazione/form', $this->vars, $form->getResponseType());
    }

    /**
     * Registra in Deleghe F24 il saldo da versare e il credito da
     * compensare (oltre 5.000 euro solo alla presentazione).
     */
    public function versamenti(Request $request, Dichiarazione $dichiarazione): Response
    {
        $this->autorizza($dichiarazione);
        if (($bloccata = $this->bloccaIsa($dichiarazione)) !== null) {
            return $bloccata;
        }
        $this->verificaCsrf($request);
        if ($dichiarazione->modello->isSostituti()) {
            $this->aggiungiMessaggio('Le ritenute si versano mese per mese dalla Contabilità (ritenute operate, codice tributo 1040): la dichiarazione non ha versamenti propri.', 'warning');
            return $this->vaiAllaDichiarazione($dichiarazione);
        }
        if ($dichiarazione->modello === ModelloDichiarativo::redditiSp) {
            $this->aggiungiMessaggio('Redditi SP: la società non versa imposte sul reddito (imputato ai soci); le imposte sostitutive del quadro RQ si registrano in Deleghe.', 'warning');
            return $this->vaiAllaDichiarazione($dichiarazione);
        }
        // 730 integrativo con il codice 1: saldo e acconti restano quelli del 730 originario, i rimborsi li esegue il sostituto o l'Agenzia;
        // comunicazione dei dati rettificati: nessun versamento (i versamenti del 730 rettificativo sostituiscono quelli del 730 originario)
        if ($dichiarazione->isIntegrativoImposte() || $dichiarazione->comunicazioneRettificati) {
            $this->aggiungiMessaggio($dichiarazione->comunicazioneRettificati ? 'La comunicazione dei dati rettificati non ha versamenti propri.'
                    : 'Il 730 integrativo con il codice 1 non cambia i versamenti del 730 originario: gli importi da rimborsare (righi da 171 a 179 del 730-3) li restituisce il sostituto in busta paga o, senza sostituto, l\'Agenzia delle Entrate.', 'warning');
            return $this->vaiAllaDichiarazione($dichiarazione);
        }
        // 730: versamenti con l'F24 senza sostituto (saldo e acconti) e imposte sostitutive, crediti da compensare (prospetto 730-3)
        if ($dichiarazione->modello->isRedditi() || ($dichiarazione->modello === ModelloDichiarativo::modello730)) {
            $quadri = new QuadriDichiarazione($dichiarazione, $this->dataMapper);
            $servizio = new VersamentiRedditi($this->dataMapper);
            $rate = (int) ($request->input['numeroRate'] ?? 0);
            $dichiarazione->modalitaSaldo = ModalitaSaldo::tryFrom((string) ($request->input['modalitaSaldo'] ?? '')) ?? $dichiarazione->modalitaSaldo;
            if ($dichiarazione->modello === ModelloDichiarativo::modello730) {
                // rateazione con l'F24 del saldo e del primo acconto senza sostituto dal rigo F6 (colonna 7); con il sostituto è in busta paga
                $rate = $dichiarazione->senzaSostituto ? $quadri->getImporto('QF006007', 1) : 0;
                $dichiarazione->modalitaSaldo = $rate > 1 ? ModalitaSaldo::rate : ModalitaSaldo::unicaSoluzione;
            }
            $dichiarazione->numeroRate = $rate > 1 ? $rate : null;
            try {
                $primaTransazione = $this->dataMapper->startTransaction();
                $this->dataMapper->save($dichiarazione);
                $messaggi = array_merge($servizio->registraVersamenti($dichiarazione, $quadri), $servizio->registraCrediti($dichiarazione, $quadri));
                $this->dataMapper->commitTransaction($primaTransazione);
                $this->aggiungiMessaggio(implode(' ', $messaggi), 'info');
            } catch (\InvalidArgumentException $errore) {
                $this->aggiungiMessaggio('Versamenti non registrati: ' . $errore->getMessage(), 'danger');
            }
            return $this->vaiAllaDichiarazione($dichiarazione);
        }
        $quadri = new QuadriDichiarazione($dichiarazione, $this->dataMapper);
        $servizio = new VersamentiIva($this->dataMapper);
        $modalita = ModalitaSaldo::tryFrom((string) ($request->input['modalitaSaldo'] ?? '')) ?? $dichiarazione->modalitaSaldo;
        $rate = (int) ($request->input['numeroRate'] ?? 0);
        $data = \DateTimeImmutable::createFromFormat('!Y-m-d', (string) ($request->input['dataDifferimento'] ?? ''));
        $dichiarazione->modalitaSaldo = $modalita;
        $dichiarazione->numeroRate = $rate > 1 ? $rate : null;
        $dichiarazione->dataDifferimento = ($modalita === ModalitaSaldo::differito) && ($data !== false) ? new SismaDate($data->format('Y-m-d')) : null;
        $dichiarazione->maggiorazioneUlteriore = ($modalita === ModalitaSaldo::differito) && isset($request->input['maggiorazioneUlteriore']);
        try {
            $primaTransazione = $this->dataMapper->startTransaction();
            $this->dataMapper->save($dichiarazione);
            $messaggi = $dichiarazione->modello->isTrimestrale() ? (new VersamentiTr($this->dataMapper))->registraCredito($dichiarazione, $quadri)
                    : array_merge($servizio->registraSaldo($dichiarazione, $quadri), $servizio->registraCredito($dichiarazione, $quadri), $servizio->registraProrata($dichiarazione, $quadri));
            $this->dataMapper->commitTransaction($primaTransazione);
            $this->aggiungiMessaggio(implode(' ', $messaggi), 'info');
        } catch (\InvalidArgumentException $errore) {
            $this->aggiungiMessaggio('Versamenti non registrati: ' . $errore->getMessage(), 'danger');
        }
        return $this->vaiAllaDichiarazione($dichiarazione);
    }

    /**
     * Segna la dichiarazione come presentata (data e protocollo, credito in
     * Deleghe) o la riporta in bozza.
     */
    public function stato(Request $request, Dichiarazione $dichiarazione, StatoDichiarazione $stato): Response
    {
        $this->autorizza($dichiarazione);
        $this->verificaCsrf($request);
        $quadri = new QuadriDichiarazione($dichiarazione, $this->dataMapper);
        $servizio = new VersamentiIva($this->dataMapper);
        $primaTransazione = $this->dataMapper->startTransaction();
        if ($stato === StatoDichiarazione::presentata) {
            $controlli = $this->getControlli($dichiarazione);
            $errori = $controlli->getErrori($dichiarazione, $quadri);
            if ((count($controlli->getSegnalazioni($quadri)) > 0) && ($dichiarazione->flagConferma === false)) {
                $errori[] = 'Dati non coerenti da correggere o confermare nel frontespizio.';
            }
            if (count($errori) > 0) {
                $this->dataMapper->commitTransaction($primaTransazione);
                $this->aggiungiMessaggio('Correggere prima la dichiarazione: ' . implode(' ', $errori), 'danger');
                return $this->vaiAllaDichiarazione($dichiarazione);
            }
            $data = \DateTimeImmutable::createFromFormat('!Y-m-d', (string) ($request->input['dataPresentazione'] ?? ''));
            $dichiarazione->dataPresentazione = new SismaDate($data === false ? 'today' : $data->format('Y-m-d'));
            $protocollo = trim((string) ($request->input['protocollo'] ?? ''));
            $dichiarazione->protocollo = $protocollo === '' ? null : mb_substr($protocollo, 0, 50);
            $dichiarazione->stato = $stato;
            $this->dataMapper->save($dichiarazione);
            $messaggi = match (true) {
                $dichiarazione->modello === ModelloDichiarativo::redditiSp, $dichiarazione->modello->isSostituti(), $dichiarazione->modello === ModelloDichiarativo::modello730 => [],
                $dichiarazione->modello->isRedditi() => (new VersamentiRedditi($this->dataMapper))->registraCrediti($dichiarazione, $quadri),
                $dichiarazione->modello->isTrimestrale() => (new VersamentiTr($this->dataMapper))->registraCredito($dichiarazione, $quadri),
                default => array_merge($servizio->registraCredito($dichiarazione, $quadri), $servizio->registraProrata($dichiarazione, $quadri)),
            };
        } else {
            $dichiarazione->dataPresentazione = null;
            $dichiarazione->protocollo = null;
            $dichiarazione->stato = $stato;
            $this->dataMapper->save($dichiarazione);
            $messaggi = match (true) {
                $dichiarazione->modello === ModelloDichiarativo::redditiSp, $dichiarazione->modello->isSostituti(), $dichiarazione->modello === ModelloDichiarativo::modello730 => [],
                $dichiarazione->modello->isRedditi() => (new VersamentiRedditi($this->dataMapper))->annullaCrediti($dichiarazione),
                $dichiarazione->modello->isTrimestrale() => (new VersamentiTr($this->dataMapper))->annullaCredito($dichiarazione),
                default => $servizio->annullaCredito($dichiarazione),
            };
        }
        $this->dataMapper->commitTransaction($primaTransazione);
        $this->aggiungiMessaggio(trim('Dichiarazione ' . mb_strtolower($stato->getLabel()) . '. ' . implode(' ', $messaggi)));
        return $this->vaiAllaDichiarazione($dichiarazione);
    }

    public function delete(Request $request, Dichiarazione $dichiarazione): Response
    {
        $this->autorizza($dichiarazione);
        $this->verificaCsrf($request);
        if (($bloccata = $this->verificaModificabile($dichiarazione)) !== null) {
            return $bloccata;
        }
        $soggetto = $dichiarazione->soggetto;
        $anno = $dichiarazione->anno;
        if (count((new DichiarazioneModel($this->dataMapper))->getVersioni($dichiarazione)) > 0) {
            $this->aggiungiMessaggio('Il 730 ha un 730 integrativo, rettificativo o una comunicazione dei dati rettificati: elimina prima quelli.', 'warning');
            return $this->vaiAllaDichiarazione($dichiarazione);
        }
        $primaTransazione = $this->dataMapper->startTransaction();
        // le versioni del 730 hanno il riferimento dei versamenti del 730 originario: eliminarle non li tocca
        $esito = $dichiarazione->dichiarazioneOriginale !== null ? null : (new ArchivioVersamenti($this->dataMapper))->registra($soggetto, Dichiarazione::ORIGINE, $dichiarazione->getRiferimento(), []);
        $messaggi = match (true) {
            $dichiarazione->modello === ModelloDichiarativo::redditiSp, $dichiarazione->modello->isSostituti(), $dichiarazione->modello === ModelloDichiarativo::modello730 => [],
            $dichiarazione->modello->isRedditi() => (new VersamentiRedditi($this->dataMapper))->annullaCrediti($dichiarazione),
            $dichiarazione->modello->isTrimestrale() => (new VersamentiTr($this->dataMapper))->annullaCredito($dichiarazione),
            default => (new VersamentiIva($this->dataMapper))->annullaCredito($dichiarazione),
        };
        foreach ((new ValoreDichiarazioneModel($this->dataMapper))->getValori($dichiarazione) as $valore) {
            $this->dataMapper->delete($valore);
        }
        foreach ((new ModuloDichiarazioneModel($this->dataMapper))->getModuli($dichiarazione) as $modulo) {
            $this->dataMapper->delete($modulo);
        }
        foreach ((new SottoscrizioneControlloModel($this->dataMapper))->getSottoscrizioni($dichiarazione) as $sottoscrizione) {
            $this->dataMapper->delete($sottoscrizione);
        }
        $this->dataMapper->delete($dichiarazione);
        $this->dataMapper->commitTransaction($primaTransazione);
        $this->aggiungiMessaggio(trim('Dichiarazione eliminata. ' . implode(' ', array_merge($messaggi, $esito?->differenze ?? []))));
        return $this->vaiAlContribuente($soggetto, $anno);
    }

    public function scarica(Dichiarazione $dichiarazione): Response
    {
        $this->autorizza($dichiarazione);
        if (($bloccata = $this->bloccaIsa($dichiarazione)) !== null) {
            return $bloccata;
        }
        try {
            $this->vars['contenuto'] = match (true) {
                $dichiarazione->modello === ModelloDichiarativo::irap => (new GeneratoreIrap($this->dataMapper))->genera($dichiarazione),
                $dichiarazione->modello === ModelloDichiarativo::modello730 => (new Generatore730($this->dataMapper))->genera($dichiarazione),
                $dichiarazione->modello->isRedditi() => (new GeneratoreRedditi($this->dataMapper))->genera($dichiarazione),
                $dichiarazione->modello->isTrimestrale() => (new GeneratoreTr($this->dataMapper))->genera($dichiarazione),
                $dichiarazione->modello->isSostituti() => (new GeneratoreSostituti($this->dataMapper))->genera($dichiarazione),
                default => (new GeneratoreIva($this->dataMapper))->genera($dichiarazione),
            };
        } catch (\InvalidArgumentException | \LengthException $errore) {
            $this->aggiungiMessaggio('File non generato: ' . $errore->getMessage(), 'danger');
            return $this->vaiAllaDichiarazione($dichiarazione);
        }
        $this->vars['tipoContenuto'] = in_array($dichiarazione->modello, [ModelloDichiarativo::irap, ModelloDichiarativo::modello730], true) ? 'application/xml; charset=UTF-8' : null;
        $this->vars['nomeFile'] = match (true) {
            $dichiarazione->modello === ModelloDichiarativo::irap => GeneratoreIrap::getNomeFile($dichiarazione),
            $dichiarazione->modello === ModelloDichiarativo::modello730 => Generatore730::getNomeFile($dichiarazione),
            $dichiarazione->modello->isRedditi() => GeneratoreRedditi::getNomeFile($dichiarazione),
            $dichiarazione->modello->isTrimestrale() => GeneratoreTr::getNomeFile($dichiarazione),
            $dichiarazione->modello->isSostituti() => GeneratoreSostituti::getNomeFile($dichiarazione),
            default => GeneratoreIva::getNomeFile($dichiarazione),
        };
        return $this->render->generateData('dichiarazione/scarica', $this->vars);
    }

    /**
     * Dichiarazione stampata sul modello ufficiale in PDF (PdfDichiarazione),
     * da aprire nel browser.
     */
    public function modello(Dichiarazione $dichiarazione): Response
    {
        $this->autorizza($dichiarazione);
        if (($bloccata = $this->bloccaIsa($dichiarazione)) !== null) {
            return $bloccata;
        }
        $pdf = new PdfDichiarazione($this->dataMapper);
        if ($pdf->isDisponibile($dichiarazione) === false) {
            $this->aggiungiMessaggio('Stampa sul modello ufficiale non disponibile per ' . $dichiarazione->getDescrizione() . '.', 'warning');
            return $this->vaiAllaDichiarazione($dichiarazione);
        }
        $this->vars['contenuto'] = $pdf->genera($dichiarazione);
        $this->vars['nomeFile'] = PdfDichiarazione::getNomeFile($dichiarazione);
        return $this->render->generateData('dichiarazione/modello', $this->vars);
    }

    public function stampa(Dichiarazione $dichiarazione): Response
    {
        $this->autorizza($dichiarazione);
        $quadri = new QuadriDichiarazione($dichiarazione, $this->dataMapper);
        $sezioni = [];
        foreach ($this->getModuli($dichiarazione) as $modulo => $etichetta) {
            $quadri->usaModulo($modulo);
            foreach ($this->getElencoQuadri($dichiarazione, $quadri, $modulo) as $sigla => $denominazione) {
                $righe = $this->getRighe($quadri, $sigla, false);
                if (count($righe) > 0) {
                    $sezioni[] = ['modulo' => $modulo, 'etichetta' => $etichetta, 'quadro' => $sigla, 'denominazione' => $denominazione, 'righe' => $righe];
                }
            }
        }
        $this->vars['dichiarazione'] = $dichiarazione;
        $this->vars['soggetto'] = $dichiarazione->soggetto;
        $this->vars['sezioni'] = $sezioni;
        $this->vars['naturaGiuridica'] = $dichiarazione->naturaGiuridica === null ? null : (Frontespizio::TABELLA_NATURA_GIURIDICA[$dichiarazione->naturaGiuridica] ?? null);
        $this->vars['pageTitle'] = $dichiarazione->getDescrizione() . ' · ' . $dichiarazione->soggetto->nominativo;
        return $this->render->generateView('dichiarazione/stampa', $this->vars);
    }

    /**
     * Modello 730 integrativo, rettificativo o comunicazione dei dati
     * rettificati del CAF o del professionista dal 730 presentato
     * (Versioni730).
     */
    public function creaVersione(Request $request, Dichiarazione $dichiarazione, string $tipo): Response
    {
        $this->autorizza($dichiarazione);
        $this->verificaCsrf($request);
        try {
            $copia = (new Versioni730($this->dataMapper))->crea($dichiarazione, $tipo);
        } catch (\InvalidArgumentException $impedimento) {
            $this->aggiungiMessaggio($impedimento->getMessage(), 'warning');
            return $this->vaiAllaDichiarazione($dichiarazione);
        }
        $this->aggiungiMessaggio('Creato il ' . $copia->getDescrizione() . ($copia->dichiarazioneConiuge === null ? '' : ' (anche del coniuge)') . ' dal 730 presentato: aggiorna i quadri, la data di consegna e, nel frontespizio, il codice della casella.');
        return $this->vaiAllaDichiarazione($copia);
    }

    /**
     * Risultato del 730 integrativo con il codice 1 (righi da 171 a 179),
     * con il coniuge nella congiunta; null per gli altri 730.
     *
     * @return array{righi: array<int, array{0: int, 1: int}>, rimborsato: int, rimborsoAgenzia: int, nonRimborsabile: int, nonAmmesse: string[]}|null
     */
    private function getRisultatoIntegrativo(Dichiarazione $dichiarazione, QuadriDichiarazione $quadri): ?array
    {
        $proposta = new Proposta730($this->dataMapper);
        $originale = $proposta->getQuadriOriginale($dichiarazione);
        if ($originale === null) {
            return null;
        }
        $coniuge = $dichiarazione->dichiarazioneConiuge;
        return Liquidazione730::getRisultatoIntegrativo($quadri->usaModulo(1), $originale, $coniuge === null ? null : new QuadriDichiarazione($coniuge, $this->dataMapper),
                $coniuge === null ? null : $proposta->getQuadriOriginale($coniuge), $dichiarazione->senzaSostituto);
    }

    private function proponiQuadri(Dichiarazione $dichiarazione): void
    {
        if ($dichiarazione->modello === ModelloDichiarativo::iva) {
            (new PropostaIva($this->dataMapper))->proponi($dichiarazione);
        } elseif ($dichiarazione->modello === ModelloDichiarativo::ivaTr) {
            (new PropostaTr($this->dataMapper))->proponi($dichiarazione);
        } elseif ($dichiarazione->modello === ModelloDichiarativo::redditiPf) {
            (new PropostaRedditi($this->dataMapper))->proponi($dichiarazione);
        } elseif ($dichiarazione->modello === ModelloDichiarativo::modello730) {
            (new Proposta730($this->dataMapper))->proponi($dichiarazione);
        } elseif ($dichiarazione->modello === ModelloDichiarativo::redditiEnc) {
            (new PropostaRedditiEnc($this->dataMapper))->proponi($dichiarazione);
        } elseif ($dichiarazione->modello->isRedditiSocieta()) {
            (new PropostaRedditiSocieta($this->dataMapper))->proponi($dichiarazione);
        } elseif ($dichiarazione->modello === ModelloDichiarativo::consolidato) {
            (new PropostaConsolidato($this->dataMapper))->proponi($dichiarazione);
        } elseif ($dichiarazione->modello === ModelloDichiarativo::irap) {
            (new PropostaIrap($this->dataMapper))->proponi($dichiarazione);
        } elseif ($dichiarazione->modello === ModelloDichiarativo::isa) {
            (new PropostaIsa($this->dataMapper))->proponi($dichiarazione);
        } elseif ($dichiarazione->modello === ModelloDichiarativo::certificazioneUnica) {
            (new PropostaCu($this->dataMapper))->proponi($dichiarazione);
        } elseif ($dichiarazione->modello === ModelloDichiarativo::modello770) {
            (new Proposta770($this->dataMapper))->proponi($dichiarazione);
        }
    }

    /**
     * Quadri della dichiarazione: quelli del modello e quelli compilati a
     * mano, con la denominazione.
     *
     * @return array<string, string>
     */
    private function getElencoQuadri(Dichiarazione $dichiarazione, QuadriDichiarazione $quadri, int $modulo = 1): array
    {
        $denominazioni = (new QuadroModelloModel($this->dataMapper))->getDenominazioni($dichiarazione->modello, $dichiarazione->getAnnoModello());
        $predefiniti = match (true) {
            // modello ISA: i quadri presenti nel modello dell'ISA
            $dichiarazione->modello === ModelloDichiarativo::isa => array_values(array_intersect($dichiarazione->modello->getQuadri(), array_unique(array_map(fn($campo) => $campo->quadro, $quadri->getCatalogo())))),
            ($modulo === 1) || $dichiarazione->modello->isTrimestrale() || $dichiarazione->modello->isSostituti() || ($dichiarazione->modello === ModelloDichiarativo::modello730) => $dichiarazione->modello->getQuadri(),
            $dichiarazione->modello->isRedditi() => [],
            default => array_diff($dichiarazione->modello->getQuadri(), PropostaIva::QUADRI_PRIMO_MODULO, ['VH']),
        };
        $elenco = [];
        foreach (array_unique(array_merge($predefiniti, array_diff($quadri->getQuadriCompilati($modulo), ['V1']))) as $sigla) {
            $elenco[$sigla] = $denominazioni[$sigla] ?? $sigla;
        }
        return $elenco;
    }

    /**
     * Campi del quadro con il valore: tutti quelli del catalogo con
     * $tutti, altrimenti i soli compilati.
     *
     * @return list<array{campo: \Dichiarativi\Application\Entities\CampoModello, valore: ?string, manuale: bool}>
     */
    private function getRighe(QuadriDichiarazione $quadri, string $quadro, bool $tutti): array
    {
        $righe = [];
        foreach ($quadri->getCatalogo() as $codice => $campo) {
            if (($campo->quadro !== $quadro) || (($tutti === false) && ($quadri->get($codice) === null))) {
                continue;
            }
            $righe[] = ['campo' => $campo, 'valore' => $quadri->get($codice), 'manuale' => $quadri->isManuale($codice)];
        }
        return $righe;
    }

    /**
     * Aggiunge un modulo: attività separata, soggetto partecipante a
     * un'operazione straordinaria (con la contabilità da cui proporlo) o
     * prima frazione d'anno.
     */
    public function aggiungiModulo(Request $request, Dichiarazione $dichiarazione): Response
    {
        $this->autorizza($dichiarazione);
        if (($bloccata = $this->bloccaIsa($dichiarazione)) !== null) {
            return $bloccata;
        }
        $this->verificaCsrf($request);
        if (($bloccata = $this->verificaModificabile($dichiarazione)) !== null) {
            return $bloccata;
        }
        if ($dichiarazione->modello === ModelloDichiarativo::certificazioneUnica) {
            return $this->aggiungiCertificazione($request, $dichiarazione);
        }
        $tipo = TipoModulo::tryFrom((string) ($request->input['tipo'] ?? ''));
        $fonte = ctype_digit((string) ($request->input['soggettoFonte'] ?? '')) ? (new SoggettoModel($this->dataMapper))->getEntityById((int) $request->input['soggettoFonte']) : null;
        if (($tipo === null) || ($tipo === TipoModulo::principale) || (($fonte !== null) && ($fonte->studio->id !== $this->studio->id))) {
            $this->aggiungiMessaggio('Tipo di modulo o soggetto non validi.', 'danger');
            return $this->vaiAllaDichiarazione($dichiarazione);
        }
        if (($tipo === TipoModulo::soggettoTrasformato) && ($fonte === null)) {
            $this->aggiungiMessaggio('Indicare il soggetto partecipante all\'operazione straordinaria (dall\'Anagrafica).', 'danger');
            return $this->vaiAllaDichiarazione($dichiarazione);
        }
        $esistenti = (new ModuloDichiarazioneModel($this->dataMapper))->getModuli($dichiarazione);
        $modulo = new ModuloDichiarazione($this->dataMapper);
        $modulo->dichiarazione = $dichiarazione;
        $modulo->numero = max(array_merge([1], array_map(fn(ModuloDichiarazione $esistente) => $esistente->numero, $esistenti))) + 1;
        $modulo->tipo = $tipo;
        $modulo->soggettoFonte = $tipo->hasFonte() ? $fonte : null;
        $descrizione = trim((string) ($request->input['descrizione'] ?? ''));
        $modulo->descrizione = $descrizione === '' ? null : mb_substr($descrizione, 0, 255);
        $data = \DateTimeImmutable::createFromFormat('!Y-m-d', (string) ($request->input['dataOperazione'] ?? ''));
        $modulo->dataOperazione = ($tipo === TipoModulo::soggettoTrasformato) && ($data !== false) ? new SismaDate($data->format('Y-m-d')) : null;
        $primaTransazione = $this->dataMapper->startTransaction();
        $this->dataMapper->save($modulo);
        $this->proponiQuadri($dichiarazione);
        $this->dataMapper->commitTransaction($primaTransazione);
        $this->aggiungiMessaggio($modulo->getEtichetta() . ' aggiunto' . ($modulo->soggettoFonte === null ? ': compilarne i quadri.' : ' e proposto dalla contabilità del soggetto.'));
        return $this->vaiAllaDichiarazione($dichiarazione, '', $modulo->numero);
    }

    /**
     * Certificazione Unica: aggiunge la certificazione di un percipiente
     * (es. compensi senza ritenuta del regime forfetario) con il codice
     * fiscale inserito a mano; gli altri dati si compilano nei quadri.
     */
    private function aggiungiCertificazione(Request $request, Dichiarazione $dichiarazione): Response
    {
        $codiceFiscale = CodiceFiscale::normalizza((string) ($request->input['codiceFiscale'] ?? ''));
        if ((CodiceFiscale::isValidoPersonaFisica($codiceFiscale) || CodiceFiscale::isValidoNumerico($codiceFiscale)) === false) {
            $this->aggiungiMessaggio('Codice fiscale del percipiente non valido.', 'danger');
            return $this->vaiAllaDichiarazione($dichiarazione);
        }
        $quadri = new QuadriDichiarazione($dichiarazione, $this->dataMapper);
        foreach ($quadri->getModuli() as $numero) {
            if ($quadri->get('DA002001', $numero) === $codiceFiscale) {
                $this->aggiungiMessaggio('Il percipiente ha già la certificazione ' . $numero . '.', 'warning');
                return $this->vaiAllaDichiarazione($dichiarazione, 'DA', $numero);
            }
        }
        $numero = max([0, ...$quadri->getModuli()]) + 1;
        $quadri->usaModulo($numero)->imposta('DA002001', $codiceFiscale);
        $primaTransazione = $this->dataMapper->startTransaction();
        $quadri->salva();
        $this->proponiQuadri($dichiarazione);
        $this->dataMapper->commitTransaction($primaTransazione);
        $this->aggiungiMessaggio('Certificazione ' . $numero . ' aggiunta: compilarne i dati del percipiente (DA) e i compensi (AU).');
        return $this->vaiAllaDichiarazione($dichiarazione, 'DA', $numero);
    }

    /**
     * Elimina un modulo oltre al primo con i suoi valori; i moduli
     * successivi sono rinumerati.
     */
    public function eliminaModulo(Request $request, Dichiarazione $dichiarazione, int $numero): Response
    {
        $this->autorizza($dichiarazione);
        $this->verificaCsrf($request);
        if (($bloccata = $this->verificaModificabile($dichiarazione)) !== null) {
            return $bloccata;
        }
        $moduli = (new ModuloDichiarazioneModel($this->dataMapper))->getModuli($dichiarazione);
        foreach ($moduli as $modulo) {
            if (($modulo->numero === $numero) && ($modulo->attivita !== null)) {
                $this->aggiungiMessaggio('Il modulo dell\'attività separata segue le attività della Contabilità: indicare lì l\'ultimo anno dell\'attività.', 'warning');
                return $this->vaiAllaDichiarazione($dichiarazione);
            }
        }
        $quadri = new QuadriDichiarazione($dichiarazione, $this->dataMapper);
        $primaTransazione = $this->dataMapper->startTransaction();
        foreach ($moduli as $modulo) {
            if ($modulo->numero === $numero) {
                $quadri->eliminaModulo($numero);
                $this->dataMapper->delete($modulo);
            }
        }
        $quadri->salva();
        foreach ((new ValoreDichiarazioneModel($this->dataMapper))->getValori($dichiarazione) as $valore) {
            if ($valore->modulo > $numero) {
                $valore->modulo--;
                $this->dataMapper->save($valore);
            }
        }
        foreach ($moduli as $modulo) {
            if ($modulo->numero > $numero) {
                $modulo->numero--;
                $this->dataMapper->save($modulo);
            }
        }
        $this->proponiQuadri($dichiarazione);
        $this->dataMapper->commitTransaction($primaTransazione);
        $this->aggiungiMessaggio('Modulo ' . $numero . ' eliminato.');
        return $this->vaiAllaDichiarazione($dichiarazione);
    }

    /**
     * Aggiunge un componente dell'organo di controllo che sottoscrive la
     * dichiarazione.
     */
    public function aggiungiSottoscrizione(Request $request, Dichiarazione $dichiarazione): Response
    {
        $this->autorizza($dichiarazione);
        if (($bloccata = $this->bloccaIsa($dichiarazione)) !== null) {
            return $bloccata;
        }
        $this->verificaCsrf($request);
        $tipo = (int) ($request->input['tipoSoggetto'] ?? 0);
        $soggetto = ctype_digit((string) ($request->input['soggetto'] ?? '')) ? (new SoggettoModel($this->dataMapper))->getEntityById((int) $request->input['soggetto']) : null;
        $esistenti = (new SottoscrizioneControlloModel($this->dataMapper))->getSottoscrizioni($dichiarazione);
        if ((isset(SottoscrizioneControllo::SOGGETTI[$tipo]) === false) || ($soggetto === null) || ($soggetto->studio->id !== $this->studio->id) || (count($esistenti) >= SottoscrizioneControllo::MASSIMO)) {
            $this->aggiungiMessaggio('Componente non valido o già cinque componenti indicati.', 'danger');
            return $this->vaiAllaDichiarazione($dichiarazione);
        }
        $this->salvaSottoscrizione($dichiarazione, $tipo, $soggetto, count($esistenti) + 1);
        $this->aggiungiMessaggio('Componente dell\'organo di controllo aggiunto.');
        return $this->vaiAllaDichiarazione($dichiarazione);
    }

    /**
     * Propone l'organo di controllo dai legami dell'Anagrafica: revisore
     * (o società di revisione) e sindaci in carica.
     */
    public function proponiSottoscrizioni(Request $request, Dichiarazione $dichiarazione): Response
    {
        $this->autorizza($dichiarazione);
        if (($bloccata = $this->bloccaIsa($dichiarazione)) !== null) {
            return $bloccata;
        }
        $this->verificaCsrf($request);
        $model = new SottoscrizioneControlloModel($this->dataMapper);
        $primaTransazione = $this->dataMapper->startTransaction();
        foreach ($model->getSottoscrizioni($dichiarazione) as $sottoscrizione) {
            $this->dataMapper->delete($sottoscrizione);
        }
        $ordine = 0;
        foreach ((new Frontespizio($this->dataMapper))->getOrganoControllo($dichiarazione->soggetto) as [$tipo, $componente]) {
            if ($ordine < SottoscrizioneControllo::MASSIMO) {
                $this->salvaSottoscrizione($dichiarazione, $tipo, $componente, ++$ordine);
            }
        }
        $this->dataMapper->commitTransaction($primaTransazione);
        $this->aggiungiMessaggio($ordine === 0 ? 'Nessun revisore o sindaco in carica nei legami dell\'Anagrafica.' : 'Organo di controllo proposto dall\'Anagrafica (' . $ordine . ' componenti).');
        return $this->vaiAllaDichiarazione($dichiarazione);
    }

    public function eliminaSottoscrizione(Request $request, SottoscrizioneControllo $sottoscrizione): Response
    {
        $dichiarazione = $sottoscrizione->dichiarazione;
        $this->autorizza($dichiarazione);
        $this->verificaCsrf($request);
        $primaTransazione = $this->dataMapper->startTransaction();
        $this->dataMapper->delete($sottoscrizione);
        foreach ((new SottoscrizioneControlloModel($this->dataMapper))->getSottoscrizioni($dichiarazione) as $indice => $altra) {
            $altra->ordine = $indice + 1;
            $this->dataMapper->save($altra);
        }
        $this->dataMapper->commitTransaction($primaTransazione);
        $this->aggiungiMessaggio('Componente dell\'organo di controllo tolto.');
        return $this->vaiAllaDichiarazione($dichiarazione);
    }

    private function salvaSottoscrizione(Dichiarazione $dichiarazione, int $tipo, Soggetto $soggetto, int $ordine): void
    {
        $sottoscrizione = new SottoscrizioneControllo($this->dataMapper);
        $sottoscrizione->dichiarazione = $dichiarazione;
        $sottoscrizione->ordine = $ordine;
        $sottoscrizione->tipoSoggetto = $tipo;
        $sottoscrizione->soggetto = $soggetto;
        $this->dataMapper->save($sottoscrizione);
    }

    /**
     * Moduli della dichiarazione con l'etichetta, dal primo.
     *
     * @return array<int, string>
     */
    private function getModuli(Dichiarazione $dichiarazione, ?QuadriDichiarazione $quadri = null): array
    {
        if ($dichiarazione->modello === ModelloDichiarativo::certificazioneUnica) {
            // una certificazione per percipiente, con il codice fiscale e il cognome
            $quadri ??= new QuadriDichiarazione($dichiarazione, $this->dataMapper);
            $moduli = [];
            foreach ($quadri->getModuli() ?: [1] as $numero) {
                $nominativo = trim($quadri->get('DA002002', $numero) . ' ' . $quadri->get('DA002003', $numero));
                $moduli[$numero] = 'Certificazione ' . $numero . ($nominativo === '' ? '' : ' · ' . $nominativo);
            }
            return $moduli;
        }
        $moduli = [1 => 'Modulo 1 · ' . TipoModulo::principale->getLabel()];
        foreach ((new ModuloDichiarazioneModel($this->dataMapper))->getModuli($dichiarazione) as $modulo) {
            $moduli[$modulo->numero] = $modulo->getEtichetta();
        }
        // quadri VG e VS successivi al primo (Mod. n. 2, 3, ...) senza un modulo della dichiarazione
        foreach ($quadri?->getModuli() ?? [] as $numero) {
            if (isset($moduli[$numero]) === false) {
                $moduli[$numero] = 'Quadri n. ' . $numero . ' · ' . implode(', ', array_filter($quadri->getQuadriCompilati($numero), fn(string $quadro) => $quadro !== 'V1'));
            }
        }
        ksort($moduli);
        return $moduli;
    }

    /**
     * Controlli del modello della dichiarazione.
     */
    private function getControlli(Dichiarazione $dichiarazione): ControlliIva|ControlliTr|ControlliRedditi|ControlliIsa|ControlliSostituti|Controlli730
    {
        return match (true) {
            $dichiarazione->modello === ModelloDichiarativo::modello730 => new Controlli730($this->dataMapper),
            $dichiarazione->modello->isSostituti() => new ControlliSostituti($this->dataMapper),
            $dichiarazione->modello === ModelloDichiarativo::isa => new ControlliIsa($this->dataMapper),
            $dichiarazione->modello->isRedditi() => new ControlliRedditi($this->dataMapper),
            $dichiarazione->modello->isTrimestrale() => new ControlliTr($this->dataMapper),
            default => new ControlliIva($this->dataMapper),
        };
    }

    /**
     * Funzioni non previste per il modello ISA (frontespizio, moduli,
     * versamenti, file telematico propri: il modello si allega alla
     * dichiarazione Redditi).
     */
    private function bloccaIsa(Dichiarazione $dichiarazione): ?Response
    {
        if ($dichiarazione->modello !== ModelloDichiarativo::isa) {
            return null;
        }
        $this->aggiungiMessaggio('Funzione non prevista per il modello ISA: il modello si allega alla dichiarazione Redditi, con il suo frontespizio e il suo file telematico.', 'warning');
        return $this->vaiAllaDichiarazione($dichiarazione);
    }

    private function autorizza(Dichiarazione $dichiarazione): void
    {
        $this->autorizzaSoggetto($dichiarazione->soggetto);
    }

    private function verificaModificabile(Dichiarazione $dichiarazione): ?Response
    {
        if ($dichiarazione->isModificabile()) {
            return null;
        }
        $this->aggiungiMessaggio('La dichiarazione è presentata: per modificarla riportala in bozza (per la correttiva o l\'integrativa cambiane poi il tipo nel frontespizio).', 'warning');
        return $this->vaiAllaDichiarazione($dichiarazione);
    }
}
