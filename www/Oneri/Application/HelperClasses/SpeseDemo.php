<?php

namespace Oneri\Application\HelperClasses;

use Anagrafica\Application\Entities\Soggetto;
use Oneri\Application\Entities\Spesa;
use Oneri\Application\Enumerations\MetodoPagamento;
use Oneri\Application\Models\TipoSpesaModel;
use SismaFramework\Orm\CustomTypes\SismaDate;
use SismaFramework\Orm\HelperClasses\DataMapper;

class SpeseDemo
{

    public function __construct(private DataMapper $dataMapper)
    {

    }

    public function documento(Soggetto $soggetto, int $anno, int $idTipo, float $importo, string $data, string $descrizione, MetodoPagamento $metodo = MetodoPagamento::tracciabile, ?Soggetto $familiare = null): Spesa
    {
        $spesa = $this->spesa($soggetto, $anno, $idTipo, $importo, $descrizione, $familiare);
        $spesa->dataPagamento = new SismaDate($data);
        $spesa->metodoPagamento = $metodo;
        return $spesa;
    }

    public function riepilogo(Soggetto $soggetto, int $anno, int $idTipo, float $importo, string $descrizione, ?Soggetto $familiare = null): Spesa
    {
        $spesa = $this->spesa($soggetto, $anno, $idTipo, $importo, $descrizione, $familiare);
        $spesa->riepilogativa = true;
        return $spesa;
    }

    public static function pdf(string $testo): string
    {
        $flusso = 'BT /F1 14 Tf 72 760 Td (' . addcslashes($testo, '()\\') . ') Tj ET';
        $oggetti = [
            '<< /Type /Catalog /Pages 2 0 R >>',
            '<< /Type /Pages /Kids [3 0 R] /Count 1 >>',
            '<< /Type /Page /Parent 2 0 R /MediaBox [0 0 595 842] /Contents 4 0 R /Resources << /Font << /F1 5 0 R >> >> >>',
            '<< /Length ' . strlen($flusso) . " >>\nstream\n" . $flusso . "\nendstream",
            '<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica >>',
        ];
        $pdf = "%PDF-1.4\n";
        $posizioni = [];
        foreach ($oggetti as $indice => $oggetto) {
            $posizioni[] = strlen($pdf);
            $pdf .= ($indice + 1) . " 0 obj\n" . $oggetto . "\nendobj\n";
        }
        $inizioXref = strlen($pdf);
        $pdf .= 'xref' . "\n0 " . (count($oggetti) + 1) . "\n0000000000 65535 f \n";
        foreach ($posizioni as $posizione) {
            $pdf .= sprintf("%010d 00000 n \n", $posizione);
        }
        return $pdf . 'trailer << /Size ' . (count($oggetti) + 1) . " /Root 1 0 R >>\nstartxref\n" . $inizioXref . "\n%%EOF\n";
    }

    private function spesa(Soggetto $soggetto, int $anno, int $idTipo, float $importo, string $descrizione, ?Soggetto $familiare): Spesa
    {
        $spesa = new Spesa($this->dataMapper);
        $spesa->studio = $soggetto->studio;
        $spesa->soggetto = $soggetto;
        $spesa->anno = $anno;
        $spesa->tipoSpesa = (new TipoSpesaModel($this->dataMapper))->getEntityById($idTipo);
        $spesa->familiare = $familiare;
        $spesa->importo = $importo;
        $spesa->descrizione = $descrizione;
        return $spesa;
    }
}
