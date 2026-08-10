// API B — recebe body criptografado, valida assinatura no header e descriptografa.
const express = require('express');
const { encrypt, decrypt, verify } = require('./crypto');

const app = express();
app.use(express.json());

const MAX_SKEW_MS = 5 * 60 * 1000; // rejeita requisições com mais de 5 min (anti-replay)

function secureBody(req, res, next) {
  const signature = req.get('x-signature');
  const timestamp = req.get('x-timestamp');
  const { payload } = req.body || {};

  if (!signature || !timestamp || !payload) {
    return res.status(400).json({ error: 'faltando assinatura, timestamp ou payload' });
  }
  if (Math.abs(Date.now() - Number(timestamp)) > MAX_SKEW_MS) {
    return res.status(401).json({ error: 'timestamp expirado' });
  }
  if (!verify(payload, timestamp, signature)) {
    return res.status(401).json({ error: 'assinatura inválida' });
  }
  try {
    req.body = decrypt(payload); // GCM também falha aqui se o ciphertext foi adulterado
  } catch {
    return res.status(400).json({ error: 'falha ao descriptografar' });
  }
  next();
}

app.post('/orders', secureBody, (req, res) => {
  console.log('body descriptografado:', req.body);
  // resposta também criptografada, mesma moeda
  res.json({ payload: encrypt({ status: 'ok', orderId: 123, received: req.body }) });
});

app.listen(3001, () => console.log('API B ouvindo em http://localhost:3001'));
