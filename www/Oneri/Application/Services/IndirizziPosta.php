<?php

namespace Oneri\Application\Services;

use Anagrafica\Application\Entities\Soggetto;
use Anagrafica\Application\Enumerations\TipoRecapito;
use Anagrafica\Application\Models\RecapitoModel;
use SismaFramework\Orm\HelperClasses\DataMapper;
use Telonio\Application\Enumerations\TipoCasellaPosta;

class IndirizziPosta
{

    public function __construct(private DataMapper $dataMapper = new DataMapper())
    {

    }

    public function getIndirizzi(Soggetto $soggetto): array
    {
        $indirizzi = [TipoCasellaPosta::email->value => [], TipoCasellaPosta::pec->value => []];
        foreach ((new RecapitoModel($this->dataMapper))->getElenco($soggetto) as $recapito) {
            $chiave = self::casellaDelRecapito($recapito->tipoRecapito);
            if (($chiave === null) || in_array($recapito->valore, $indirizzi[$chiave], true)) {
                continue;
            }
            if ($recapito->principale) {
                array_unshift($indirizzi[$chiave], $recapito->valore);
            } else {
                $indirizzi[$chiave][] = $recapito->valore;
            }
        }
        return $indirizzi;
    }

    public static function getCasellaProposta(array $caselle, array $indirizzi): ?TipoCasellaPosta
    {
        foreach ($caselle as $tipo) {
            if (count($indirizzi[$tipo->value]) > 0) {
                return $tipo;
            }
        }
        return $caselle[0] ?? null;
    }

    private static function casellaDelRecapito(TipoRecapito $tipo): ?string
    {
        return match ($tipo) {
            TipoRecapito::email => TipoCasellaPosta::email->value,
            TipoRecapito::pec => TipoCasellaPosta::pec->value,
            default => null,
        };
    }
}
