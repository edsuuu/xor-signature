<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use App\Exceptions\DecryptFailedException;
use App\Exceptions\InvalidSignatureException;
use App\Services\ApiCryptoService;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use JsonException;
use Symfony\Component\HttpFoundation\Response;
use Throwable;

final class SecureApiBody
{
    private const int MAX_SKEW_MILLISECONDS = 300000;

    public function __construct(private readonly ApiCryptoService $crypto)
    {
    }

    /**
     * Valida a assinatura do header, descriptografa o body e criptografa a resposta.
     * ponytail: só resposta 2xx é criptografada; erro sai em claro pra facilitar
     * debug — o upgrade é cifrar tudo, inclusive os erros.
     *
     * @throws InvalidSignatureException|JsonException
     */
    public function handle(Request $request, Closure $next): Response
    {
        $signature = (string) $request->header('x-signature');
        $timestamp = (string) $request->header('x-timestamp');
        $payload = (string) $request->input('payload');

        if ($signature === '' || $timestamp === '' || $payload === '') {
            throw new InvalidSignatureException('Assinatura, timestamp ou payload ausentes.');
        }

        if (abs(now()->getTimestampMs() - (int) $timestamp) > self::MAX_SKEW_MILLISECONDS) {
            throw new InvalidSignatureException('Timestamp expirado.');
        }

        if (! $this->crypto->verify($payload, $timestamp, $signature)) {
            throw new InvalidSignatureException;
        }

        $request->replace($this->decryptPayload($payload));

        $response = $next($request);

        if ($response->isSuccessful()) {
            $decoded = (array) json_decode((string) $response->getContent(), true, 512, JSON_THROW_ON_ERROR);
            $response->setContent(json_encode(['payload' => $this->crypto->encrypt($decoded)], JSON_THROW_ON_ERROR));
        }

        return $response;
    }

    /**
     * @return array<string, mixed>
     *
     * @throws DecryptFailedException
     */
    private function decryptPayload(string $payload): array
    {
        try {
            return $this->crypto->decrypt($payload);
        } catch (Throwable $exception) {
            Log::channel('daily')->warning('[WARN] payload recebido não pôde ser descriptografado', [
                'exception' => $exception,
                'message' => $exception->getMessage(),
            ]);

            throw new DecryptFailedException;
        }
    }
}
