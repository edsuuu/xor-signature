<?php

declare(strict_types=1);

namespace App\Services;

use JsonException;
use RuntimeException;

final class ApiCryptoService
{
    private const string CIPHER = 'aes-256-gcm';

    private const int IV_LENGTH = 12;

    private const int TAG_LENGTH = 16;

    private readonly string $encryptionKey;

    private readonly string $signatureKey;

    public function __construct()
    {
        $encryptionKeyHex = (string) config('services.internal_api.encryption_key');
        $signatureKey = (string) config('services.internal_api.signature_key');

        if (! ctype_xdigit($encryptionKeyHex) || strlen($encryptionKeyHex) !== 64 || $signatureKey === '') {
            throw new RuntimeException('Chaves da API interna ausentes ou inválidas no config (fail-closed).');
        }

        $this->encryptionKey = (string) hex2bin($encryptionKeyHex);
        $this->signatureKey = $signatureKey;
    }

    /**
     * Criptografa com AES-256-GCM e devolve hex no formato [iv (12b) | authTag (16b) | ciphertext].
     *
     * @param array<string, mixed> $data
     *
     * @throws JsonException
     */
    public function encrypt(array $data): string
    {
        $iv = random_bytes(self::IV_LENGTH);
        $tag = '';

        $ciphertext = openssl_encrypt(
            json_encode($data, JSON_THROW_ON_ERROR),
            self::CIPHER,
            $this->encryptionKey,
            OPENSSL_RAW_DATA,
            $iv,
            $tag,
        );

        if ($ciphertext === false) {
            throw new RuntimeException('Falha ao criptografar o payload.');
        }

        return bin2hex($iv.$tag.$ciphertext);
    }

    /**
     * @return array<string, mixed>
     *
     * @throws JsonException
     */
    public function decrypt(string $payload): array
    {
        if (! ctype_xdigit($payload) || strlen($payload) % 2 !== 0) {
            throw new RuntimeException('Payload não é hex válido.');
        }

        $binary = (string) hex2bin($payload);

        if (strlen($binary) <= self::IV_LENGTH + self::TAG_LENGTH) {
            throw new RuntimeException('Payload criptografado incompleto.');
        }

        $plaintext = openssl_decrypt(
            substr($binary, self::IV_LENGTH + self::TAG_LENGTH),
            self::CIPHER,
            $this->encryptionKey,
            OPENSSL_RAW_DATA,
            substr($binary, 0, self::IV_LENGTH),
            substr($binary, self::IV_LENGTH, self::TAG_LENGTH),
        );

        if ($plaintext === false) {
            throw new RuntimeException('Falha ao descriptografar o payload (chave errada ou dado adulterado).');
        }

        return json_decode($plaintext, true, 512, JSON_THROW_ON_ERROR);
    }

    public function sign(string $payload, string $timestamp): string
    {
        return hash_hmac('sha256', $timestamp.'.'.$payload, $this->signatureKey);
    }

    public function verify(string $payload, string $timestamp, string $signature): bool
    {
        return hash_equals($this->sign($payload, $timestamp), $signature);
    }
}
