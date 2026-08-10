// API A — criptografa o body, assina no header e chama a API B.
const { encrypt, decrypt, sign } = require('./crypto');

async function main() {
  const body = { produto: 'teclado', qtd: 2, total: 199.9 };

  const payload = encrypt(body);
  const timestamp = Date.now().toString();

  const res = await fetch('http://localhost:3001/orders', {
    method: 'POST',
    headers: {
      'content-type': 'application/json',
      'x-timestamp': timestamp,
      'x-signature': sign(payload, timestamp),
    },
    body: JSON.stringify({ payload }),
  });

  const data = await res.json();
  console.log('status:', res.status);
  console.log('resposta descriptografada:', decrypt(data.payload));
}

main();
