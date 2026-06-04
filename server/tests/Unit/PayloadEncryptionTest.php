<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Services\Encryption\PayloadEncryptionService;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;
use Throwable;

class PayloadEncryptionTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        config([
            'security.encryption.enabled' => true,
            'security.encryption.keys' => [
                1 => 'base64:'.base64_encode(random_bytes(32)),
            ],
            'security.encryption.current_version' => 1,
        ]);
    }

    #[Test]
    public function it_encrypts_and_decrypts_payloads_with_aes_256_gcm(): void
    {
        $service = app(PayloadEncryptionService::class);
        $plaintext = json_encode(['shipment' => 'secret-data', 'amount' => 5000], JSON_THROW_ON_ERROR);

        $encrypted = $service->encrypt($plaintext);
        $decrypted = $service->decrypt($encrypted);

        $this->assertSame($plaintext, $decrypted);
    }

    #[Test]
    public function it_fails_decryption_with_tampered_envelope(): void
    {
        $service = app(PayloadEncryptionService::class);
        $encrypted = $service->encrypt('{"test":true}');
        $broken = substr($encrypted, 0, -4).'xxxx';

        $this->expectException(Throwable::class);
        $service->decrypt($broken);
    }
}
