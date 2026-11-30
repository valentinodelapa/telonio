<?php

namespace Deleghe\Application\Services;

use Deleghe\Application\Entities\Delega;
use Deleghe\Application\Enumerations\CanaleConsegna;
use Deleghe\Application\Enumerations\CanalePagamento;
use Deleghe\Application\Enumerations\StatoDelega;
use SismaFramework\Orm\CustomTypes\SismaDate;
use SismaFramework\Orm\CustomTypes\SismaDateTime;
use SismaFramework\Orm\HelperClasses\DataMapper;

/**
 * Passaggio di stato della delega, dalla scheda della delega o su più
 * deleghe insieme (elenco delle deleghe, stampa e PDF con la consegna).
 *
 * La conferma richiede una delega senza errori; la consegna al cliente
 * registra data e canale; la quietanza registra data e protocollo e, per la
 * delega consegnata, il canale del pagamento; tornando indietro i dati della
 * consegna o della quietanza vengono rimossi.
 */
class CambioStatoDelega
{

    public function __construct(private DataMapper $dataMapper = new DataMapper())
    {

    }

    /**
     * Esegue il passaggio e salva la delega.
     *
     * @param array{dataConsegna?: ?SismaDate, canaleConsegna?: ?CanaleConsegna, destinatarioConsegna?: ?string, dataQuietanza?: ?SismaDate, canalePagamento?: ?CanalePagamento, protocollo?: ?string} $dati
     * @return string|null il motivo per cui il passaggio non è possibile
     */
    public function applica(Delega $delega, StatoDelega $stato, array $dati = []): ?string
    {
        if (in_array($stato, $delega->getPassaggi(), true) === false) {
            return 'Passaggio di stato non consentito.';
        }
        if (($stato === StatoDelega::confermata) && ($delega->stato === StatoDelega::bozza) && ((new ControlloDelega($this->dataMapper))->verifica($delega)->isConfermabile() === false)) {
            return 'La delega contiene errori: correggili prima di confermarla.';
        }
        if (($stato === StatoDelega::consegnata) && ($delega->stato === StatoDelega::confermata)) {
            if ((($dati['dataConsegna'] ?? null) === null) || (($dati['canaleConsegna'] ?? null) === null)) {
                return 'Indicare data e canale della consegna al cliente.';
            }
            $delega->dataConsegna = $dati['dataConsegna'];
            $delega->canaleConsegna = $dati['canaleConsegna'];
            $delega->destinatarioConsegna = $dati['destinatarioConsegna'] ?? null;
        } elseif (($stato === StatoDelega::confermata) && ($delega->stato === StatoDelega::consegnata)) {
            $delega->dataConsegna = null;
            $delega->canaleConsegna = null;
            $delega->destinatarioConsegna = null;
        }
        if ($stato === StatoDelega::quietanzata) {
            $canalePagamento = $dati['canalePagamento'] ?? null;
            if ((($dati['dataQuietanza'] ?? null) === null) || (($delega->stato === StatoDelega::consegnata) && ($canalePagamento === null))) {
                return $delega->stato === StatoDelega::consegnata ? 'Indicare data e canale del pagamento.' : 'Indicare la data della quietanza.';
            }
            $delega->dataQuietanza = $dati['dataQuietanza'];
            $delega->canalePagamento = $delega->stato === StatoDelega::consegnata ? $canalePagamento : null;
            $protocollo = trim((string) ($dati['protocollo'] ?? ''));
            $delega->protocollo = $protocollo === '' ? null : mb_substr($protocollo, 0, 50);
        } elseif ($delega->stato === StatoDelega::quietanzata) {
            $delega->dataQuietanza = null;
            $delega->canalePagamento = null;
            $delega->protocollo = null;
        }
        $delega->stato = $stato;
        $delega->dataModifica = new SismaDateTime();
        $this->dataMapper->save($delega);
        return null;
    }

    /**
     * Consegna al cliente con la data di oggi della delega confermata (es.
     * stampata o scaricata per il cliente); quella già consegnata non cambia.
     *
     * @return bool true se la delega è stata consegnata ora
     */
    public function consegna(Delega $delega, CanaleConsegna $canale): bool
    {
        return ($delega->stato === StatoDelega::confermata) && ($this->applica($delega, StatoDelega::consegnata, ['dataConsegna' => new SismaDate(), 'canaleConsegna' => $canale]) === null);
    }
}
