<?php

namespace Oneri\Application\Entities;

use Anagrafica\Application\Entities\Soggetto;
use Oneri\Application\Enumerations\StatoDocumento;
use SismaFramework\Orm\BaseClasses\BaseEntity;
use SismaFramework\Orm\CustomTypes\SismaDate;

class DocumentoRichiesto extends BaseEntity
{

    protected int $id;
    protected RaccoltaDocumenti $raccoltaDocumenti;
    protected string $descrizione;
    protected ?TipoSpesa $tipoSpesa = null;
    protected ?Soggetto $familiare = null;
    protected StatoDocumento $stato;
    protected ?SismaDate $dataConsegna = null;

    #[\Override]
    protected function setEncryptedProperties(): void
    {

    }

    #[\Override]
    protected function setPropertyDefaultValue(): void
    {
        $this->stato = StatoDocumento::daRichiedere;
    }
}
