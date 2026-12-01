<?php
// faz upload e redimensiona a imagem usando gd
function salvar_imagem($arquivo, $prefixo)
{
    if (!isset($arquivo) || $arquivo['error'] === UPLOAD_ERR_NO_FILE) {
        return ['caminho' => null, 'erro' => null];
    }

    if ($arquivo['error'] !== UPLOAD_ERR_OK) {
        return ['caminho' => null, 'erro' => 'Erro ao enviar a imagem.'];
    }

    if ($arquivo['size'] > 5 * 1024 * 1024) {
        return ['caminho' => null, 'erro' => 'A imagem deve ter no máximo 5 MB.'];
    }

    $extensao = strtolower(pathinfo($arquivo['name'], PATHINFO_EXTENSION));
    if (!in_array($extensao, ['jpg', 'jpeg', 'png'])) {
        return ['caminho' => null, 'erro' => 'Formato inválido. Use apenas JPG ou PNG.'];
    }

    $info = getimagesize($arquivo['tmp_name']);
    if ($info === false) {
        return ['caminho' => null, 'erro' => 'O arquivo enviado não é uma imagem válida.'];
    }

    $largura_orig = $info[0];
    $altura_orig  = $info[1];
    $tipo         = $info[2];

    if ($tipo === IMAGETYPE_JPEG) {
        $origem = imagecreatefromjpeg($arquivo['tmp_name']);
        $ext_final = 'jpg';
    } elseif ($tipo === IMAGETYPE_PNG) {
        $origem = imagecreatefrompng($arquivo['tmp_name']);
        $ext_final = 'png';
    } else {
        return ['caminho' => null, 'erro' => 'Formato inválido. Use apenas JPG ou PNG.'];
    }

    // calcula novas dimensoes mantendo a proporcao
    $max_tamanho = 600;
    if ($largura_orig > $max_tamanho || $altura_orig > $max_tamanho) {
        if ($largura_orig >= $altura_orig) {
            $nova_largura = $max_tamanho;
            $nova_altura  = (int) round(($altura_orig / $largura_orig) * $max_tamanho);
        } else {
            $nova_altura  = $max_tamanho;
            $nova_largura = (int) round(($largura_orig / $altura_orig) * $max_tamanho);
        }
    } else {
        $nova_largura = $largura_orig;
        $nova_altura  = $altura_orig;
    }

    $destino = imagecreatetruecolor($nova_largura, $nova_altura);

    // preserva transparencia quando for png
    if ($tipo === IMAGETYPE_PNG) {
        imagealphablending($destino, false);
        imagesavealpha($destino, true);
    }

    imagecopyresampled(
        $destino,
        $origem,
        0,
        0,
        0,
        0,
        $nova_largura,
        $nova_altura,
        $largura_orig,
        $altura_orig
    );

    $caminho_final = 'img/' . $prefixo . '_' . uniqid() . '.' . $ext_final;

    if ($tipo === IMAGETYPE_JPEG) {
        imagejpeg($destino, $caminho_final, 85);
    } else {
        imagepng($destino, $caminho_final, 6);
    }

    imagedestroy($origem);
    imagedestroy($destino);

    return ['caminho' => $caminho_final, 'erro' => null];
}
