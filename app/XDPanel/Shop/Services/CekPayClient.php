<?php

namespace Pterodactyl\XDPanel\Shop\Services;

use GuzzleHttp\Client;
use Illuminate\Support\Str;
use GuzzleHttp\Exception\GuzzleException;
use Pterodactyl\Exceptions\DisplayException;
use Pterodactyl\XDPanel\Shop\Models\ShopSettings;

class CekPayClient
{
    private Client $http;

    public function __construct(private ShopSettings $settings)
    {
        $base = rtrim($settings->cekpay_base_url ?: config('xdpanel.shop.cekpay_base_url'), '/');
        $key = $settings->getDecrypted('cekpay_api_key');
        if (empty($key)) {
            throw new DisplayException('Gateway pembayaran belum dikonfigurasi. Hubungi admin.');
        }

        $this->http = new Client([
            'base_uri' => $base . '/',
            'timeout' => 25,
            'connect_timeout' => 8,
            'headers' => [
                'Authorization' => 'Bearer ' . $key,
                'Accept' => 'application/json',
                'Content-Type' => 'application/json',
            ],
        ]);
    }

    public static function make(): self
    {
        return new self(ShopSettings::instance());
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function paymentMethods(): array
    {
        $data = $this->request('GET', 'api/v1/payment-methods');

        return $data['data'] ?? $data['payment_methods'] ?? (is_array($data) && array_is_list($data) ? $data : []);
    }

    /**
     * @param array{amount: int, reference_id: string, payment_method_id?: string, payment_method?: string} $body
     */
    public function createTransaction(array $body, string $idempotencyKey): array
    {
        return $this->request('POST', 'api/v1/transactions', $body, [
            'Idempotency-Key' => $idempotencyKey,
        ]);
    }

    public function getTransaction(string $transactionId): array
    {
        return $this->request('GET', 'api/v1/transactions/' . rawurlencode($transactionId));
    }

    /**
     * @param array<string, string> $extraHeaders
     */
    private function request(string $method, string $uri, ?array $json = null, array $extraHeaders = []): array
    {
        $options = ['headers' => $extraHeaders];
        if ($json !== null) {
            $options['json'] = $json;
        }

        try {
            $response = $this->http->request($method, $uri, $options);
            $decoded = json_decode($response->getBody()->__toString(), true);
            if (!is_array($decoded)) {
                throw new DisplayException('Respons pembayaran tidak valid. Coba lagi.');
            }
            if (isset($decoded['success']) && $decoded['success'] === false) {
                $msg = $decoded['error']['message'] ?? $decoded['message'] ?? 'Pembayaran gagal';

                throw new DisplayException($msg);
            }

            return $decoded['data'] ?? $decoded;
        } catch (DisplayException $e) {
            throw $e;
        } catch (GuzzleException $e) {
            throw new DisplayException('Tidak bisa menghubungi gateway pembayaran. Coba lagi nanti.');
        }
    }

    public static function normalizeTransaction(array $payload): array
    {
        $tx = $payload['transaction'] ?? $payload;
        $amount = (int) ($tx['amount'] ?? 0);
        $expected = (int) ($tx['expected_amount'] ?? $amount);
        $unique = $expected - $amount;
        if ($unique < 0) {
            $unique = (int) ($tx['unique_code'] ?? 0);
        }

        return [
            'id' => (string) ($tx['transaction_id'] ?? $tx['id'] ?? ''),
            'status' => strtoupper((string) ($tx['status'] ?? 'PENDING')),
            'amount' => $amount,
            'expected_amount' => $expected ?: $amount + $unique,
            'unique_code' => $unique,
            'checkout_url' => $tx['checkout_url'] ?? null,
            'display' => $tx['display'] ?? $tx['payment_instructions'] ?? null,
            'expires_at' => $tx['expires_at'] ?? null,
            'raw' => $tx,
        ];
    }
}