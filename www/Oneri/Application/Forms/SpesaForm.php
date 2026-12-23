<?php

namespace Oneri\Application\Forms;

use Anagrafica\Application\Entities\Soggetto;
use Deleghe\Application\HelperClasses\Importo;
use Oneri\Application\Entities\Spesa;
use Oneri\Application\Services\RiepilogoOneri;
use SismaFramework\Core\BaseClasses\BaseForm;
use SismaFramework\Core\Enumerations\FilterType;
use Telonio\Application\HelperClasses\CodiceFiscale;

class SpesaForm extends BaseForm
{

    private const SPUNTE = ['esenteTracciabilita', 'riepilogativa'];

    private array $familiari = [];

    public function impostaFamiliari(array $familiari): self
    {
        $this->familiari = $familiari;
        return $this;
    }

    #[\Override]
    protected static function getEntityName(): string
    {
        return Spesa::class;
    }

    #[\Override]
    protected function injectRequest(): void
    {
        foreach (['importo', 'percentuale'] as $campo) {
            if (isset($this->request->input[$campo]) && is_string($this->request->input[$campo])) {
                $this->addRequest($campo, Importo::normalizza($this->request->input[$campo]));
            }
        }
        if (isset($this->request->input['codiceFiscaleFornitore']) && is_string($this->request->input['codiceFiscaleFornitore'])) {
            $this->addRequest('codiceFiscaleFornitore', strtoupper(trim($this->request->input['codiceFiscaleFornitore'])));
        }
        foreach (self::SPUNTE as $campo) {
            $this->addRequest($campo, ($this->request->input[$campo] ?? '') === '1' ? '1' : '0');
        }
    }

    #[\Override]
    protected function setFilterFieldsMode(): void
    {
        $this->addFilterFieldMode('tipoSpesa', FilterType::isEntity)
                ->addFilterFieldMode('familiare', FilterType::isEntity, [], true)
                ->addFilterFieldMode('dataPagamento', FilterType::isDate, [], true)
                ->addFilterFieldMode('descrizione', FilterType::isMaxLimitString, [150], true)
                ->addFilterFieldMode('codiceFiscaleFornitore', FilterType::isMaxLimitString, [16], true)
                ->addFilterFieldMode('numeroDocumento', FilterType::isMaxLimitString, [30], true)
                ->addFilterFieldMode('importo', FilterType::isNumeric)
                ->addFilterFieldMode('percentuale', FilterType::isNumeric)
                ->addFilterFieldMode('metodoPagamento', FilterType::isEnumeration)
                ->addFilterFieldMode('esenteTracciabilita', FilterType::isBoolean)
                ->addFilterFieldMode('riepilogativa', FilterType::isBoolean)
                ->addFilterFieldMode('note', FilterType::isMaxLimitString, [255], true);
    }

    #[\Override]
    protected function setEntityFromForm(): void
    {

    }

    #[\Override]
    protected function customFilter(): bool
    {
        $dati = $this->entityData;
        $errori = array_filter([
            'tipoSpesa' => $this->erroreTipo(),
            'familiare' => $this->erroreFamiliare(),
            'importo' => $dati->importo <= 0 ? 'L\'importo deve essere maggiore di zero.' : null,
            'percentuale' => ($dati->percentuale <= 0) || ($dati->percentuale > 100) ? 'La quota deve essere maggiore di 0 e fino a 100.' : null,
            'dataPagamento' => $this->erroreData(),
            'codiceFiscaleFornitore' => $this->erroreCodiceFiscale(),
        ]);
        foreach ($errori as $campo => $messaggio) {
            $this->formFilterError->{$campo . 'CustomMessage'} = $messaggio;
        }
        return count($errori) === 0;
    }

    private function erroreTipo(): ?string
    {
        $tipo = $this->entityData->tipoSpesa;
        return ($tipo !== null) && ($tipo->isValidoNellAnno($this->entity->anno) === false) ? 'Tipo di spesa non previsto per l\'anno ' . $this->entity->anno . '.' : null;
    }

    private function erroreFamiliare(): ?string
    {
        $familiare = $this->entityData->familiare;
        return ($familiare instanceof Soggetto) && (isset($this->familiari[$familiare->id]) === false) ? 'Scegli un familiare collegato al contribuente in Anagrafica.' : null;
    }

    private function erroreData(): ?string
    {
        $data = $this->entityData->dataPagamento;
        if ($data === null) {
            return $this->entityData->riepilogativa ? null : 'Indica la data del pagamento (o segna la spesa come totale riepilogativo).';
        }
        return (int) $data->format('Y') !== $this->entity->anno ? 'Il pagamento deve essere avvenuto nel ' . $this->entity->anno . ' (criterio di cassa).' : null;
    }

    private function erroreCodiceFiscale(): ?string
    {
        $codiceFiscale = $this->entityData->codiceFiscaleFornitore;
        $assegno = ($this->entityData->tipoSpesa !== null) && ($this->entityData->tipoSpesa->campo === RiepilogoOneri::CAMPO_ASSEGNO_CONIUGE);
        if (($codiceFiscale === null) || ($codiceFiscale === '')) {
            return $assegno ? 'Per l\'assegno al coniuge indica il codice fiscale del coniuge.' : null;
        }
        return $assegno && (CodiceFiscale::isValidoPersonaFisica($codiceFiscale) === false) ? 'Codice fiscale del coniuge non valido.' : null;
    }
}
