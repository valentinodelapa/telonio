<?php

namespace Oneri\Application\Services\TabelleRiferimento;

use Anagrafica\Application\Services\TabelleRiferimento\GeneratoreSql;

class TabellaTipiSpesa
{

    public const FILE = __DIR__ . '/../../../Database/sorgenti/tipi-spesa.csv';
    public const COLONNE = ['id', 'campo', 'codice', 'rigo730', 'descrizione', 'anno_dal', 'anno_al', 'tracciabile', 'limite_rigo', 'norma'];

    public function __construct(private string $file = self::FILE)
    {

    }

    public function leggi(): array
    {
        $righe = [];
        $chiavi = [];
        foreach ($this->leggiCsv() as $numero => $riga) {
            $tipo = $this->convertiRiga($riga, $numero);
            $chiave = $tipo['campo'] . '|' . $tipo['codice'] . '|' . $tipo['anno_dal'];
            if (isset($righe[$tipo['id']]) || isset($chiavi[$chiave])) {
                throw new \UnexpectedValueException($this->errore($numero, 'id o campo, codice e anno di inizio duplicati'));
            }
            $chiavi[$chiave] = true;
            $righe[$tipo['id']] = $tipo;
        }
        return array_values($righe);
    }

    public function istruzioni(array $righe): \Generator
    {
        yield from (new GeneratoreSql())->generaUpsert('tipo_spesa', self::COLONNE, $righe);
    }

    private function convertiRiga(array $riga, int $numero): array
    {
        $id = self::intero($riga['id']);
        $annoDal = self::intero($riga['anno_dal']);
        $annoAl = self::intero($riga['anno_al']);
        $codice = self::intero($riga['codice']);
        $limite = $riga['limite_rigo'];
        if (($id === null) || ($id < 1) || (preg_match('/^RP\d{3}0\d{2}$/', (string) $riga['campo']) !== 1)) {
            throw new \UnexpectedValueException($this->errore($numero, 'id o campo del modello Redditi PF non validi'));
        }
        if (($riga['codice'] !== null) && (($codice === null) || ($codice > 99))) {
            throw new \UnexpectedValueException($this->errore($numero, 'codice non valido'));
        }
        if (($annoDal === null) || (($riga['anno_al'] !== null) && (($annoAl === null) || ($annoAl < $annoDal)))) {
            throw new \UnexpectedValueException($this->errore($numero, 'anni di validità non validi'));
        }
        if ((in_array($riga['tracciabile'], ['0', '1'], true) === false) || (($limite !== null) && (is_numeric($limite) === false))) {
            throw new \UnexpectedValueException($this->errore($numero, 'tracciabilità o limite non validi'));
        }
        if (($riga['rigo730'] === null) || ($riga['descrizione'] === null) || ($riga['norma'] === null)) {
            throw new \UnexpectedValueException($this->errore($numero, 'rigo del 730, descrizione o norma mancanti'));
        }
        return ['id' => $id, 'campo' => $riga['campo'], 'codice' => $codice, 'rigo730' => $riga['rigo730'], 'descrizione' => $riga['descrizione'],
            'anno_dal' => $annoDal, 'anno_al' => $annoAl, 'tracciabile' => (int) $riga['tracciabile'], 'limite_rigo' => $limite === null ? null : (float) $limite, 'norma' => $riga['norma']];
    }

    private function errore(int $numero, string $messaggio): string
    {
        return basename($this->file) . ', riga ' . $numero . ': ' . $messaggio;
    }

    private static function intero(?string $valore): ?int
    {
        return ($valore !== null) && ctype_digit($valore) ? (int) $valore : null;
    }

    private function leggiCsv(): array
    {
        $file = @fopen($this->file, 'r') ?: throw new \RuntimeException('Impossibile aprire ' . $this->file);
        $intestazione = fgetcsv($file, separator: ';', escape: '');
        if ($intestazione !== self::COLONNE) {
            fclose($file);
            throw new \UnexpectedValueException(basename($this->file) . ': intestazione non valida, attesa ' . implode(';', self::COLONNE));
        }
        $righe = [];
        $numero = 1;
        while (($valori = fgetcsv($file, separator: ';', escape: '')) !== false) {
            $numero++;
            if ($valori === [null]) {
                continue;
            }
            $valori = array_slice(array_pad($valori, count(self::COLONNE), null), 0, count(self::COLONNE));
            $righe[$numero] = array_combine(self::COLONNE, array_map(fn(?string $valore) => ($valore === null) || (trim($valore) === '') ? null : trim($valore), $valori));
        }
        fclose($file);
        return $righe;
    }
}
