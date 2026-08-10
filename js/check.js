// Self-check: roda `node check.js` — falha com assert se a lógica quebrar.
const assert = require('node:assert');
const { encrypt, decrypt, sign, verify } = require('./crypto');

const body = { a: 1, s: 'çãé' };
const payload = encrypt(body);
const ts = Date.now().toString();
const sig = sign(payload, ts);

assert.deepStrictEqual(decrypt(payload), body, 'roundtrip encrypt/decrypt');
assert.ok(verify(payload, ts, sig), 'assinatura válida passa');
assert.ok(!verify(payload, ts, sig.replace(/^./, 'f')), 'assinatura adulterada falha');
assert.ok(!verify(payload + '00', ts, sig), 'payload adulterado falha na assinatura');
assert.ok(!verify(payload, (Number(ts) + 1).toString(), sig), 'timestamp trocado falha');
assert.throws(() => decrypt(payload.slice(0, -2) + 'ff'), 'GCM rejeita ciphertext adulterado');
assert.notStrictEqual(encrypt(body), payload, 'IV aleatório: mesmo body, ciphertext diferente');

console.log('todos os checks passaram');
