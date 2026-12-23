<?php

namespace Oneri\Application\Entities;

use Anagrafica\Application\Entities\DocumentoIdentita;
use Anagrafica\Application\Entities\Soggetto;
use Oneri\Application\Enumerations\TipoFirmaDelega;
use SismaFramework\Orm\CustomTypes\SismaDate;
use SismaFramework\Orm\ExtendedClasses\ReferencedEntity;
use Telonio\Application\Entities\Studio;

class DelegaPrecompilata extends ReferencedEntity
{

    protected int $id;
    protected Studio $studio;
    protected Soggetto $soggetto;
    protected string $numero;
    protected SismaDate $dataConferimento;
    protected TipoFirmaDelega $tipoFirma;
    protected ?DocumentoIdentita $documentoIdentita = null;
    protected ?string $nomeFile = null;
    protected ?FileAllegato $fileAllegato = null;
    protected ?string $impronta = null;
    protected ?string $note = null;

    #[\Override]
    protected function setEncryptedProperties(): void
    {

    }

    #[\Override]
    protected function setPropertyDefaultValue(): void
    {
        $this->dataConferimento = new SismaDate();
        $this->tipoFirma = TipoFirmaDelega::autografa;
    }

    public function getEtichetta(): string
    {
        return 'Delega n. ' . $this->numero . ' del ' . $this->dataConferimento->format('d/m/Y') . ' (' . $this->tipoFirma->getLabel() . ')';
    }
}
