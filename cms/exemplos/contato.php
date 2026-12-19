<?php

/**
 * WhatsApp, telefones, e-mail, endereço, horário e redes sociais. O que estiver vazio não aparece.
 *
 * Exemplo, para um site sem o Alicerce: cms('contato') mostra este arquivo. Para mudar o HTML, copie para
 * inc/painel/blocos/contato.php, que vale no lugar dele e não é trocado nas atualizações.
 */

use function Cms\e;
use function Cms\linhas;
use function Cms\linkDeTelefone;
use function Cms\numeroCompleto;
use function Cms\textoDoSite;

/** @var list<array<string, mixed>> $itens */
$contato = $itens[0];

$telefones = array_filter([$contato['telefone'], $contato['telefone2']]);

$whatsapp = 'https://wa.me/' . numeroCompleto((string) $contato['whatsapp']);
if ($contato['mensagem'] !== '') {
    $whatsapp .= '?text=' . rawurlencode($contato['mensagem']);
}

$redes = array_filter([
    'Instagram' => $contato['instagram'],
    'Facebook' => $contato['facebook'],
    'YouTube' => $contato['youtube'],
    'TikTok' => $contato['tiktok'],
    'LinkedIn' => $contato['linkedin'],
]);
?>
<section class="cms-contato">
<?php if ($contato['whatsapp']): ?>
    <p class="cms-whatsapp"><a href="<?= e($whatsapp) ?>">WhatsApp: <?= e($contato['whatsapp']) ?></a></p>
<?php endif; ?>
<?php foreach ($telefones as $telefone): ?>
    <p><a href="<?= e(linkDeTelefone($telefone)) ?>"><?= e($telefone) ?></a></p>
<?php endforeach; ?>
<?php if ($contato['email']): ?>
    <p><a href="mailto:<?= e($contato['email']) ?>"><?= e($contato['email']) ?></a></p>
<?php endif; ?>
<?php if ($contato['endereco']): ?>
    <address><?= linhas($contato['endereco']) ?></address>
<?php endif; ?>
<?php if ($contato['horario'] !== ''): ?>
    <p><?= linhas($contato['horario']) ?></p>
<?php endif; ?>
<?php if ($redes): ?>
    <ul class="cms-redes" aria-label="<?= e(textoDoSite('redes_sociais')) ?>">
    <?php foreach ($redes as $nome => $link): ?>
        <li><a href="<?= e($link) ?>"><?= e($nome) ?></a></li>
    <?php endforeach; ?>
    </ul>
<?php endif; ?>
</section>
