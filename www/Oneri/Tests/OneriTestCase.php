<?php

namespace Oneri\Tests;

use Anagrafica\Application\Entities\Soggetto;
use Oneri\Application\Entities\Spesa;
use Oneri\Application\Entities\TipoSpesa;
use Oneri\Application\Enumerations\MetodoPagamento;
use Telonio\Tests\SuiteTestCase;

abstract class OneriTestCase extends SuiteTestCase
{

    protected Soggetto $contribuente;

    #[\Override]
    protected function setUp(): void
    {
        parent::setUp();
        $this->contribuente = $this->creaSoggettoFisico(100, $this->studioPredefinito, 'RSSMRA80A01H501U', 'ROSSI', 'MARIO');
    }

    protected function creaTipo(int $id, string $campo, ?int $codice = null, bool $tracciabile = true, ?float $limiteRigo = null): TipoSpesa
    {
        $tipo = new TipoSpesa($this->dataMapper);
        $tipo->id = $id;
        $tipo->campo = $campo;
        $tipo->codice = $codice;
        $tipo->rigo730 = 'E' . (int) substr($campo, 2, 3);
        $tipo->descrizione = 'Tipo ' . $id;
        $tipo->annoDal = 2025;
        $tipo->tracciabile = $tracciabile;
        $tipo->limiteRigo = $limiteRigo;
        $tipo->norma = 'art. 15 Tuir';
        return $tipo;
    }

    protected function creaSpesa(TipoSpesa $tipo, float $importo, ?Soggetto $familiare = null, MetodoPagamento $metodo = MetodoPagamento::tracciabile, float $percentuale = 100.0): Spesa
    {
        $spesa = new Spesa($this->dataMapper);
        $spesa->studio = $this->studioPredefinito;
        $spesa->soggetto = $this->contribuente;
        $spesa->anno = 2025;
        $spesa->tipoSpesa = $tipo;
        $spesa->familiare = $familiare;
        $spesa->importo = $importo;
        $spesa->percentuale = $percentuale;
        $spesa->metodoPagamento = $metodo;
        return $spesa;
    }
}
