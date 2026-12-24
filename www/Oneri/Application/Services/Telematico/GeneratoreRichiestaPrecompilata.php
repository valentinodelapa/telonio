<?php

namespace Oneri\Application\Services\Telematico;

use Anagrafica\Application\Entities\DocumentoIdentita;
use Anagrafica\Application\Enumerations\TipoDocumento;
use Deleghe\Application\Services\Telematico\RecordF24;
use Oneri\Application\Entities\ContribuenteRichiesta;
use Oneri\Application\Entities\RichiestaPrecompilata;
use Oneri\Application\Services\Telematico\TracciatoRichiestaPrecompilata as Tracciato;

class GeneratoreRichiestaPrecompilata
{

    private const CODICI_DOCUMENTO = [
        TipoDocumento::cartaIdentita->value => 1,
        TipoDocumento::patente->value => 2,
        TipoDocumento::passaporto->value => 3,
    ];
    private const CODICE_ALTRO_DOCUMENTO = 4;
    private const ERRORE_RECAPITO = 'Indica il cellulare o l\'indirizzo di posta elettronica del richiedente.';

    public function getErrori(RichiestaPrecompilata $richiesta, array $contribuenti): array
    {
        $errori = [];
        if (count($contribuenti) === 0) {
            $errori[] = 'Aggiungi almeno un contribuente alla richiesta.';
        }
        if (count($contribuenti) > Tracciato::CONTRIBUENTI_PER_RICHIESTA) {
            $errori[] = 'Una richiesta può contenere al massimo ' . Tracciato::CONTRIBUENTI_PER_RICHIESTA . ' contribuenti.';
        }
        if ($this->mancaRecapito($richiesta)) {
            $errori[] = self::ERRORE_RECAPITO;
        }
        foreach ($contribuenti as $contribuente) {
            array_push($errori, ...$this->getErroriContribuente($contribuente));
        }
        return $errori;
    }

    public function genera(RichiestaPrecompilata $richiesta, array $contribuenti): string
    {
        $richiedente = $richiesta->richiedente->soggetto;
        $record = [(string) $this->recordA($richiesta), (string) $this->recordB($richiesta)->imposta('numeroRichieste', count($contribuenti))];
        $recordC = $this->recordC($richiedente->codiceFiscale, $contribuenti);
        array_push($record, ...$recordC);
        $record[] = $this->recordZ(count($recordC));
        return implode('', $record);
    }

    public function getErroriAnnullamento(RichiestaPrecompilata $richiesta): array
    {
        $errori = [];
        if ($richiesta->isAnnullabile() === false) {
            $errori[] = 'Si annulla solo una richiesta inviata, indicando il protocollo telematico completo (17 cifre e progressivo di 6 cifre).';
        }
        if ($this->mancaRecapito($richiesta)) {
            $errori[] = self::ERRORE_RECAPITO;
        }
        return $errori;
    }

    public function generaAnnullamento(RichiestaPrecompilata $richiesta): string
    {
        $recordB = $this->recordB($richiesta)
                ->imposta('protocolloAnnullamento', $richiesta->getNumeroProtocollo())
                ->imposta('progressivoAnnullamento', $richiesta->getProgressivoProtocollo());
        return (string) $this->recordA($richiesta) . $recordB . $this->recordZ(0);
    }

    public function getNomeFileAnnullamento(RichiestaPrecompilata $richiesta): string
    {
        return str_replace('.txt', '_annullamento.txt', $this->getNomeFile($richiesta));
    }

    public function getNomeFile(RichiestaPrecompilata $richiesta): string
    {
        return $richiesta->modello->getCodiceFornitura($richiesta->anno) . '_' . $richiesta->richiedente->soggetto->codiceFiscale . '_' . $richiesta->id . '.txt';
    }

    private function getErroriContribuente(ContribuenteRichiesta $contribuente): array
    {
        $soggetto = $contribuente->soggetto;
        $delega = $contribuente->delegaPrecompilata;
        $errori = [];
        $prefisso = $soggetto->nominativo . ': ';
        if ($soggetto->isPersonaFisica() === false) {
            $errori[] = $prefisso . 'la precompilata si richiede solo per le persone fisiche.';
        }
        if ($delega->tipoFirma->isDigitale()) {
            return $errori;
        }
        if ($delega->documentoIdentita === null) {
            $errori[] = $prefisso . 'indica nella delega il documento di identità del contribuente.';
        }
        if ($delega->impronta === null) {
            $errori[] = $prefisso . 'allega alla delega il PDF firmato (serve la sua impronta).';
        }
        if (($contribuente->assenzaDichiarazione === false) && (($contribuente->redditoComplessivo === null) || ($contribuente->rigoDifferenza === null))) {
            $errori[] = $prefisso . 'indica reddito complessivo e rigo differenza della dichiarazione dell\'anno precedente, oppure l\'assenza della dichiarazione.';
        }
        return $errori;
    }

    private function recordA(RichiestaPrecompilata $richiesta): RecordF24
    {
        $fornitore = $richiesta->getFornitoreEffettivo()->soggetto;
        $richiedente = $richiesta->richiedente->soggetto;
        return (new RecordF24(Tracciato::RECORD_A))
                        ->imposta('tipoRecord', 'A')
                        ->imposta('codiceFornitura', $richiesta->modello->getCodiceFornitura($richiesta->anno))
                        ->imposta('tipoFornitore', $fornitore->codiceFiscale === $richiedente->codiceFiscale ? 1 : 10)
                        ->imposta('codiceFiscaleFornitore', $fornitore->codiceFiscale);
    }

    private function mancaRecapito(RichiestaPrecompilata $richiesta): bool
    {
        return ($richiesta->cellulare === null) && ($richiesta->email === null) && ($richiesta->richiedente->email === null) && ($richiesta->richiedente->telefono === null);
    }

    private function recordZ(int $numeroRecordC): string
    {
        return (string) (new RecordF24(Tracciato::RECORD_Z))->imposta('tipoRecord', 'Z')->imposta('numeroRecordB', 1)->imposta('numeroRecordC', $numeroRecordC);
    }

    private function recordB(RichiestaPrecompilata $richiesta): RecordF24
    {
        $richiedente = $richiesta->richiedente->soggetto;
        $record = (new RecordF24(Tracciato::RECORD_B))
                ->imposta('tipoRecord', 'B')
                ->imposta('codiceFiscaleRichiedente', $richiedente->codiceFiscale)
                ->imposta('progressivoModulo', 1)
                ->imposta('tipoRichiedente', (int) $richiesta->tipoRichiedente->value)
                ->impostaTroncato('cellulare', preg_replace('/\D/', '', (string) ($richiesta->cellulare ?? $richiesta->richiedente->telefono)))
                ->impostaTroncato('email', $richiesta->email ?? $richiesta->richiedente->email)
                ->imposta('impegnoRiservatezza', 1);
        if ($richiedente->isPersonaFisica()) {
            return $record->impostaTroncato('cognome', $richiedente->cognome)->impostaTroncato('nome', $richiedente->nome);
        }
        return $record->impostaTroncato('denominazione', $richiedente->nominativo);
    }

    private function recordC(string $codiceFiscaleRichiedente, array $contribuenti): array
    {
        $record = [];
        foreach (array_chunk($contribuenti, Tracciato::CONTRIBUENTI_PER_MODULO) as $indiceModulo => $modulo) {
            $elementi = [];
            foreach ($modulo as $rigo => $contribuente) {
                $elementiContribuente = $this->elementiContribuente($rigo + 1, $contribuente);
                if (count($elementi) + count($elementiContribuente) > Tracciato::ELEMENTI_PER_RECORD) {
                    $record[] = $this->creaRecordC($codiceFiscaleRichiedente, $indiceModulo + 1, $elementi);
                    $elementi = [];
                }
                array_push($elementi, ...$elementiContribuente);
            }
            $record[] = $this->creaRecordC($codiceFiscaleRichiedente, $indiceModulo + 1, $elementi);
        }
        return $record;
    }

    private function creaRecordC(string $codiceFiscaleRichiedente, int $progressivoModulo, array $elementi): string
    {
        return (string) (new RecordF24(Tracciato::RECORD_C))
                        ->imposta('tipoRecord', 'C')
                        ->imposta('codiceFiscaleRichiedente', $codiceFiscaleRichiedente)
                        ->imposta('progressivoModulo', $progressivoModulo)
                        ->imposta('campiNonPosizionali', implode('', $elementi));
    }

    private function elementiContribuente(int $rigo, ContribuenteRichiesta $contribuente): array
    {
        $codice = fn(int $colonna) => sprintf('PR%03d%03d', $rigo, $colonna);
        $delega = $contribuente->delegaPrecompilata;
        $elementi = ElementoNonPosizionale::alfanumerico($codice(1), $contribuente->soggetto->codiceFiscale);
        if ($delega->tipoFirma->isDigitale() === false) {
            array_push($elementi, ...$this->elementiDelega($codice, $contribuente));
        }
        array_push($elementi, ...ElementoNonPosizionale::numerico($codice(10), (int) $delega->tipoFirma->value));
        return $elementi;
    }

    private function elementiDelega(\Closure $codice, ContribuenteRichiesta $contribuente): array
    {
        $delega = $contribuente->delegaPrecompilata;
        $elementi = [];
        if ($contribuente->assenzaDichiarazione === false) {
            array_push($elementi, ...ElementoNonPosizionale::numerico($codice(2), (int) $contribuente->redditoComplessivo));
            array_push($elementi, ...ElementoNonPosizionale::numerico($codice(3), (int) $contribuente->rigoDifferenza));
        }
        array_push($elementi, ...ElementoNonPosizionale::alfanumerico($codice(4), $delega->numero));
        array_push($elementi, ...ElementoNonPosizionale::data($codice(5), $delega->dataConferimento));
        array_push($elementi, ...ElementoNonPosizionale::numerico($codice(6), self::codiceDocumento($delega->documentoIdentita)));
        array_push($elementi, ...ElementoNonPosizionale::alfanumerico($codice(7), (string) $delega->documentoIdentita?->numero));
        if ($contribuente->assenzaDichiarazione) {
            array_push($elementi, ...ElementoNonPosizionale::numerico($codice(8), 1));
        }
        array_push($elementi, ...ElementoNonPosizionale::alfanumerico($codice(9), (string) $delega->impronta));
        return $elementi;
    }

    private static function codiceDocumento(?DocumentoIdentita $documento): int
    {
        return $documento === null ? self::CODICE_ALTRO_DOCUMENTO : (self::CODICI_DOCUMENTO[$documento->tipoDocumento->value] ?? self::CODICE_ALTRO_DOCUMENTO);
    }
}
