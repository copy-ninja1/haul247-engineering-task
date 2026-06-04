<?php

declare(strict_types=1);

namespace App\Services\Encryption;

use InvalidArgumentException;
use RuntimeException;

class PayloadEncryptionService
{
    private const string CIPHER = 'aes-256-gcm';

    private const int IV_LENGTH = 12;

    public function encrypt(string $plaintext, ?int $version = null): string
    {
        $version = $version ?? (int) config('security.encryption.current_version');
        $key = $this->resolveKey($version);
        $iv = random_bytes(self::IV_LENGTH);
        $tag = '';

        $ciphertext = openssl_encrypt(
            $plaintext,
            self::CIPHER,
            $key,
            OPENSSL_RAW_DATA,
            $iv,
            $tag,
        );

        if ($ciphertext === false) {
            throw new RuntimeException('Payload encryption failed.');
        }

        return base64_encode(json_encode([
            'v' => $version,
            'iv' => base64_encode($iv),
            'tag' => base64_encode($tag),
            'data' => base64_encode($ciphertext),
        ], JSON_THROW_ON_ERROR));
    }

    public function decrypt(string $payload): string
    {
        $envelope = json_decode(base64_decode($payload, true) ?: '', true, 512, JSON_THROW_ON_ERROR);

        if (! is_array($envelope) || ! isset($envelope['v'], $envelope['iv'], $envelope['tag'], $envelope['data'])) {
            throw new InvalidArgumentException('Invalid encrypted payload envelope.');
        }

        $version = (int) $envelope['v'];
        $key = $this->resolveKey($version);
        $iv = base64_decode((string) $envelope['iv'], true);
        $tag = base64_decode((string) $envelope['tag'], true);
        $ciphertext = base64_decode((string) $envelope['data'], true);

        if ($iv === false || $tag === false || $ciphertext === false) {
            throw new InvalidArgumentException('Invalid encrypted payload encoding.');
        }

        $plaintext = openssl_decrypt(
            $ciphertext,
            self::CIPHER,
            $key,
            OPENSSL_RAW_DATA,
            $iv,
            $tag,
        );

        if ($plaintext === false) {
            throw new RuntimeException('Payload decryption failed.');
        }

        return $plaintext;
    }

    public function currentVersion(): int
    {
        return (int) config('security.encryption.current_version');
    }

    /**
     * @return non-empty-string
     */
    private function resolveKey(int $version): string
    {
        $raw = config("security.encryption.keys.{$version}");

        if (! is_string($raw) || $raw === '') {
            $fallback = config('app.key');

            if (! is_string($fallback) || $fallback === '') {
                throw new RuntimeException("Encryption key for version {$version} is not configured.");
            }

            $raw = $fallback;
        }

        $decoded = str_starts_with($raw, 'base64:')
            ? base64_decode(substr($raw, 7), true)
            : hash('sha256', $raw, true);

        if ($decoded === false || strlen($decoded) !== 32) {
            $decoded = hash('sha256', (string) $raw, true);
        }

        return $decoded;
    }
}
