<?php

namespace Oneri\Console\Commands;

use Oneri\Application\Services\TabelleRiferimento\TabellaTipiSpesa;
use SismaFramework\Console\BaseClasses\BaseCommand;

class TabelleOneriCommand extends BaseCommand
{

    #[\Override]
    public function checkCompatibility(string $command): bool
    {
        return $command === 'tabelle-oneri';
    }

    #[\Override]
    protected function help(): string
    {
        return <<<OUTPUT
Usage: sisma tabelle-oneri [--sql=FILE]

Importa o aggiorna i tipi di spesa detraibili e deducibili (codici dei
righi del quadro E del 730 e del quadro RP del modello Redditi PF) dalla
sorgente del modulo Oneri/Database/sorgenti/tipi-spesa.csv, curata dalle
istruzioni ufficiali con la norma per riga.

Options:
  --sql=FILE        scrive lo script SQL invece di aggiornare il database
                    (es. Oneri/Database/dati-riferimento.sql)
OUTPUT;
    }

    #[\Override]
    protected function execute(): bool
    {
        try {
            $tabella = new TabellaTipiSpesa();
            $righe = $tabella->leggi();
            $this->output('Tipi di spesa: ' . count($righe));
            $fileSql = $this->getOption('sql');
            return $fileSql === null ? $this->aggiornaDatabase($tabella, $righe) : $this->scriviSql($fileSql, $tabella, $righe);
        } catch (\Throwable $errore) {
            $this->output('Errore: ' . $errore->getMessage());
            return false;
        }
    }

    private function scriviSql(string $fileSql, TabellaTipiSpesa $tabella, array $righe): bool
    {
        $file = @fopen($fileSql, 'w') ?: throw new \RuntimeException('Impossibile scrivere ' . $fileSql);
        fwrite($file, "-- =====================================================\n"
                . "-- Oneri - tipi di spesa detraibili e deducibili\n"
                . "-- =====================================================\n"
                . "-- Generato con \"sisma tabelle-oneri --sql\" il " . date('d/m/Y H:i') . ": non modificare a mano.\n"
                . "-- Fonte: Oneri/Database/sorgenti/tipi-spesa.csv (norma indicata per tipo).\n"
                . sprintf("-- Righe: tipo_spesa %d.\n", count($righe))
                . "-- Idempotente. Da eseguire dopo schema.sql.\n\n"
                . "SET NAMES utf8mb4;\n\n");
        foreach ($tabella->istruzioni($righe) as $istruzione) {
            fwrite($file, $istruzione . "\n\n");
        }
        fclose($file);
        $this->output('Script scritto in ' . $fileSql);
        return true;
    }

    private function aggiornaDatabase(TabellaTipiSpesa $tabella, array $righe): bool
    {
        $connessione = new \PDO('mysql:host=' . \Config\DATABASE_HOST . ';port=' . \Config\DATABASE_PORT . ';dbname=' . \Config\DATABASE_NAME . ';charset=utf8mb4',
                \Config\DATABASE_USERNAME, \Config\DATABASE_PASSWORD, [\PDO::ATTR_ERRMODE => \PDO::ERRMODE_EXCEPTION]);
        $connessione->beginTransaction();
        foreach ($tabella->istruzioni($righe) as $istruzione) {
            $connessione->exec($istruzione);
        }
        $connessione->commit();
        $this->output('Tipi di spesa aggiornati.');
        return true;
    }
}
