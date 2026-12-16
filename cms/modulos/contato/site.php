<?php

use Cms\Idiomas;

use function Cms\e;
use function Cms\telefone;

/** @var list<array<string, mixed>> $itens */
$c = $itens[0];
$redes = array_filter(['Instagram' => $c['instagram'], 'Facebook' => $c['facebook'], 'YouTube' => $c['youtube'], 'TikTok' => $c['tiktok'], 'LinkedIn' => $c['linkedin']]);
$mensagem = $c['mensagem'] !== '' ? '?text=' . rawurlencode($c['mensagem']) : '';
?>
<section class="cms-contato">
<?php if ($c['whatsapp']) { ?>
    <p class="cms-whatsapp"><a href="https://wa.me/<?= e(telefone($c['whatsapp']) . $mensagem) ?>">WhatsApp: <?= e($c['whatsapp']) ?></a></p>
<?php } ?>
<?php foreach (array_filter([$c['telefone'], $c['telefone2']]) as $telefone) { ?>
    <p><a href="tel:+<?= e(telefone($telefone)) ?>"><?= e($telefone) ?></a></p>
<?php } ?>
<?php if ($c['email']) { ?>
    <p><a href="mailto:<?= e($c['email']) ?>"><?= e($c['email']) ?></a></p>
<?php } ?>
<?php if ($c['endereco']) { ?>
    <address><?= nl2br(e($c['endereco'])) ?></address>
<?php } ?>
<?php if ($c['horario'] !== '') { ?>
    <p><?= nl2br(e($c['horario'])) ?></p>
<?php } ?>
<?php if ($redes) { ?>
    <ul class="cms-redes" aria-label="<?= e(Idiomas::escolher(['pt-br' => 'Redes sociais', 'en' => 'Social media', 'es' => 'Redes sociales'])) ?>">
    <?php foreach ($redes as $nome => $link) { ?>
        <li><a href="<?= e($link) ?>"><?= e($nome) ?></a></li>
    <?php } ?>
    </ul>
<?php } ?>
</section>
