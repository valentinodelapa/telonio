<?php

namespace Oneri\Application\BaseClasses;

use Anagrafica\Application\Entities\Soggetto;
use Anagrafica\Application\Permissions\SoggettoPermission;
use SismaFramework\Core\BaseClasses\BaseForm;
use SismaFramework\Core\Exceptions\AccessDeniedException;
use SismaFramework\Core\HttpClasses\Request;
use SismaFramework\Core\HttpClasses\Response;
use SismaFramework\Orm\BaseClasses\BaseEntity;
use SismaFramework\Security\Enumerations\AccessControlEntry;
use Telonio\Application\BaseClasses\SuiteController;
use Telonio\Application\Entities\Studio;
use Telonio\Application\Enumerations\ModuloSuite;

abstract class OneriController extends SuiteController
{

    public const PRIMO_ANNO = 2025;
    public const DIMENSIONE_MASSIMA_ALLEGATO = 5242880;
    public const TIPI_ALLEGATO = ['application/pdf', 'image/jpeg', 'image/png'];

    #[\Override]
    protected function getModulo(): ?ModuloSuite
    {
        return ModuloSuite::oneri;
    }

    protected function autorizzaSoggetto(Soggetto $soggetto): void
    {
        SoggettoPermission::isAllowed($soggetto, AccessControlEntry::allow, $this->utente);
    }

    protected function autorizzaStudio(Studio $studio): void
    {
        if ($studio->id !== $this->studio->id) {
            throw new AccessDeniedException('Dato di un altro studio');
        }
    }

    protected function vaiAlContribuente(Soggetto $soggetto, int $anno): Response
    {
        return $this->router->redirect('contribuente-oneri/show/soggetto/' . $soggetto->id . '/anno/' . $anno);
    }

    protected function impostaBricioleContribuente(Soggetto $soggetto, int $anno, ?string $pagina = null): void
    {
        $this->vars['briciole'] = ['Oneri' => '/contribuente-oneri/index/anno/' . $anno, $soggetto->nominativo . ' ' . $anno => $pagina === null ? null : '/contribuente-oneri/show/soggetto/' . $soggetto->id . '/anno/' . $anno]
                + ($pagina === null ? [] : [$pagina => null]);
    }

    protected function impostaVariabiliForm(BaseForm $form, BaseEntity $entita): void
    {
        $this->vars['formEntity'] = $form->isSubmitted() ? $form->getEntityDataToStandardEntity() : $entita;
        $this->vars['errors'] = $form->getFilterErrors();
    }

    protected static function normalizzaAnno(int $anno): int
    {
        $corrente = (int) date('Y');
        return $anno < self::PRIMO_ANNO ? max(self::PRIMO_ANNO, $corrente - 1) : min($anno, $corrente);
    }

    protected static function getAnni(): array
    {
        return range((int) date('Y'), self::PRIMO_ANNO);
    }

    protected function leggiAllegato(Request $request, string $campo, array $tipiAmmessi = self::TIPI_ALLEGATO): ?array
    {
        $file = $request->files[$campo] ?? null;
        if ((is_array($file) === false) || (($file['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE)) {
            return null;
        }
        if (($file['error'] !== UPLOAD_ERR_OK) || (is_uploaded_file($file['tmp_name']) === false) || ($file['size'] > self::DIMENSIONE_MASSIMA_ALLEGATO)) {
            throw new \UnexpectedValueException('File non caricato (massimo 5 MB).');
        }
        $contenuto = (string) file_get_contents($file['tmp_name']);
        $tipoMime = (new \finfo(FILEINFO_MIME_TYPE))->buffer($contenuto) ?: '';
        if (in_array($tipoMime, $tipiAmmessi, true) === false) {
            throw new \UnexpectedValueException('Formato del file non ammesso (' . implode(', ', $tipiAmmessi) . ').');
        }
        return ['contenuto' => $contenuto, 'nomeFile' => mb_substr(basename((string) $file['name']), 0, 100), 'tipoMime' => $tipoMime];
    }
}
