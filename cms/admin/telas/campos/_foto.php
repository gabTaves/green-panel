<?php

/**
 * Uma foto do campo de várias fotos.
 *
 * @var string $nomeNoFormulario como f[fotos][0]
 * @var array<string, mixed> $foto id e legenda. Vazio no modelo para fotos novas
 * @var array<string, mixed>|null $imagem endereços da foto
 */

use Cms\Fotos;
use Cms\Formulario;
use Cms\Idiomas;

use function Cms\atributos;
use function Cms\e;
use function Cms\t;

$legendas = array_intersect_key(Idiomas::abrir($foto['legenda'] ?? ''), Idiomas::lista());
$srcset = $imagem['srcset'] ?? '';
?>
<li>
    <img <?= atributos([
        'src' => $imagem['src'] ?? null,
        'srcset' => $srcset ?: null,
        'sizes' => $srcset ? '180px' : null,
        'alt' => '',
        'loading' => 'lazy',
    ]) ?>>
    <input <?= atributos(['type' => 'hidden', 'name' => "{$nomeNoFormulario}[id]", 'value' => $foto['id'] ?? 0]) ?>>

<?php foreach ($legendas as $idioma => $legenda): ?>
    <input <?= atributos([
        'data-em' => $idioma,
        'lang' => $idioma,
        'name' => "{$nomeNoFormulario}[legenda][$idioma]",
        'value' => $legenda,
        'maxlength' => Fotos::LEGENDA_MAXIMA,
        'placeholder' => t('campo.legenda'),
        'aria-label' => implode(', ', array_filter([t('campo.legenda'), Formulario::nomeDoIdioma($idioma)])),
    ]) ?>>
<?php endforeach; ?>

    <noscript>
        <label>
            <input type="checkbox" name="<?= e($nomeNoFormulario) ?>[tirar]" value="1">
            <?= e(t('botao.tirar_foto')) ?>
        </label>
    </noscript>
    <span class="foto-acoes" hidden>
        <button type="button" class="simples" data-mover="-1" aria-label="<?= e(t('botao.foto_antes')) ?>">←</button>
        <button type="button" class="simples" data-mover="1" aria-label="<?= e(t('botao.foto_depois')) ?>">→</button>
        <button type="button" class="texto" data-fora aria-label="<?= e(t('botao.tirar_foto')) ?>">
            <?= e(t('botao.tirar')) ?>
        </button>
    </span>
</li>
