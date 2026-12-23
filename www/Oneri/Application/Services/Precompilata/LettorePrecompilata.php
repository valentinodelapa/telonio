<?php

namespace Oneri\Application\Services\Precompilata;

class LettorePrecompilata
{

    private const CAMPI_SEMPLICI = [
        'SpeseDetrazioni/SpeseDeterminatePatologie' => 'RP001001',
        'SpeseDetrazioni/SpeseSanitarie' => 'RP001002',
        'SpeseDetrazioni/SpeseFamNonACarico' => 'RP002001',
        'SpeseDetrazioni/SpeseSanitarieDisabili' => 'RP003001',
        'SpeseDetrazioni/VeicoliDisabili/Importo' => 'RP004002',
        'SpeseDetrazioni/AcquistoCaniGuida/Importo' => 'RP005002',
        'SpeseDeduzioni/ContributiPrevAss' => 'RP021001',
        'SpeseDeduzioni/ContributiColf' => 'RP023001',
        'SpeseDeduzioni/ErogazioniIstituzioniReligiose' => 'RP024001',
        'SpeseDeduzioni/SpesePortatoriHandicap' => 'RP025001',
        'SpeseDeduzioni/DeducibilitaOrdinaria/NonEsclusiDalSostituto' => 'RP027002',
        'SpeseDeduzioni/LavoratoriPrimaOccupazione/NonEsclusiDalSostituto' => 'RP028002',
        'SpeseDeduzioni/FondiInSquilibrioFinanziario/NonEsclusiDalSostituto' => 'RP029002',
        'SpeseDeduzioni/FamiliariACarico/NonEsclusiDalSostituto' => 'RP030002',
        'SpeseDeduzioni/ErogazioniOnlus/Importo' => 'RP036002',
    ];
    private const CAMPI_CON_CODICE = [
        'SpeseDetrazioni/MutuiAbPrincipale' => 'RP007002',
        'SpeseDetrazioni/AltreSpese' => 'RP008002',
        'SpeseDeduzioni/AltriOneri' => 'RP026002',
    ];
    private const CAMPO_ASSEGNO_CONIUGE = 'RP022002';
    private const PREFISSO_FORNITURA = '/^(P73|PPZ)(\d{2})$/';

    public function leggi(string $contenuto): array
    {
        $documenti = [];
        foreach ($this->estraiXml($contenuto) as $xml) {
            array_push($documenti, ...$this->leggiFornitura($xml));
        }
        return $documenti;
    }

    private function estraiXml(string $contenuto): array
    {
        if (str_starts_with($contenuto, "PK\x03\x04") === false) {
            return [$contenuto];
        }
        $file = tempnam(sys_get_temp_dir(), 'p73');
        file_put_contents($file, $contenuto);
        $archivio = new \ZipArchive();
        try {
            if ($archivio->open($file) !== true) {
                throw new \UnexpectedValueException('Archivio ZIP non leggibile.');
            }
            $documenti = [];
            for ($indice = 0; $indice < $archivio->numFiles; $indice++) {
                if (strtolower(pathinfo((string) $archivio->getNameIndex($indice), PATHINFO_EXTENSION)) === 'xml') {
                    $documenti[] = (string) $archivio->getFromIndex($indice);
                }
            }
            $archivio->close();
        } finally {
            unlink($file);
        }
        if (count($documenti) === 0) {
            throw new \UnexpectedValueException('L\'archivio ZIP non contiene file XML.');
        }
        return $documenti;
    }

    private function leggiFornitura(string $xml): array
    {
        $dom = new \DOMDocument();
        if (@$dom->loadXML($xml, LIBXML_NONET) === false) {
            throw new \UnexpectedValueException('Il file non è un XML valido.');
        }
        $xpath = new \DOMXPath($dom);
        $anno = $this->leggiAnno($xpath);
        $documenti = [];
        foreach ($xpath->query('//*[local-name()="EsitoRichiesta"]') as $esito) {
            $documenti[] = $this->leggiEsito($xpath, $esito, $anno);
        }
        if (count($documenti) === 0) {
            throw new \UnexpectedValueException('Il file non contiene dichiarazioni precompilate (elemento EsitoRichiesta).');
        }
        return $documenti;
    }

    private function leggiAnno(\DOMXPath $xpath): int
    {
        $codice = trim((string) $xpath->evaluate('string(//*[local-name()="Intestazione"]/*[local-name()="CodiceFornitura"])'));
        if (preg_match(self::PREFISSO_FORNITURA, $codice, $parti) !== 1) {
            throw new \UnexpectedValueException('Codice fornitura della precompilata non riconosciuto: ' . ($codice === '' ? 'assente' : $codice) . '.');
        }
        return 2000 + (int) $parti[2] - 1;
    }

    private function leggiEsito(\DOMXPath $xpath, \DOMElement $esito, int $anno): array
    {
        $codiceFiscale = trim((string) $xpath->evaluate('string(*[local-name()="AnagraficaContribuente"]/*[local-name()="CodiceFiscale"])', $esito))
                ?: trim((string) $xpath->evaluate('string(*[local-name()="CodiceFiscaleRichiesta"])', $esito));
        $quadro = $xpath->query('*[local-name()="DocumentoP73"]/*[local-name()="DatiContabili"]/*[local-name()="QuadroE"]', $esito)->item(0);
        return [
            'codiceFiscale' => strtoupper($codiceFiscale),
            'anno' => $anno,
            'stato' => trim((string) $xpath->evaluate('string(*[local-name()="Stato"])', $esito)),
            'documento' => $xpath->query('*[local-name()="DocumentoP73"]', $esito)->length > 0,
            'voci' => $quadro === null ? [] : $this->leggiQuadroE($xpath, $quadro),
        ];
    }

    private function leggiQuadroE(\DOMXPath $xpath, \DOMElement $quadro): array
    {
        $voci = [];
        foreach ($xpath->query('*[local-name()="PrimoModulo" or local-name()="Modulo"]', $quadro) as $modulo) {
            foreach (self::CAMPI_SEMPLICI as $percorso => $campo) {
                foreach ($this->nodi($xpath, $modulo, $percorso) as $nodo) {
                    $voci[] = ['campo' => $campo, 'codice' => null, 'importo' => (int) $nodo->textContent, 'codiceFiscale' => null];
                }
            }
            foreach (self::CAMPI_CON_CODICE as $percorso => $campo) {
                foreach ($this->nodi($xpath, $modulo, $percorso) as $nodo) {
                    $voci[] = ['campo' => $campo, 'codice' => (int) $this->figlio($xpath, $nodo, 'Codice'), 'importo' => (int) $this->figlio($xpath, $nodo, 'Importo'), 'codiceFiscale' => null];
                }
            }
            foreach ($this->nodi($xpath, $modulo, 'SpeseDeduzioni/AssegnoConiuge') as $nodo) {
                $voci[] = ['campo' => self::CAMPO_ASSEGNO_CONIUGE, 'codice' => null, 'importo' => (int) $this->figlio($xpath, $nodo, 'Importo'), 'codiceFiscale' => $this->figlio($xpath, $nodo, 'CodiceFiscale') ?: null];
            }
        }
        return array_values(array_filter($voci, fn(array $voce) => $voce['importo'] > 0));
    }

    private function nodi(\DOMXPath $xpath, \DOMElement $contesto, string $percorso): \DOMNodeList
    {
        $passi = array_map(fn(string $nome) => '*[local-name()="' . $nome . '"]', explode('/', $percorso));
        return $xpath->query(implode('/', $passi), $contesto);
    }

    private function figlio(\DOMXPath $xpath, \DOMNode $nodo, string $nome): string
    {
        return trim((string) $xpath->evaluate('string(*[local-name()="' . $nome . '"])', $nodo));
    }
}
