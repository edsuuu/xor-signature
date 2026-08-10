const crypto = require('node:crypto');

// Em produção, venha de env/secret manager. As duas APIs compartilham as chaves.
const ENC_KEY = Buffer.from(process.env.ENC_KEY || 'a'.repeat(64), 'hex'); // 32 bytes -> AES-256
const SIG_KEY = process.env.SIG_KEY || 'segredo-da-assinatura';

// AES-256-GCM. Saída em hex: [iv (12b) | authTag (16b) | ciphertext]
function encrypt(obj) {
  const iv = crypto.randomBytes(12);
  const cipher = crypto.createCipheriv('aes-256-gcm', ENC_KEY, iv);
  const enc = Buffer.concat([cipher.update(JSON.stringify(obj), 'utf8'), cipher.final()]);
  return Buffer.concat([iv, cipher.getAuthTag(), enc]).toString('hex');
}

function decrypt(hex) {
  const buf = Buffer.from(hex, 'hex');
  const decipher = crypto.createDecipheriv('aes-256-gcm', ENC_KEY, buf.subarray(0, 12));
  decipher.setAuthTag(buf.subarray(12, 28));
  const dec = Buffer.concat([decipher.update(buf.subarray(28)), decipher.final()]);
  return JSON.parse(dec.toString('utf8'));
}

// HMAC-SHA256 sobre "timestamp.payload" — o timestamp entra na assinatura para barrar replay.
function sign(payload, timestamp) {
  return crypto.createHmac('sha256', SIG_KEY).update(`${timestamp}.${payload}`).digest('hex');
}

function verify(payload, timestamp, signature) {
  const expected = sign(payload, timestamp);
  return (
    typeof signature === 'string' &&
    signature.length === expected.length &&
    crypto.timingSafeEqual(Buffer.from(expected), Buffer.from(signature))
  );
}

module.exports = { encrypt, decrypt, sign, verify };
