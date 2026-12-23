<?php

namespace Oneri\Application\Forms;

use Oneri\Application\Entities\ContribuenteRichiesta;
use Oneri\Application\Entities\DelegaPrecompilata;
use SismaFramework\Core\BaseClasses\BaseForm;
use SismaFramework\Core\Enumerations\FilterType;

class ContribuenteRichiestaForm extends BaseForm
{

    #[\Override]
    protected static function getEntityName(): string
    {
        return ContribuenteRichiesta::class;
    }

    #[\Override]
    protected function injectRequest(): void
    {
        foreach (['redditoComplessivo', 'rigoDifferenza'] as $campo) {
            if (isset($this->request->input[$campo]) && is_string($this->request->input[$campo])) {
                $this->addRequest($campo, preg_replace('/[^\d-]/', '', $this->request->input[$campo]));
            }
        }
        $this->addRequest('assenzaDichiarazione', ($this->request->input['assenzaDichiarazione'] ?? '') === '1' ? '1' : '0');
    }

    #[\Override]
    protected function setFilterFieldsMode(): void
    {
        $this->addFilterFieldMode('delegaPrecompilata', FilterType::isEntity)
                ->addFilterFieldMode('redditoComplessivo', FilterType::isInteger, [], true)
                ->addFilterFieldMode('rigoDifferenza', FilterType::isInteger, [], true)
                ->addFilterFieldMode('assenzaDichiarazione', FilterType::isBoolean);
    }

    #[\Override]
    protected function setEntityFromForm(): void
    {

    }

    #[\Override]
    protected function customFilter(): bool
    {
        $delega = $this->entityData->delegaPrecompilata;
        if (($delega instanceof DelegaPrecompilata) && ($delega->soggetto->id !== $this->entity->soggetto->id)) {
            $this->formFilterError->delegaPrecompilataCustomMessage = 'Scegli una delega del contribuente.';
            return false;
        }
        if ($this->entityData->assenzaDichiarazione && (($this->entityData->redditoComplessivo !== null) || ($this->entityData->rigoDifferenza !== null))) {
            $this->formFilterError->assenzaDichiarazioneCustomMessage = 'Con l\'assenza della dichiarazione non si indicano reddito complessivo e rigo differenza.';
            return false;
        }
        return true;
    }
}
