<?php

namespace App\Support\Qr;

use chillerlan\QRCode\Output\QROutputInterface;
use chillerlan\QRCode\QRCode;
use chillerlan\QRCode\QROptions;
use RuntimeException;

class OfflineQrSvgEncoder
{
    public function encode(string $token, string $roomCode): string
    {
        if (! preg_match('/^[a-f0-9]{64}$/', $token) || ! preg_match('/^FTK-(?:00[1-9]|012)$/', $roomCode)) {
            throw new RuntimeException('QR simulasi menerima token dan kode ruang dengan format yang diwajibkan.');
        }

        if (! extension_loaded('gd')) {
            throw new RuntimeException('Ekstensi GD diperlukan untuk membuat artefak QR PNG lokal.');
        }

        $options = new QROptions([
            'outputType' => QROutputInterface::GDIMAGE_PNG,
            'outputBase64' => false,
            'scale' => 8,
            'imageTransparent' => false,
            'imageBackColor' => [255, 255, 255],
            'imageForegroundColor' => [0, 0, 0],
        ]);

        $png = (new QRCode($options))->render($token);
        $imageInfo = is_string($png) ? @getimagesizefromstring($png) : false;

        if (! is_string($png) || ! is_array($imageInfo) || ($imageInfo[2] ?? null) !== IMAGETYPE_PNG) {
            throw new RuntimeException('Encoder tidak menghasilkan PNG QR yang valid.');
        }

        $encodedImage = base64_encode($png);
        $safeRoomCode = htmlspecialchars($roomCode, ENT_QUOTES | ENT_XML1, 'UTF-8');

        return sprintf(
            '<?xml version="1.0" encoding="UTF-8"?>'."\n".
            '<svg xmlns="http://www.w3.org/2000/svg" xmlns:xlink="http://www.w3.org/1999/xlink" width="480" height="560" viewBox="0 0 480 560">'.
            '<rect width="480" height="560" fill="#ffffff"/>'.
            '<image x="40" y="20" width="400" height="400" preserveAspectRatio="xMidYMid meet" href="data:image/png;base64,%1$s" xlink:href="data:image/png;base64,%1$s"/>'.
            '<text x="240" y="475" text-anchor="middle" font-family="Arial, sans-serif" font-size="30" font-weight="700" fill="#111827">%2$s</text>'.
            '<text x="240" y="520" text-anchor="middle" font-family="Arial, sans-serif" font-size="22" font-weight="600" letter-spacing="3" fill="#374151">SIMULASI</text>'.
            '</svg>',
            $encodedImage,
            $safeRoomCode,
        );
    }
}
