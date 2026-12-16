<?php

namespace Deleghe\Application\Services;

use Deleghe\Application\Entities\Ravvedimento;
use Deleghe\Application\Entities\SanzioneCivile;
use Deleghe\Application\Entities\Versamento;
use Deleghe\Application\Enumerations\ModelloF24;
use Deleghe\Application\Enumerations\SezioneF24;

/**
 * Ripartizione dei righi della delega sui modelli F24 necessari, secondo i
 * vincoli del modello e delle specifiche tecniche:
 * - righi per sezione (ordinario), 10 righi complessivi (semplificato),
 *   28 righi (ELIDE);
 * - un solo codice ente per la sezione altri enti previdenziali;
 * - saldo di ogni modello non negativo: i crediti si collocano dopo i
 *   debiti, nei modelli che hanno saldo sufficiente, dividendoli se serve;
 *   collocando i debiti si lasciano liberi in ogni modello tanti righi
 *   quanti sono i crediti della sezione (del modello, nel semplificato);
 * - un credito IMU richiede, nello stesso modello, debiti IMU dello stesso
 *   comune almeno pari al credito; un credito verso la PA (PPAA) debiti
 *   pagabili con esso (elenco del D.M. 14/1/2014);
 * - la detrazione per l'abitazione principale si indica una sola volta,
 *   nel primo modello con la sezione IMU;
 * - i righi di uno stesso gruppo (tributo, sanzione e interessi di un
 *   ravvedimento; contributi e sanzioni civili) vanno nello stesso modello,
 *   il primo che ha spazio per tutti: ogni modello si paga e si addebita da
 *   sé, e un modello non pagato lascerebbe il ravvedimento non perfezionato
 *   (circolare 42/E del 2016, § 4.2). Solo un gruppo più grande di un
 *   modello si divide.
 */
class RipartizioneModelli
{

    /** @var string[] */
    private array $errori = [];
    /** @var callable(Versamento): bool */
    private $compensabileCreditiPa;
    /** @var callable(Versamento): ?string */
    private $gruppo;

    /**
     * @param callable(Versamento): bool|null $compensabileCreditiPa debiti
     *        pagabili con i crediti verso la PA (default: nessuno)
     * @param callable(Versamento): ?string|null $gruppo gruppo del rigo da
     *        tenere nello stesso modello (default: getGruppoOrigine)
     */
    public function __construct(?callable $compensabileCreditiPa = null, ?callable $gruppo = null)
    {
        $this->compensabileCreditiPa = $compensabileCreditiPa ?? fn() => false;
        $this->gruppo = $gruppo ?? self::getGruppoOrigine(...);
    }

    /**
     * Righi generati da un ravvedimento o da un calcolo delle sanzioni
     * civili: il gruppo è il calcolo che li ha generati.
     */
    public static function getGruppoOrigine(Versamento $riga): ?string
    {
        if (in_array($riga->origine, [Ravvedimento::ORIGINE, SanzioneCivile::ORIGINE], true) && ($riga->riferimentoOrigine !== null)) {
            return $riga->origine . ':' . $riga->riferimentoOrigine;
        }
        return null;
    }

    /** @var array<string, int> righi da lasciare liberi per i crediti, per sezione ('' = semplificato) */
    private array $riservati = [];

    /**
     * @param Versamento[] $righe
     * @return ModelloCompilato[]
     */
    public function ripartisci(ModelloF24 $modello, array $righe): array
    {
        $this->errori = [];
        $modelli = [];
        $crediti = array_values(array_filter($righe, fn(Versamento $riga) => $riga->importoCredito > 0));
        $this->riservati = [];
        foreach ($crediti as $credito) {
            $chiave = $modello === ModelloF24::semplificato ? '' : $credito->sezione->value;
            $this->riservati[$chiave] = ($this->riservati[$chiave] ?? 0) + 1;
        }
        $gruppi = [];
        foreach ($righe as $indice => $riga) {
            if (EsitoControllo::centesimi($riga->importoDebito) > 0) {
                $gruppi[($this->gruppo)($riga) ?? 'rigo-' . $indice][] = $riga;
            }
        }
        foreach ($gruppi as $gruppo) {
            $this->collocaDebiti($modelli, $modello, $gruppo);
        }
        usort($crediti, fn(Versamento $a, Versamento $b) => $b->importoCredito <=> $a->importoCredito);
        foreach ($crediti as $riga) {
            $this->collocaCredito($modelli, $modello, $riga, EsitoControllo::centesimi($riga->importoCredito));
        }
        foreach ($modelli as $compilato) {
            if ($compilato->contaRighe(SezioneF24::tributiLocali) > 0) {
                $compilato->conDetrazioneImu = true;
                break;
            }
        }
        return $modelli;
    }

    /**
     * @return string[] crediti che non è stato possibile collocare
     */
    public function getErrori(): array
    {
        return $this->errori;
    }

    /**
     * Righi a debito di un gruppo nel primo modello con spazio per tutti, o
     * in un nuovo modello; il gruppo più grande di un modello vuoto si
     * colloca rigo per rigo.
     *
     * @param Versamento[] $gruppo
     */
    private function collocaDebiti(array &$modelli, ModelloF24 $tipo, array $gruppo): void
    {
        $destinazione = null;
        foreach ($modelli as $compilato) {
            if ($this->haSpazioDebiti($compilato, $tipo, $gruppo)) {
                $destinazione = $compilato;
                break;
            }
        }
        if ($destinazione === null) {
            $destinazione = new ModelloCompilato();
            if ((count($gruppo) > 1) && ($this->haSpazioDebiti($destinazione, $tipo, $gruppo) === false)) {
                foreach ($gruppo as $riga) {
                    $this->collocaDebiti($modelli, $tipo, [$riga]);
                }
                return;
            }
            $modelli[] = $destinazione;
        }
        foreach ($gruppo as $riga) {
            $destinazione->aggiungi($riga, EsitoControllo::centesimi($riga->importoDebito), 0);
        }
    }

    /**
     * Spazio nel modello per tutti i righi a debito del gruppo (i righi
     * uguali a uno già presente vi si accorpano), esclusi i righi riservati
     * ai crediti, con un solo codice ente nella sezione altri enti
     * previdenziali.
     *
     * @param Versamento[] $gruppo
     */
    private function haSpazioDebiti(ModelloCompilato $compilato, ModelloF24 $tipo, array $gruppo): bool
    {
        $ente = $compilato->getCodiceAltroEnte();
        $necessari = [];
        $righiNuovi = [];
        foreach ($gruppo as $riga) {
            if ($riga->sezione === SezioneF24::altriEnti) {
                if (($ente !== null) && ($ente !== $riga->codiceEnte)) {
                    return false;
                }
                $ente = $riga->codiceEnte;
            }
            $chiaveRigo = ModelloCompilato::getChiaveRigo($riga);
            if ($compilato->haDebitoUguale($riga) || isset($righiNuovi[$chiaveRigo])) {
                continue;
            }
            $righiNuovi[$chiaveRigo] = true;
            $chiave = $tipo === ModelloF24::semplificato ? '' : $riga->sezione->value;
            $necessari[$chiave] = ($necessari[$chiave] ?? 0) + 1;
        }
        foreach ($necessari as $chiave => $numero) {
            $sezione = $chiave === '' ? null : SezioneF24::from($chiave);
            $righi = $sezione === null ? ModelloF24::RIGHI_SEMPLIFICATO : $sezione->getRigheModello();
            if (($compilato->contaRighe($sezione) + $numero) > ($righi - $this->riserva($chiave, $righi))) {
                return false;
            }
        }
        return true;
    }

    private function collocaCredito(array $modelli, ModelloF24 $tipo, Versamento $riga, int $credito): void
    {
        $residuo = $credito;
        foreach ($modelli as $compilato) {
            if (($residuo === 0) || ($this->haSpazio($compilato, $tipo, $riga) === false)) {
                continue;
            }
            $disponibile = $compilato->getSaldo();
            if (($riga->sezione === SezioneF24::tributiLocali) && ($riga->codiceTributo?->isImu() === true)) {
                $disponibile = min($disponibile, $this->margineImuComune($compilato, $riga->codiceEnte));
            } elseif ($riga->codiceTributo?->isCreditoPa() === true) {
                $disponibile = min($disponibile, $this->margineCreditiPa($compilato));
            }
            $quota = min($residuo, $disponibile);
            if ($quota > 0) {
                $compilato->aggiungi($riga, 0, $quota);
                $residuo -= $quota;
            }
        }
        if ($residuo > 0) {
            $this->errori[] = sprintf('Il credito %s %s di € %s non trova capienza nei modelli (%s di € %s non collocati).',
                    $riga->sezione->getLabel(), $riga->getCodice(), EsitoControllo::euro($credito), $residuo === $credito ? 'importo intero' : 'quota', EsitoControllo::euro($residuo));
        }
    }

    /**
     * Debiti IMU del comune nel modello non ancora coperti da crediti IMU
     * dello stesso comune.
     */
    private function margineImuComune(ModelloCompilato $compilato, ?string $comune): int
    {
        $margine = 0;
        foreach ($compilato->righe[SezioneF24::tributiLocali->value] as $voce) {
            if (($voce['riga']->codiceEnte === $comune) && ($voce['riga']->codiceTributo?->isImu() === true)) {
                $margine += $voce['debito'] - $voce['credito'];
            }
        }
        return max(0, $margine);
    }

    /**
     * Debiti del modello pagabili con i crediti verso la PA non ancora
     * coperti da crediti PPAA.
     */
    private function margineCreditiPa(ModelloCompilato $compilato): int
    {
        $margine = 0;
        foreach ($compilato->righe as $voci) {
            foreach ($voci as $voce) {
                if (($this->compensabileCreditiPa)($voce['riga'])) {
                    $margine += $voce['debito'];
                } elseif ($voce['riga']->codiceTributo?->isCreditoPa() === true) {
                    $margine -= $voce['credito'];
                }
            }
        }
        return max(0, $margine);
    }

    private function haSpazio(ModelloCompilato $compilato, ModelloF24 $tipo, Versamento $riga): bool
    {
        if (($riga->sezione === SezioneF24::altriEnti) && ($compilato->getCodiceAltroEnte() !== null) && ($compilato->getCodiceAltroEnte() !== $riga->codiceEnte)) {
            return false;
        }
        return match ($tipo) {
            ModelloF24::semplificato => $compilato->contaRighe() < ModelloF24::RIGHI_SEMPLIFICATO,
            default => $compilato->contaRighe($riga->sezione) < $riga->sezione->getRigheModello(),
        };
    }

    /**
     * Righi riservati ai crediti, lasciandone almeno uno per i debiti.
     */
    private function riserva(string $chiave, int $righi): int
    {
        return min($this->riservati[$chiave] ?? 0, $righi - 1);
    }
}
