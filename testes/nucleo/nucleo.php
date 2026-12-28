<?php

declare(strict_types=1);

use Cms\Banco;
use Cms\Config;
use Cms\Datas;
use Cms\Mapa;

/** O núcleo sem navegador: datas, telefones e mapas. Cada área fica num arquivo desta pasta. */

function testarNucleo(string $site): void
{
    Config::iniciar($site, [], ['idiomas' => ['pt-br' => 'Português', 'en' => 'English', 'es' => 'Español']]);
    Banco::conectar();

    testarDatas();
    testarTelefones();
    testarMapas($site);
    testarBanco($site);
    $item = testarIdiomas();
    testarRascunho($item);
    testarMarcas();
    $senha = testarUsuarios();
    testarRecuperacao($site, $senha);
    testarModulosEPaginas($site);
    testarIdentidade($site);
    testarLugares($site);
    testarAtualizacaoRemota($site);
}

function testarDatas(): void
{
    echo 'Datas', PHP_EOL;
    $casos = [
        '1º de março de 2027' => ['2027-03-01'],
        '12 a 15 de março de 2027' => ['2027-03-12', '2027-03-15'],
        '30 de março a 2 de abril de 2027' => ['2027-03-30', '2027-04-02'],
        '30 de diciembre de 2027 al 2 de enero de 2028' => ['2027-12-30', '2028-01-02', 'es'],
        'March 12–15, 2027' => ['2027-03-12', '2027-03-15', 'en'],
        '12/03/2027' => ['2027-03-12', '', 'fr'],
    ];
    foreach ($casos as $esperado => $periodo) {
        confere($esperado, Datas::periodo(...$periodo) === $esperado);
    }
    confere('hora cheia', Datas::hora('20:00') === '20h');
    confere('hora com minutos', Datas::hora('09:30') === '9h30');
    confere('hora em inglês', Datas::hora('20:30', 'en') === '20:30');
    confere('sem hora', Datas::hora(null) === '');
}

function testarTelefones(): void
{
    echo 'Telefones', PHP_EOL;
    $casos = [
        '(24) 99999-0000' => '5524999990000',
        '024 3333-0000' => '552433330000',
        '5524999990000' => '5524999990000',
        '+351 21 123 4567' => '351211234567',
        '' => '',
    ];
    foreach ($casos as $digitado => $esperado) {
        confere("\"$digitado\" vira \"$esperado\"", Cms\numeroCompleto((string) $digitado) === $esperado);
    }
    $links = [
        '(24) 3333-0000' => 'tel:+552433330000',
        '+351 21 123 4567' => 'tel:+351211234567',
        '0800 123 4567' => 'tel:08001234567',
        '4004-1234' => 'tel:40041234',
        '3333-0000' => 'tel:33330000',
    ];
    foreach ($links as $digitado => $esperado) {
        confere("ligar para \"$digitado\" usa \"$esperado\"", Cms\linkDeTelefone($digitado) === $esperado);
    }
}

/** Sem internet: o destino do link curto já está guardado, como se tivesse sido aberto antes. */
function testarMapas(string $site): void
{
    echo 'Mapas', PHP_EOL;
    $incorporar = static fn (string $texto): string => Mapa::ler(Mapa::guardar($texto))['incorporar'] ?? '';
    $peloNumero = static fn (string $numero): string => "https://www.google.com/maps?cid=$numero&output=embed";

    $longo = 'https://www.google.com/maps/place/Museu+da+Pra%C3%A7a/@-22.50,-43.17,17z/'
        . 'data=!3m1!4b1!4m6!3m5!1s0x9908004e1d5b27:0xa6a68b319c6dc6b0!8m2!3d-22.5081723!4d-43.1752245?entry=ttu';
    confere('link longo: usa o número do lugar', $incorporar($longo) === $peloNumero('12008438501624104624'));
    confere('e guarda o nome', Mapa::ler(Mapa::guardar($longo))['nome'] === 'Museu da Praça');
    confere('guardar de novo não muda nada', Mapa::guardar(Mapa::guardar($longo)) === Mapa::guardar($longo));

    $codigo = '<iframe src="https://www.google.com/maps/embed?pb=!1m18!1m12!1m3!1d3685.8!2d-43.17!3d-22.50!2m3!1f0'
        . '!3m3!1m2!1s0x9908004e1d5b27%3A0x3276bb74b7c165c9!2sMuseu%20Central!5e0" width="600"></iframe>';
    confere('código de incorporar', $incorporar($codigo) === $peloNumero('3636299859121759689'));
    confere('com o nome', Mapa::ler(Mapa::guardar($codigo))['nome'] === 'Museu Central');

    $curto = 'https://maps.app.goo.gl/Exemplo123';
    mkdir("$site/dados/mapas");
    file_put_contents("$site/dados/mapas/" . hash('sha256', $curto) . '.txt', $longo);
    confere('link curto, colado com outro texto', $incorporar("Museu\n$curto") === $incorporar($longo));

    $ponto = 'https://www.google.com.br/maps/@-22.5085397,-43.1733177,17z';
    $noPonto = 'https://www.google.com/maps?q=-22.5085397%2C-43.1733177&z=17&output=embed';
    confere('link sem lugar usa o ponto', $incorporar($ponto) === $noPonto);
    confere('coordenadas na busca', $incorporar('https://maps.google.com/?q=-22.5085397,-43.1733177') === $noPonto);
    $endereco = $incorporar('Rua das Flores, 100 - Centro');
    $peloEndereco = 'https://www.google.com/maps?q=Rua+das+Flores%2C+100+-+Centro&output=embed';
    confere('endereço escrito', $endereco === $peloEndereco);

    $nomeLongo = 'https://www.google.com/maps/place/' . str_repeat('Praça+', 60) . '/data=!3d-22.5!4d-43.1';
    confere('nome longo demais cabe no banco', strlen(Mapa::guardar($nomeLongo)) <= 190);
    foreach (['https://exemplo.com/maps/place/X/@1.5,2.5', 'https://google.com.exemplo.com/maps?q=X'] as $outroSite) {
        recusa("recusa $outroSite", static fn () => Mapa::guardar($outroSite));
    }
    recusa('link do Google sem lugar', static fn () => Mapa::guardar('https://www.google.com/maps'));
    recusa('link com o nome em branco', static fn () => Mapa::guardar('https://www.google.com/maps/place/+/'));
}
