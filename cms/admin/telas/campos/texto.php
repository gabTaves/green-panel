<?php

/**
 * Campo de uma linha: texto, url, email, telefone, rede, mapa, data e hora.
 *
 * @var string $nome
 * @var array<string, mixed> $campo
 * @var string|int|null $valor
 * @var string $idioma vazio quando o campo não tem tradução
 */

use Cms\Formulario;

use function Cms\atributos;
use function Cms\e;
use function Cms\parte;

$ehEndereco = in_array($campo['tipo'], ['url', 'rede', 'mapa'], true);
?>
<?= parte('campos/_rotulo', ['nome' => $nome, 'campo' => $campo, 'idioma' => $idioma]) ?>
<input <?= atributos(Formulario::atributos($nome, $campo, $idioma) + [
    'type' => Formulario::tipoDoInput($campo['tipo']),
    'value' => (string) $valor,
    // Sem maiúscula automática nem corretor, que estragam endereços no celular
    'autocapitalize' => $ehEndereco ? 'none' : null,
    'spellcheck' => $ehEndereco ? 'false' : null,
]) ?>>
