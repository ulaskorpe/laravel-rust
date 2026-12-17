<?php

namespace App\Services;

use RuntimeException;

class LoginCaptcha
{
    private const HASH = 'login_captcha';

    private const ISSUED = 'login_captcha_at';

    private const TTL_SECONDS = 600;

    /**
     * Store a new code and return a PNG the login form can show.
     */
    public function issue(): string
    {
        $code = $this->code();
        session($this->payload($code));

        return $this->render($code);
    }

    /**
     * Accept the code once. A wrong, empty, or expired answer is rejected and discarded.
     */
    public function check(?string $input): bool
    {
        $expected = session()->pull(self::HASH);
        $issuedAt = session()->pull(self::ISSUED);

        if (! is_string($expected) || ! is_numeric($issuedAt)) {
            return false;
        }

        if (now()->getTimestamp() - (int) $issuedAt > self::TTL_SECONDS) {
            return false;
        }

        $input = $this->normalize((string) $input);

        if ($input === '') {
            return false;
        }

        return hash_equals($expected, $this->digest($input));
    }

    /**
     * Session values that make `$code` the expected answer.
     *
     * @return array{login_captcha: string, login_captcha_at: int}
     */
    public function payload(string $code): array
    {
        return [
            self::HASH => $this->digest($code),
            self::ISSUED => now()->getTimestamp(),
        ];
    }

    private function code(): string
    {
        $alphabet = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789';
        $last = strlen($alphabet) - 1;
        $code = '';

        for ($index = 0; $index < 5; $index++) {
            $code .= $alphabet[random_int(0, $last)];
        }

        return $code;
    }

    private function digest(string $code): string
    {
        return hash_hmac('sha256', $this->normalize($code), (string) config('app.key'));
    }

    private function normalize(string $value): string
    {
        return strtoupper(preg_replace('/\s+/', '', $value) ?? '');
    }

    private function render(string $code): string
    {
        $width = 150;
        $height = 48;
        $canvas = imagecreatetruecolor($width, $height);

        if ($canvas === false) {
            throw new RuntimeException('Could not create the security code image.');
        }

        $background = imagecolorallocate($canvas, 241, 245, 249);
        imagefilledrectangle($canvas, 0, 0, $width, $height, $background);

        for ($index = 0; $index < 8; $index++) {
            $line = imagecolorallocate($canvas, random_int(140, 200), random_int(150, 210), random_int(160, 220));
            imageline(
                $canvas,
                random_int(0, $width),
                random_int(0, $height),
                random_int(0, $width),
                random_int(0, $height),
                $line,
            );
        }

        $x = 12;

        foreach (str_split($code) as $character) {
            $ink = imagecolorallocate($canvas, random_int(15, 60), random_int(23, 70), random_int(42, 90));
            imagestring($canvas, 5, $x, random_int(8, 20), $character, $ink);
            $x += 26;
        }

        ob_start();
        imagepng($canvas);
        imagedestroy($canvas);
        $binary = ob_get_clean();

        if (! is_string($binary) || $binary === '') {
            throw new RuntimeException('Could not create the security code image.');
        }

        return 'data:image/png;base64,'.base64_encode($binary);
    }
}
