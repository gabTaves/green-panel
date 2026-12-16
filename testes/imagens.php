<?php

declare(strict_types=1);

use Cms\Banco;
use Cms\Config;
use Cms\Imagens;

function testarImagens(string $site): void
{
    echo 'Imagens', PHP_EOL;
    $abrir = static fn (array $imagem): GdImage => imagecreatefromstring(file_get_contents(Config::raiz($imagem['caminho'])));
    $cor = static fn (GdImage $g, int $x, int $y): array => array_values(imagecolorsforindex($g, imagecolorat($g, $x, $y)));

    // Foto de celular: 2000x1000 no arquivo, metade esquerda vermelha e direita azul, anotada como "girar 90 graus"
    $g = imagecreatetruecolor(2000, 1000);
    imagefilledrectangle($g, 0, 0, 999, 999, 0xFF0000);
    imagefilledrectangle($g, 1000, 0, 1999, 999, 0x0000FF);
    ob_start();
    imagejpeg($g, null, 92);
    $jpg = ob_get_clean();
    $tiff = "MM\0*" . pack('N', 8) . pack('n', 1) . pack('nnNnn', 0x0112, 3, 1, 6, 0) . pack('N', 0);
    $exif = "Exif\0\0" . $tiff . 'SEGREDO-GPS';
    file_put_contents("$site/foto.jpg", substr($jpg, 0, 2) . "\xFF\xE1" . pack('n', strlen($exif) + 2) . $exif . substr($jpg, 2));
    $imagem = Banco::um('cms_imagens', ['id' => Imagens::guardar("$site/foto.jpg", '../../foto da praia.jpg')]);
    $g = $abrir($imagem);
    confere('foto de celular fica em pé', [imagesx($g), imagesy($g)] === [1000, 2000]);
    confere('e girada para o lado certo', $cor($g, 500, 100)[0] > 200 && $cor($g, 500, 1900)[2] > 200);
    confere('dados escondidos somem', !str_contains(file_get_contents(Config::raiz($imagem['caminho'])), 'SEGREDO'));
    confere('nome aleatório, sem o nome enviado', (bool) preg_match('#^uploads/\d{4}/\d\d/[a-f0-9]{24}\.jpg$#', $imagem['caminho']) && $imagem['nome'] === 'foto da praia.jpg');
    $versoes = Imagens::versoes($imagem);
    confere('versões menores em WebP, sem ampliar', array_column($versoes, 'largura') === [480, 960]);
    confere('com a largura certa', getimagesize(Config::raiz($versoes[0]['caminho']))[0] === 480);

    $g = imagecreatetruecolor(3000, 600);
    imagealphablending($g, false);
    imagefill($g, 0, 0, imagecolorallocatealpha($g, 0, 0, 0, 127));
    imagefilledrectangle($g, 1000, 0, 2000, 599, imagecolorallocatealpha($g, 0, 160, 0, 0));
    imagesavealpha($g, true);
    imagepng($g, "$site/logo.png");
    $logo = Banco::um('cms_imagens', ['id' => Imagens::guardar("$site/logo.png", 'logo.png')]);
    $g = $abrir($logo);
    confere('PNG grande é reduzido e continua transparente', imagesx($g) === 2400 && $cor($g, 10, 10)[3] === 127 && $cor($g, 1200, 200)[3] === 0);
    $g = imagecreatefromwebp(Config::raiz(Imagens::versoes($logo)[0]['caminho']));
    confere('a versão WebP também', $cor($g, 5, 5)[3] === 127);

    file_put_contents("$site/falsa.jpg", 'Um texto comum, com nome de imagem.');
    recusa('texto com nome de imagem', static fn () => Imagens::guardar("$site/falsa.jpg", 'falsa.jpg'));
    file_put_contents("$site/cortada.png", substr(file_get_contents("$site/logo.png"), 0, 60));
    recusa('imagem danificada', static fn () => Imagens::guardar("$site/cortada.png", 'cortada.png'));
    // Cabeçalho de PNG dizendo 30000x30000, para esgotar a memória
    file_put_contents("$site/bomba.png", "\x89PNG\r\n\x1a\n" . pack('N', 13) . 'IHDR' . pack('NN', 30000, 30000) . "\x08\x02\0\0\0" . pack('N', 0));
    recusa('imagem com dimensões absurdas', static fn () => Imagens::guardar("$site/bomba.png", 'bomba.png'));

    $arquivos = [$imagem['caminho'], ...array_column($versoes, 'caminho')];
    Imagens::apagar((int) $imagem['id']);
    confere('apagar leva as versões junto', !array_filter($arquivos, static fn (string $a): bool => is_file(Config::raiz($a))));
}
