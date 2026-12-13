/**
 * AmanahFund E2EE Module (Web Crypto API)
 * Hybrid Encryption: AES-256-GCM (data) + RSA-OAEP-256 (key wrapping)
 * Private Key TIDAK PERNAH dikirim atau disimpan di server/database.
 */
const AmanahE2EE = (() => {
  function arrayBufferToBase64(buffer) {
    const bytes = new Uint8Array(buffer);
    let binary = '';
    for (let i = 0; i < bytes.byteLength; i++) {
      binary += String.fromCharCode(bytes[i]);
    }
    return btoa(binary);
  }

  function base64ToUint8Array(base64) {
    const binary = atob(base64);
    const bytes = new Uint8Array(binary.length);
    for (let i = 0; i < binary.length; i++) {
      bytes[i] = binary.charCodeAt(i);
    }
    return bytes;
  }

  async function encryptPrivateNote(plaintext, publicKeyJwkString) {
    if (!window.crypto || !window.crypto.subtle) {
      throw new Error('Browser Anda tidak mendukung Web Crypto API (gunakan Chrome/Edge/Firefox modern melalui localhost/HTTPS).');
    }

    const pubJwk = typeof publicKeyJwkString === 'string'
      ? JSON.parse(publicKeyJwkString)
      : publicKeyJwkString;

    const rsaPublicKey = await window.crypto.subtle.importKey(
      'jwk',
      pubJwk,
      { name: 'RSA-OAEP', hash: 'SHA-256' },
      false,
      ['wrapKey']
    );

    const aesKey = await window.crypto.subtle.generateKey(
      { name: 'AES-GCM', length: 256 },
      true,
      ['encrypt']
    );

    const iv = window.crypto.getRandomValues(new Uint8Array(12));
    const encoded = new TextEncoder().encode(plaintext);

    const ciphertextBuf = await window.crypto.subtle.encrypt(
      { name: 'AES-GCM', iv },
      aesKey,
      encoded
    );

    const wrappedKeyBuf = await window.crypto.subtle.wrapKey(
      'raw',
      aesKey,
      rsaPublicKey,
      { name: 'RSA-OAEP' }
    );

    return JSON.stringify({
      v: 1,
      alg: 'AES-256-GCM + RSA-OAEP-256',
      iv: arrayBufferToBase64(iv.buffer),
      wrappedKey: arrayBufferToBase64(wrappedKeyBuf),
      ciphertext: arrayBufferToBase64(ciphertextBuf)
    });
  }

  async function decryptPrivateNote(payloadString, privateKeyJwk) {
    if (!window.crypto || !window.crypto.subtle) {
      throw new Error('Web Crypto API tidak tersedia.');
    }

    const payload = typeof payloadString === 'string'
      ? JSON.parse(payloadString)
      : payloadString;

    const privJwk = typeof privateKeyJwk === 'string'
      ? JSON.parse(privateKeyJwk)
      : privateKeyJwk;

    const rsaPrivateKey = await window.crypto.subtle.importKey(
      'jwk',
      privJwk,
      { name: 'RSA-OAEP', hash: 'SHA-256' },
      false,
      ['unwrapKey']
    );

    const aesKey = await window.crypto.subtle.unwrapKey(
      'raw',
      base64ToUint8Array(payload.wrappedKey),
      rsaPrivateKey,
      { name: 'RSA-OAEP' },
      { name: 'AES-GCM', length: 256 },
      false,
      ['decrypt']
    );

    const plainBuf = await window.crypto.subtle.decrypt(
      { name: 'AES-GCM', iv: base64ToUint8Array(payload.iv) },
      aesKey,
      base64ToUint8Array(payload.ciphertext)
    );

    return new TextDecoder().decode(plainBuf);
  }

  async function generateAdminKeyPair() {
    if (!window.crypto || !window.crypto.subtle) {
      throw new Error('Web Crypto API tidak tersedia.');
    }

    const keyPair = await window.crypto.subtle.generateKey(
      {
        name: 'RSA-OAEP',
        modulusLength: 2048,
        publicExponent: new Uint8Array([1, 0, 1]),
        hash: 'SHA-256'
      },
      true,
      ['wrapKey', 'unwrapKey']
    );

    const publicKeyJwk = await window.crypto.subtle.exportKey('jwk', keyPair.publicKey);
    const privateKeyJwk = await window.crypto.subtle.exportKey('jwk', keyPair.privateKey);

    publicKeyJwk.key_ops = ['wrapKey', 'encrypt'];
    privateKeyJwk.key_ops = ['unwrapKey', 'decrypt'];

    const digest = await window.crypto.subtle.digest(
      'SHA-256',
      new TextEncoder().encode(JSON.stringify(publicKeyJwk))
    );
    const hex = Array.from(new Uint8Array(digest))
      .slice(0, 10)
      .map((b) => b.toString(16).padStart(2, '0').toUpperCase())
      .join('');

    return {
      publicKeyJwk,
      privateKeyJwk,
      fingerprint: 'SHA256:' + hex
    };
  }

  return {
    encryptPrivateNote,
    decryptPrivateNote,
    generateAdminKeyPair
  };
})();
