<?php

namespace App\Services\Notification;

use App\Models\PushSubscription;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Throwable;

class WebPushService
{
    public function send(PushSubscription $subscription, array $payload): void
    {
        try {
            $keys = config('services.webpush');
            if (empty($keys['public_key']) || empty($keys['private_key'])) {
                return;
            }

            $token = $this->vapidToken($subscription->endpoint, $keys);
            $response = Http::timeout(8)->withHeaders([
                'Authorization' => "vapid t={$token}, k={$keys['public_key']}",
                'TTL' => '86400',
                'Content-Type' => 'application/octet-stream',
                'Content-Encoding' => 'aes128gcm',
            ])->withBody($this->encryptPayload($subscription, json_encode($payload, JSON_THROW_ON_ERROR)), 'application/octet-stream')
                ->post($subscription->endpoint);

            if (in_array($response->status(), [404, 410], true)) {
                $subscription->delete();
            } elseif (! $response->successful()) {
                Log::warning('Web Push provider rejected a notification.', ['status' => $response->status()]);
            } else {
                $subscription->update(['last_used_at' => now()]);
            }
        } catch (Throwable $exception) {
            Log::warning('Web Push delivery failed.', [
                'subscription_id' => $subscription->id,
                'exception' => $exception->getMessage(),
            ]);
        }
    }

    public function encryptPayload(PushSubscription $subscription, string $payload): string
    {
        $userPublic = $this->decode($subscription->public_key);
        $userAuth = $this->decode($subscription->auth_token);
        $serverKey = openssl_pkey_new(['private_key_type' => OPENSSL_KEYTYPE_EC, 'curve_name' => 'prime256v1']);
        $serverDetails = $serverKey ? openssl_pkey_get_details($serverKey) : false;
        if (! $serverDetails) {
            throw new \RuntimeException('Unable to generate a Web Push ephemeral key.');
        }

        $serverPublic = "\x04".$serverDetails['ec']['x'].$serverDetails['ec']['y'];
        $peerKey = openssl_pkey_get_public($this->publicKeyPem($userPublic));
        $sharedSecret = openssl_pkey_derive($peerKey, $serverKey, 32);
        if ($sharedSecret === false) {
            throw new \RuntimeException('Unable to derive the Web Push shared secret.');
        }

        $keyInfo = "WebPush: info\0".$userPublic.$serverPublic;
        $inputKeyMaterial = $this->hkdf($sharedSecret, $userAuth, $keyInfo, 32);
        $salt = random_bytes(16);
        $contentKey = $this->hkdf($inputKeyMaterial, $salt, "Content-Encoding: aes128gcm\0", 16);
        $nonce = $this->hkdf($inputKeyMaterial, $salt, "Content-Encoding: nonce\0", 12);
        $ciphertext = openssl_encrypt($payload."\x02", 'aes-128-gcm', $contentKey, OPENSSL_RAW_DATA, $nonce, $tag);
        if ($ciphertext === false) {
            throw new \RuntimeException('Unable to encrypt the Web Push payload.');
        }

        return $salt.pack('N', 4096).chr(strlen($serverPublic)).$serverPublic.$ciphertext.$tag;
    }

    private function vapidToken(string $endpoint, array $keys): string
    {
        $parts = parse_url($endpoint);
        $audience = $parts['scheme'].'://'.$parts['host'].(isset($parts['port']) ? ':'.$parts['port'] : '');
        $header = $this->base64urlEncode(json_encode(['typ' => 'JWT', 'alg' => 'ES256'], JSON_THROW_ON_ERROR));
        $claims = $this->base64urlEncode(json_encode([
            'aud' => $audience,
            'exp' => now()->addHours(8)->timestamp,
            'sub' => $keys['subject'],
        ], JSON_THROW_ON_ERROR));
        $input = $header.'.'.$claims;
        if (! openssl_sign($input, $derSignature, $this->privateKeyPem($keys['private_key']), OPENSSL_ALGO_SHA256)) {
            throw new \RuntimeException('Unable to sign the Web Push VAPID token.');
        }

        return $input.'.'.$this->base64urlEncode($this->derToJose($derSignature));
    }

    private function publicKeyPem(string $publicKey): string
    {
        $der = "\x30\x59\x30\x13\x06\x07\x2a\x86\x48\xce\x3d\x02\x01\x06\x08\x2a\x86\x48\xce\x3d\x03\x01\x07\x03\x42\x00".$publicKey;

        return "-----BEGIN PUBLIC KEY-----\n".chunk_split(base64_encode($der), 64, "\n")."-----END PUBLIC KEY-----\n";
    }

    private function privateKeyPem(string $privateKey): string
    {
        $sec1 = "\x30\x25\x02\x01\x01\x04\x20".$this->decode($privateKey);
        $algorithm = "\x30\x13\x06\x07\x2a\x86\x48\xce\x3d\x02\x01\x06\x08\x2a\x86\x48\xce\x3d\x03\x01\x07";
        $body = "\x02\x01\x00".$algorithm."\x04".chr(strlen($sec1)).$sec1;
        $der = "\x30".chr(strlen($body)).$body;

        return "-----BEGIN PRIVATE KEY-----\n".chunk_split(base64_encode($der), 64, "\n")."-----END PRIVATE KEY-----\n";
    }

    private function hkdf(string $inputKeyMaterial, string $salt, string $info, int $length): string
    {
        $pseudoRandomKey = hash_hmac('sha256', $inputKeyMaterial, $salt, true);
        $output = '';
        $block = '';
        for ($counter = 1; strlen($output) < $length; $counter++) {
            $block = hash_hmac('sha256', $block.$info.chr($counter), $pseudoRandomKey, true);
            $output .= $block;
        }

        return substr($output, 0, $length);
    }

    private function derToJose(string $der): string
    {
        $offset = 2;
        $offset++;
        $rLength = ord($der[$offset++]);
        $r = substr($der, $offset, $rLength);
        $offset += $rLength + 1;
        $sLength = ord($der[$offset++]);
        $s = substr($der, $offset, $sLength);

        return str_pad(substr($r, -32), 32, "\0", STR_PAD_LEFT).str_pad(substr($s, -32), 32, "\0", STR_PAD_LEFT);
    }

    private function decode(string $value): string
    {
        return base64_decode(strtr($value, '-_', '+/').str_repeat('=', (4 - strlen($value) % 4) % 4), true) ?: '';
    }

    private function base64urlEncode(string $value): string
    {
        return rtrim(strtr(base64_encode($value), '+/', '-_'), '=');
    }
}
