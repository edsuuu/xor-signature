# Comunicação entre APIs com body criptografado + assinatura no header

Esquema (igual nos dois exemplos): body cifrado com **AES-256-GCM**, transporte em
**hex** (não base64), no formato `[iv 12b | authTag 16b | ciphertext]`. Header
`x-signature` = **HMAC-SHA256** de `"timestamp.payload"` e `x-timestamp` (janela de
5 min, anti-replay). A resposta volta cifrada do mesmo jeito. Chaves compartilhadas
via `.env` dos dois lados.

## js/

- `crypto.js` — encrypt/decrypt/sign/verify (só `node:crypto`)
- `receiver.js` — API B (Express, porta 3001): middleware valida assinatura e descriptografa
- `sender.js` — API A: cifra, assina e chama a B via `fetch`
- `check.js` — self-check com asserts

```bash
cd js && node check.js && node receiver.js & sleep 1 && node js/sender.js
```

## laravel-receiver/ (porta 8001)

Cadeia: rota (`routes/api.php`) → middleware `SecureApiBody` (valida assinatura
fail-closed, descriptografa o request, cifra a resposta) → `StoreOrderRequest`
(valida o body já em claro) → `StoreOrderController` → `OrderResource`. Erros via
`InvalidSignatureException` (401) e `DecryptFailedException` (400). Cripto em
`app/Services/ApiCryptoService.php` (openssl + hash_hmac/hash_equals).

## laravel-sender/

`SendOrderCommand` (`php artisan receiver:send-order`) → client
`ReceiverOrdersService` (`Http::` com retry/timeout, log do envio no canal
`receiver` com assinatura mascarada). Mesmo `ApiCryptoService` do receiver.

```bash
cd laravel-receiver && php artisan serve --port=8001
```

```bash
cd laravel-sender && php artisan receiver:send-order
```

Env: tudo em arquivo — `DB_CONNECTION=sqlite`, `SESSION_DRIVER=file`,
`CACHE_STORE=file`, `QUEUE_CONNECTION=sync`. Chaves em `INTERNAL_API_ENC_KEY`
(hex, 32 bytes) e `INTERNAL_API_SIG_KEY`, expostas via `config/services.php`.

Pontos de teste: abra `checklist.html`.
