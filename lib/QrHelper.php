<?php

if (file_exists(__DIR__ . '/phpqrcode/qrlib.php')) {
    include_once __DIR__ . '/phpqrcode/qrlib.php';
}

class QrHelper {

    public static function generate($text, $filename) {
        $folder = __DIR__ . '/../public/qr/';

        if (!file_exists($folder)) {
            mkdir($folder, 0777, true);
        }

        $filePath = $folder . $filename;
        if (class_exists('QRcode')) {
            QRcode::png($text, $filePath, QR_ECLEVEL_L, 5);
        } else {
            self::generateFallbackPng($text, $filePath);
        }

        $base64 = base64_encode(file_get_contents($filePath));

        return [
            'text' => $text,
            'path' => $filePath,
            'base64' => $base64
        ];
    }

    private static function generateFallbackPng($text, $filePath)
    {
        $size = 256;
        $img = imagecreatetruecolor($size, $size);
        $white = imagecolorallocate($img, 255, 255, 255);
        $black = imagecolorallocate($img, 0, 0, 0);

        imagefill($img, 0, 0, $white);
        imagerectangle($img, 0, 0, $size - 1, $size - 1, $black);

        $hash = md5($text);
        $grid = 21;
        $cell = (int) floor($size / $grid);

        for ($y = 0; $y < $grid; $y++) {
            for ($x = 0; $x < $grid; $x++) {
                $idx = ($x + $y * $grid) % strlen($hash);
                $on = hexdec($hash[$idx]) % 2 === 0;
                if ($on) {
                    imagefilledrectangle(
                        $img,
                        $x * $cell,
                        $y * $cell,
                        ($x + 1) * $cell - 1,
                        ($y + 1) * $cell - 1,
                        $black
                    );
                }
            }
        }

        imagestring($img, 2, 8, $size - 18, 'QR fallback', $black);
        imagepng($img, $filePath);
        imagedestroy($img);
    }
}
