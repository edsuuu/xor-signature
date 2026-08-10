<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Services\API\Receiver\ReceiverOrdersService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;
use Throwable;

final class SendOrderCommand extends Command
{
    protected $signature = 'receiver:send-order';

    protected $description = 'Envia um pedido com body criptografado e assinatura no header para a API receiver';

    public function handle(ReceiverOrdersService $orders): int
    {
        try {
            $response = $orders->createOrder([
                'product' => 'keyboard',
                'quantity' => 2,
                'total' => 199.90,
            ]);

            $this->info('Resposta descriptografada:');
            $this->line(json_encode($response, JSON_THROW_ON_ERROR | JSON_PRETTY_PRINT));
        } catch (Throwable $exception) {
            Log::channel('receiver')->error('[ERRO] falha ao enviar o pedido', [
                'exception' => $exception,
                'message' => $exception->getMessage(),
                'file' => $exception->getFile(),
                'line' => $exception->getLine(),
            ]);

            $this->error('Falha ao enviar o pedido: '.$exception->getMessage());

            return self::FAILURE;
        }

        return self::SUCCESS;
    }
}
