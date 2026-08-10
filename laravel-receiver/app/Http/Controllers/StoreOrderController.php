<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Http\Requests\StoreOrderRequest;
use App\Http\Resources\OrderResource;

final class StoreOrderController
{
    /**
     * Sem service aqui de propósito: não existe regra de negócio nem persistência
     * — quando existir (salvar pedido, disparar job), o service entra no meio.
     */
    public function __invoke(StoreOrderRequest $request): OrderResource
    {
        return new OrderResource([
            'status' => 'ok',
            'order_id' => 123,
            'received' => $request->validated(),
        ]);
    }
}
