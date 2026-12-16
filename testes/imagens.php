<?php

declare(strict_types=1);

use Cms\Banco;
use Cms\Config;
use Cms\Imagens;

const VERMELHO = 0xFF0000;
const AZUL = 0x0000FF;
const TRANSPARENTE = 127; // no GD, 0 é opaco e 127 é transparente

function testarImagens(string $site): void
{
    echo 'Imagens', PHP_EOL;
    testarFotoDeCelular($site);
    testarTransparencia($site);
    testarArquivosRuins($site);
}

function testarFotoDeCelular(string $site): void
{
    file_put_contents("$site/foto.jpg", fotoDeCelular());
    $imagem = guardarImagem("$site/foto.jpg", '../../foto da praia.jpg');
    $caminho = Config::raiz($imagem['caminho']);

    $aberta = imagecreatefromjpeg($caminho);
    confere('foto de celular fica em pé', [imagesx($aberta), imagesy($aberta)] === [1000, 2000]);
    $emCima = corDoPonto($aberta, 500, 100);
    $embaixo = corDoPonto($aberta, 500, 1900);
    confere('e girada para o lado certo', $emCima['red'] > 200 && $embaixo['blue'] > 200);
    confere('dados escondidos somem', !str_contains(file_get_contents($caminho), 'SEGREDO'));
    $aleatorio = '#^uploads/\d{4}/\d\d/[a-f0-9]{24}\.jpg$#';
    confere('o arquivo ganha um nome aleatório', (bool) preg_match($aleatorio, $imagem['caminho']));
    confere('e o nome enviado fica só no banco', $imagem['nome'] === 'foto da praia.jpg');

    $versoes = Imagens::versoes($imagem);
    confere('versões menores em WebP, sem ampliar', array_column($versoes, 'largura') === [480, 960]);
    confere('com a largura certa', getimagesize(Config::raiz($versoes[0]['caminho']))[0] === 480);

    $arquivos = [$imagem['caminho'], ...array_column($versoes, 'caminho')];
    Imagens::apagar((int) $imagem['id']);
    $sobraram = array_filter($arquivos, static fn (string $arquivo): bool => is_file(Config::raiz($arquivo)));
    confere('apagar leva as versões junto', $sobraram === []);
}

function testarTransparencia(string $site): void
{
    criarLogo("$site/logo.png");
    $logo = guardarImagem("$site/logo.png", 'logo.png');

    $aberta = imagecreatefrompng(Config::raiz($logo['caminho']));
    confere('PNG grande é reduzido', imagesx($aberta) === 2400);
    confere('e continua transparente', corDoPonto($aberta, 10, 10)['alpha'] === TRANSPARENTE);
    confere('só onde era', corDoPonto($aberta, 1200, 200)['alpha'] === 0);
    $menor = imagecreatefromwebp(Config::raiz(Imagens::versoes($logo)[0]['caminho']));
    confere('a versão WebP também', corDoPonto($menor, 5, 5)['alpha'] === TRANSPARENTE);
}

function testarArquivosRuins(string $site): void
{
    $cabecalhoGigante = "\x89PNG\r\n\x1a\n" . pack('N', 13) . 'IHDR' . pack('NN', 30000, 30000)
        . "\x08\x02\0\0\0" . pack('N', 0);
    $ruins = [
        'texto com nome de imagem' => ['falsa.jpg', 'Um texto comum, com nome de imagem.'],
        'imagem danificada' => ['cortada.png', substr(file_get_contents("$site/logo.png"), 0, 60)],
        'imagem com dimensões absurdas' => ['gigante.png', $cabecalhoGigante], // para esgotar a memória
    ];
    foreach ($ruins as $caso => [$nome, $conteudo]) {
        file_put_contents("$site/$nome", $conteudo);
        recusa($caso, static fn () => Imagens::guardar("$site/$nome", $nome));
    }
}

/** 2000 x 1000 no arquivo, metade esquerda vermelha e direita azul, anotada como "girar 90 graus". */
function fotoDeCelular(): string
{
    $foto = imagecreatetruecolor(2000, 1000);
    imagefilledrectangle($foto, 0, 0, 999, 999, VERMELHO);
    imagefilledrectangle($foto, 1000, 0, 1999, 999, AZUL);
    ob_start();
    imagejpeg($foto, null, 92);
    $jpg = ob_get_clean();

    $orientacao = pack('nnNnn', 0x0112, 3, 1, 6, 0);
    $tiff = "MM\0*" . pack('N', 8) . pack('n', 1) . $orientacao . pack('N', 0);
    $exif = "Exif\0\0" . $tiff . 'SEGREDO-GPS';
    $bloco = "\xFF\xE1" . pack('n', strlen($exif) + 2) . $exif;

    return substr($jpg, 0, 2) . $bloco . substr($jpg, 2); // o EXIF entra logo depois do começo do arquivo
}

/** 3000 x 600, transparente, com uma faixa verde no meio. */
function criarLogo(string $arquivo): void
{
    $logo = imagecreatetruecolor(3000, 600);
    imagealphablending($logo, false);
    imagefill($logo, 0, 0, imagecolorallocatealpha($logo, 0, 0, 0, TRANSPARENTE));
    imagefilledrectangle($logo, 1000, 0, 2000, 599, imagecolorallocatealpha($logo, 0, 160, 0, 0));
    imagesavealpha($logo, true);
    imagepng($logo, $arquivo);
}

/** @return array<string, mixed> a linha de cms_imagens */
function guardarImagem(string $arquivo, string $nome): array
{
    return Banco::um('cms_imagens', ['id' => Imagens::guardar($arquivo, $nome)]);
}

/** @return array{red: int, green: int, blue: int, alpha: int} */
function corDoPonto(GdImage $imagem, int $x, int $y): array
{
    return imagecolorsforindex($imagem, imagecolorat($imagem, $x, $y));
}
