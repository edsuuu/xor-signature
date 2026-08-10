<?php

declare(strict_types=1);

namespace App\Services\API\Receiver;

use App\Services\ApiCryptoService;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\RequestException;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use JsonException;

final class ReceiverOrdersService
{
    public function __construct(private readonly ApiCryptoService $crypto)
    {
    }

    /**
     * @param array<string, mixed> $order
     *
     * @return array<string, mixed>
     *
     * @throws ConnectionException|RequestException|JsonException
     */
    public function createOrder(array $order): array
    {
        $payload = $this->crypto->encrypt($order);
        $timestamp = (string) now()->getTimestampMs();

        $response = Http::baseUrl((string) config('services.receiver.base_url'))
            ->timeout(10)
            ->retry(3, 200, throw: false)
            ->withHeaders([
                'x-timestamp' => $timestamp,
                'x-signature' => $this->crypto->sign($payload, $timestamp),
            ])
            ->post('/orders', ['payload' => $payload]);

        Log::channel('receiver')->info('[INFO] pedido enviado para a API receiver', [
            'headers' => ['x-timestamp' => $timestamp, 'x-signature' => '***'],
            'body' => $order,
            'status' => $response->status(),
            'response' => $response->json(),
        ]);

        return $this->crypto->decrypt((string) $response->throw()->json('payload'));
    }
}
