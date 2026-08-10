<?php

declare(strict_types=1);

namespace App\Exceptions;

use Exception;
use Illuminate\Http\JsonResponse;

final class InvalidSignatureException extends Exception
{
    protected $message = 'Assinatura inválida.';

    public function render(): JsonResponse
    {
        return response()->json(['message' => $this->getMessage()], 401);
    }
}
