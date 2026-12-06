<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Str;

class CaptchaController extends Controller
{
    // Generate a new code and return an SVG image
    public function svg(Request $request)
    {
        // 1) Make a code and store it for validation (case-insensitive later)
        $code = $this->generateCode(5);
        session(['captcha_code' => $code, 'captcha_created_at' => now()]);

        // 2) Build an SVG with noise + slightly jittered letters
        $width  = 180;
        $height = 60;
        $bg     = '#f2f5ff';

        // Simple obfuscation settings
        $lineCount   = 5;
        $dotCount    = 30;
        $fontSizeMin = 22;
        $fontSizeMax = 30;

        $letters = str_split($code);
        $svgLetters = [];
        $x = 20;

        foreach ($letters as $ch) {
            $fontSize = random_int($fontSizeMin, $fontSizeMax);
            $y = random_int((int)($height*0.55), (int)($height*0.8));
            $rotate = random_int(-20, 20);
            $fill = sprintf('#%06X', random_int(0, 0x7FFFFF)); // pastel-ish
            $svgLetters[] =
                "<text x='{$x}' y='{$y}' font-size='{$fontSize}' font-family='Verdana, Tahoma, sans-serif' ".
                "fill='{$fill}' transform='rotate({$rotate} {$x} {$y})' font-weight='600' letter-spacing='1'>{$ch}</text>";
            $x += random_int(28, 36);
        }

        // Noise lines
        $lines = [];
        for ($i=0; $i<$lineCount; $i++) {
            $x1 = random_int(0,$width);  $y1 = random_int(0,$height);
            $x2 = random_int(0,$width);  $y2 = random_int(0,$height);
            $stroke = sprintf('#%06X', random_int(0x333333, 0x999999));
            $opacity = random_int(20,50)/100;
            $lines[] = "<line x1='{$x1}' y1='{$y1}' x2='{$x2}' y2='{$y2}' stroke='{$stroke}' stroke-width='1' opacity='{$opacity}' />";
        }

        // Dots
        $dots = [];
        for ($i=0; $i<$dotCount; $i++) {
            $cx = random_int(0,$width); $cy = random_int(0,$height);
            $r  = random_int(1,2);
            $fill = sprintf('#%06X', random_int(0x777777, 0xBBBBBB));
            $opacity = random_int(20,70)/100;
            $dots[] = "<circle cx='{$cx}' cy='{$cy}' r='{$r}' fill='{$fill}' opacity='{$opacity}' />";
        }

        $svg =
            "<svg xmlns='http://www.w3.org/2000/svg' width='{$width}' height='{$height}' role='img' aria-label='CAPTCHA'>".
              "<defs>".
                // subtle background pattern
                "<filter id='wavy'><feTurbulence type='fractalNoise' baseFrequency='0.01 0.02' numOctaves='1' result='noise'/>".
                "<feDisplacementMap in='SourceGraphic' in2='noise' scale='2' xChannelSelector='R' yChannelSelector='G'/></filter>".
              "</defs>".
              "<rect width='100%' height='100%' fill='{$bg}' />".
              implode('', $lines).
              implode('', $dots).
              "<g filter='url(#wavy)'>".
                implode('', $svgLetters).
              "</g>".
            "</svg>";

        return response($svg, 200)->header('Content-Type', 'image/svg+xml');
    }

    private function generateCode(int $length = 5): string
    {
        // Avoid confusing chars like 0/O, 1/I/L
        $pool = '23456789ABCDEFGHJKLMNPQRSTUVWXYZ';
        $out = '';
        for ($i=0; $i<$length; $i++) {
            $out .= $pool[random_int(0, strlen($pool)-1)];
        }
        return $out;
    }
}
