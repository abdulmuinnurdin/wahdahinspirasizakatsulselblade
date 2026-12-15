<?php

namespace Tests\Unit\Support;

use App\Support\EncryptedId;
use Illuminate\Contracts\Encryption\DecryptException;
use Tests\TestCase;

class EncryptedIdTest extends TestCase
{
    public function test_encode_then_decode_returns_original_integer_id(): void
    {
        $token = EncryptedId::encode(42);

        $this->assertSame(42, EncryptedId::decode($token));
    }

    public function test_token_does_not_contain_plain_id(): void
    {
        $this->assertStringNotContainsString('987654', EncryptedId::encode(987654));
    }

    public function test_encode_produces_different_token_each_call(): void
    {
        $this->assertNotSame(EncryptedId::encode(7), EncryptedId::encode(7));
    }

    public function test_decode_tampered_token_throws_decrypt_exception(): void
    {
        $this->expectException(DecryptException::class);

        EncryptedId::decode(substr(EncryptedId::encode(7), 0, -2).'xx');
    }
}
