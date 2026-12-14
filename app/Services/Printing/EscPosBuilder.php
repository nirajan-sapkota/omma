<?php

namespace App\Services\Printing;

class EscPosBuilder
{
    protected string $buffer = '';

    protected int $width;

    protected string $encoding;

    public function __construct(int $paperWidth = 80, string $encoding = 'CP437')
    {
        $this->width = $paperWidth === 58 ? 32 : 48;
        $this->encoding = $encoding ?: 'CP437';
    }

    public static function forPaper(int $paperWidth = 80, string $encoding = 'CP437'): self
    {
        return new self($paperWidth, $encoding);
    }

    public function raw(string $bytes): static
    {
        $this->buffer .= $bytes;

        return $this;
    }

    public function initialize(): static
    {
        return $this->raw("\x1b\x40");
    }

    public function align(string $position = 'left'): static
    {
        $value = match ($position) {
            'center' => 1,
            'right' => 2,
            default => 0,
        };

        return $this->raw("\x1b\x61".chr($value));
    }

    public function bold(bool $enabled = true): static
    {
        return $this->raw("\x1b\x45".chr($enabled ? 1 : 0));
    }

    public function underline(bool $enabled = true): static
    {
        return $this->raw("\x1b\x2d".chr($enabled ? 1 : 0));
    }

    /**
     * @param  int  $size  1 = normal, 2 = double width/height
     */
    public function size(int $size = 1): static
    {
        $size = max(1, min(3, $size));
        $value = (($size - 1) << 4) | ($size - 1);

        return $this->raw("\x1b\x21".chr($value));
    }

    public function font(string $font = 'A'): static
    {
        return $this->raw("\x1b\x4d".chr($font === 'B' ? 1 : 0));
    }

    public function density(int $density = 8): static
    {
        $density = max(0, min(15, $density));

        // DC2 # n is supported by many generic / Xprinter compatible devices.
        return $this->raw("\x12\x23".chr($density));
    }

    public function text(string $text): static
    {
        $this->buffer .= $this->encode($text);

        return $this;
    }

    public function line(string $text = ''): static
    {
        return $this->text($text."\n");
    }

    public function feed(int $lines = 1): static
    {
        return $this->raw(str_repeat("\n", max(0, $lines)));
    }

    public function cut(bool $partial = true): static
    {
        return $this->raw("\x1d\x56".chr($partial ? 66 : 0).chr(0));
    }

    public function openDrawer(): static
    {
        return $this->raw("\x1b\x70\x00\x19\xfa");
    }

    public function leftRight(string $left, string $right, bool $bold = false): static
    {
        $left = $this->truncate($left, $this->width - strlen($right) - 1);
        $spaces = max(1, $this->width - strlen($left) - strlen($right));

        if ($bold) {
            $this->bold();
        }
        $this->line($left.str_repeat(' ', $spaces).$right);
        if ($bold) {
            $this->bold(false);
        }

        return $this;
    }

    public function separator(string $char = '-'): static
    {
        return $this->line(str_repeat($char, $this->width));
    }

    public function wrap(string $text): static
    {
        foreach (explode("\n", wordwrap($text, $this->width, "\n", true)) as $line) {
            $this->line($line);
        }

        return $this;
    }

    /**
     * Print an image as a monochrome raster (GS v 0).
     */
    public function image(string $filePath, int $maxWidth = 384): static
    {
        if (! is_file($filePath)) {
            return $this;
        }

        $info = @getimagesize($filePath);
        if (! $info) {
            return $this;
        }

        $image = @imagecreatefromstring(file_get_contents($filePath));
        if (! $image) {
            return $this;
        }

        $srcWidth = imagesx($image);
        $srcHeight = imagesy($image);
        $maxWidth = min($maxWidth, $this->width === 32 ? 384 : 576);
        $scale = min(1, $maxWidth / max(1, $srcWidth));
        $width = max(1, (int) floor($srcWidth * $scale));
        $height = max(1, (int) floor($srcHeight * $scale));

        $canvas = imagecreatetruecolor($width, $height);
        $white = imagecolorallocate($canvas, 255, 255, 255);
        imagefilledrectangle($canvas, 0, 0, $width, $height, $white);
        imagecopyresampled($canvas, $image, 0, 0, 0, 0, $width, $height, $srcWidth, $srcHeight);

        $widthBytes = (int) ceil($width / 8);
        $raster = '';

        for ($y = 0; $y < $height; $y++) {
            for ($xByte = 0; $xByte < $widthBytes; $xByte++) {
                $byte = 0;
                for ($bit = 0; $bit < 8; $bit++) {
                    $x = $xByte * 8 + $bit;
                    if ($x >= $width) {
                        continue;
                    }
                    $rgb = imagecolorat($canvas, $x, $y);
                    $r = ($rgb >> 16) & 0xFF;
                    $g = ($rgb >> 8) & 0xFF;
                    $b = $rgb & 0xFF;
                    $luma = ($r * 0.299) + ($g * 0.587) + ($b * 0.114);
                    if ($luma < 128) {
                        $byte |= (1 << (7 - $bit));
                    }
                }
                $raster .= chr($byte);
            }
        }

        imagedestroy($image);
        imagedestroy($canvas);

        $this->raw("\x1d\x76\x30\x00".chr($widthBytes & 0xFF).chr(($widthBytes >> 8) & 0xFF)
            .chr($height & 0xFF).chr(($height >> 8) & 0xFF).$raster)
            ->feed(1);

        return $this;
    }

    public function encode(string $text): string
    {
        $encoding = strtoupper($this->encoding);

        if (in_array($encoding, ['UTF-8', 'UTF8'], true)) {
            return $text;
        }

        $converted = @iconv('UTF-8', $encoding.'//TRANSLIT//IGNORE', $text);

        return $converted === false ? preg_replace('/[^\x20-\x7E\n\r\t]/', '?', $text) : $converted;
    }

    protected function truncate(string $text, int $length): string
    {
        if (mb_strlen($text) <= $length) {
            return $text;
        }

        return mb_substr($text, 0, max(1, $length - 1)).'~';
    }

    public function width(): int
    {
        return $this->width;
    }

    public function bytes(): string
    {
        return $this->buffer;
    }
}
