<?php

/** Identifica formatos permitidos pelo conteúdo, sem extrair arquivos. */
function identificarTipoDocumento(string $caminho): ?array
{
    $finfo = new finfo(FILEINFO_MIME_TYPE);
    $mime = $finfo->file($caminho);

    $formatos = [
        'application/pdf' => 'pdf',
        'image/jpeg' => 'jpg',
        'image/png' => 'png'
    ];

    if (is_string($mime) && isset($formatos[$mime])) {
        return ['mime' => $mime, 'extensao' => $formatos[$mime]];
    }

    $compactados = [
        'rar' => [
            'mime' => 'application/vnd.rar',
            'mimes' => ['application/vnd.rar', 'application/x-rar', 'application/x-rar-compressed', 'application/octet-stream'],
            'assinaturas' => ["Rar!\x1A\x07\x00", "Rar!\x1A\x07\x01\x00"],
            'minimo' => 9
        ],
        'zip' => [
            'mime' => 'application/zip',
            'mimes' => ['application/zip', 'application/x-zip', 'application/x-zip-compressed', 'application/octet-stream'],
            'assinaturas' => ["PK\x03\x04", "PK\x05\x06"],
            'minimo' => 22
        ],
        '7z' => [
            'mime' => 'application/x-7z-compressed',
            'mimes' => ['application/x-7z-compressed', 'application/7z', 'application/octet-stream'],
            'assinaturas' => ["7z\xBC\xAF\x27\x1C"],
            'minimo' => 32
        ]
    ];

    // Identifica o formato; não verifica a integridade ou os arquivos internos.
    // MIME genérico só é aceito acompanhado da assinatura do formato permitido.
    $cabecalho = file_get_contents($caminho, false, null, 0, 8);
    $tamanho = filesize($caminho);

    if (!is_string($cabecalho) || $tamanho === false) {
        return null;
    }

    foreach ($compactados as $extensao => $formato) {
        if ($tamanho < $formato['minimo'] || !in_array($mime, $formato['mimes'], true)) {
            continue;
        }

        foreach ($formato['assinaturas'] as $assinatura) {
            if (str_starts_with($cabecalho, $assinatura)) {
                return ['mime' => $formato['mime'], 'extensao' => $extensao];
            }
        }
    }

    return null;
}
