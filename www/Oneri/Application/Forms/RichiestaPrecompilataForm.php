<?php

namespace Oneri\Application\Forms;

use Deleghe\Application\Entities\Intermediario;
use Oneri\Application\Entities\RichiestaPrecompilata;
use Oneri\Application\Enumerations\ModelloPrecompilata;
use Oneri\Application\Enumerations\TipoRichiedente;
use SismaFramework\Core\BaseClasses\BaseForm;
use SismaFramework\Core\Enumerations\FilterType;

class RichiestaPrecompilataForm extends BaseForm
{

    #[\Override]
    protected static function getEntityName(): string
    {
        return RichiestaPrecompilata::class;
    }

    #[\Override]
    protected function injectRequest(): void
    {
        if (isset($this->request->input['cellulare']) && is_string($this->request->input['cellulare'])) {
            $this->addRequest('cellulare', preg_replace('/\D/', '', $this->request->input['cellulare']));
        }
    }

    #[\Override]
    protected function setFilterFieldsMode(): void
    {
        $this->addFilterFieldMode('anno', FilterType::isNumeric)
                ->addFilterFieldMode('modello', FilterType::isEnumeration)
                ->addFilterFieldMode('tipoRichiedente', FilterType::isEnumeration)
                ->addFilterFieldMode('richiedente', FilterType::isEntity)
                ->addFilterFieldMode('fornitore', FilterType::isEntity, [], true)
                ->addFilterFieldMode('cellulare', FilterType::isMaxLimitString, [12], true)
                ->addFilterFieldMode('email', FilterType::isEmail, [], true);
    }

    #[\Override]
    protected function setEntityFromForm(): void
    {

    }

    #[\Override]
    protected function customFilter(): bool
    {
        $valido = true;
        foreach (['richiedente', 'fornitore'] as $campo) {
            $intermediario = $this->entityData->$campo;
            if (($intermediario instanceof Intermediario) && ($intermediario->studio->id !== $this->entity->studio->id)) {
                $this->formFilterError->{$campo . 'CustomMessage'} = 'Intermediario non trovato.';
                $valido = false;
            }
        }
        if (($this->entityData->tipoRichiedente === TipoRichiedente::caf) && ($this->entityData->modello === ModelloPrecompilata::redditiPf)) {
            $this->formFilterError->tipoRichiedenteCustomMessage = 'Il Redditi PF precompilato lo richiedono gli intermediari.';
            $valido = false;
        }
        $anno = (int) $this->entityData->anno;
        if (($anno < 2025) || ($anno > (int) date('Y'))) {
            $this->formFilterError->annoCustomMessage = 'Anno d\'imposta non gestito.';
            $valido = false;
        }
        return $valido;
    }
}
