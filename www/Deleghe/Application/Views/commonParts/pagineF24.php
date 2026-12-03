<?php

use Telonio\Application\HelperClasses\Html;
use Deleghe\Application\Services\Stampa\PdfF24;

/**
 * Pagine dei modelli F24 ufficiali compilati ($pagine di
 * ModuloUfficialeF24): sfondo SVG del modello dell'Agenzia e campi
 * posizionati in punti sulle caselle, una pagina A4 per copia. Con
 * $filigrana (delega in bozza) ogni pagina ha PdfF24::FILIGRANA_BOZZA lungo
 * la diagonale, come nel PDF.
 *
 * Nei campi a caselle il carattere monospazio (avanzamento 0,6 em) è
 * spaziato fino alla larghezza della cella e centrato.
 */
$stileCampo = function (array $campo): string {
    $regole = sprintf('left:%.2fpt;top:%.2fpt;width:%.2fpt;height:%.2fpt;line-height:%.2fpt;font-size:%.1fpt;', $campo['x'], $campo['y'], $campo['larghezza'], $campo['altezza'], $campo['altezza'], $campo['dimensione']);
    if ($campo['cella'] !== null) {
        $spazio = $campo['cella'] - (0.6 * $campo['dimensione']);
        $regole .= sprintf('letter-spacing:%.2fpt;padding-left:%.2fpt;', $spazio, $spazio / 2);
    }
    return $regole;
};
$classeCampo = fn(array $campo): string => $campo['cella'] !== null ? 'celle' : (($campo['destra'] ?? false) ? 'importo' : 'testo');
?>
<?php foreach ($pagine as $pagina): ?>
    <div class="pagina">
        <img src="<?= Html::e($pagina['sfondo']) ?>" alt="">
        <?php foreach ($pagina['campi'] as $campo): ?>
            <div class="<?= $classeCampo($campo) ?>" style="<?= $stileCampo($campo) ?>"><?= Html::e($campo['testo']) ?></div>
        <?php endforeach; ?>
        <?php if ($filigrana): ?><div class="filigrana"><?= Html::e(PdfF24::FILIGRANA_BOZZA) ?></div><?php endif; ?>
    </div>
<?php endforeach; ?>
