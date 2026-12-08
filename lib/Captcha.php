<?php
define('CAPTCHA_SESSION_VAR', 'CAPTCHA');
define('CAPTCHA_SESSION_VAR_CEK', 'CAPTCHA_CEK');
define('CAPTCHA_SESSION_TEXT', 'CAPTCHA_TEXT');

class Captcha
{
    static public function reset($k = NULL)
    {
        $_SESSION[CAPTCHA_SESSION_VAR] = NULL;
    }

    static public function reset_cek($k = NULL)
    {
        $_SESSION[CAPTCHA_SESSION_VAR_CEK] = NULL;
        $_SESSION[CAPTCHA_SESSION_TEXT] = NULL;
    }

    static public function html($color = '#333', $bg = NULL)
    {
        if (!isset($_SESSION[CAPTCHA_SESSION_VAR]) || $_SESSION[CAPTCHA_SESSION_VAR] === NULL) {
            $_SESSION[CAPTCHA_SESSION_VAR] = rand(1000, 9999);
        }

        $_img = imagecreatetruecolor(100, 25);
        imagealphablending($_img, false);
        imagesavealpha($_img, true);

        if ($bg === NULL) {
            $bg = imagecolorallocatealpha($_img, 0, 0, 0, 127);
            imagecolortransparent($_img, $bg);
        } else {
            $bg = self::RGB($bg);
            $bg = imagecolorallocatealpha($_img, $bg[0], $bg[1], $bg[2], 0);
        }
        imagefill($_img, 0, 0, $bg);

        $color = self::RGB($color);
        $color = imagecolorallocatealpha($_img, $color[0], $color[1], $color[2], 0);

        imagestring($_img, 5, 18, 5, (string)$_SESSION[CAPTCHA_SESSION_VAR], $color);
        imageline($_img, 10, 8, 87, 8, $color);
        ob_start();
        imagepng($_img);
        $img64 = base64_encode(ob_get_clean());
        imagedestroy($_img);

        return '<img style="height:35px;" src="data:image/png;base64,' . $img64 . '" />';
    }

    static public function html_math($color = '#333', $bg = NULL)
    {
        if (!isset($_SESSION[CAPTCHA_SESSION_VAR_CEK])
            || $_SESSION[CAPTCHA_SESSION_VAR_CEK] === NULL
            || empty($_SESSION[CAPTCHA_SESSION_TEXT])) {
            $numb1 = rand(1, 9);
            $numb2 = rand(1, 9);
            $_SESSION[CAPTCHA_SESSION_VAR_CEK] = $numb1 + $numb2;
            $_SESSION[CAPTCHA_SESSION_TEXT] = $numb1 . '+' . $numb2;
        }

        $_img = imagecreatetruecolor(80, 25);
        imagealphablending($_img, false);
        imagesavealpha($_img, true);

        if ($bg === NULL) {
            $bg = imagecolorallocatealpha($_img, 0, 0, 0, 127);
            imagecolortransparent($_img, $bg);
        } else {
            $bg = self::RGB($bg);
            $bg = imagecolorallocatealpha($_img, $bg[0], $bg[1], $bg[2], 0);
        }
        imagefill($_img, 0, 0, $bg);

        $color = self::RGB($color);
        $color = imagecolorallocatealpha($_img, $color[0], $color[1], $color[2], 0);

        imagestring($_img, 5, 12, 5, (string)$_SESSION[CAPTCHA_SESSION_TEXT], $color);
        imageline($_img, 10, 8, 70, 8, $color);
        ob_start();
        imagepng($_img);
        $img64 = base64_encode(ob_get_clean());
        imagedestroy($_img);

        return '<img style="height:35px;" src="data:image/png;base64,' . $img64 . '" />';
    }

    static public function check($str)
    {
        return !empty($_SESSION[CAPTCHA_SESSION_VAR]) && $str == $_SESSION[CAPTCHA_SESSION_VAR];
    }

    static public function check_math($str)
    {
        return isset($_SESSION[CAPTCHA_SESSION_VAR_CEK]) && $str !== '' && (int)$str === (int)$_SESSION[CAPTCHA_SESSION_VAR_CEK];
    }

    static public function RGB($rgb)
    {
        if (is_string($rgb)) {
            $rgb = str_replace('#', '', $rgb);

            if (strlen($rgb) === 3) {
                $rgb = preg_replace('/^(.)(.)(.)$/', '\\1\\1\\2\\2\\3\\3', $rgb);
            }

            $r = hexdec(substr($rgb, 0, 2));
            $g = hexdec(substr($rgb, 2, 2));
            $b = hexdec(substr($rgb, 4, 2));
        } else {
            list($r, $g, $b) = $rgb;
            if ($g == NULL || $b == NULL) {
                $r = $g = $b = $rgb;
            }
        }
        return array($r, $g, $b);
    }
}