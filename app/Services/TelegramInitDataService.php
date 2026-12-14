<?php

namespace App\Services;

use Illuminate\Validation\ValidationException;
use JsonException;

class TelegramInitDataService
{
    public function validate(string $initData): array
    {
        $botToken = config('services.telegram.bot_token');

        if (!$botToken || !$initData || strlen($initData) > 10000) {
            throw ValidationException::withMessages([
                'telegram' => 'Dados de autenticação indisponíveis.',
            ]);
        }

        // Interpretar os parâmetros sem aceitar chaves duplicadas.
        $data = [];

        foreach (explode('&', $initData) as $part) {
            if ($part === '' || !str_contains($part, '=')) {
                throw ValidationException::withMessages([
                    'telegram' => 'Dados de autenticação inválidos.',
                ]);
            }

            [$rawKey, $rawValue] = explode('=', $part, 2);

            if (
                preg_match('/%(?![a-f0-9]{2})/i', $rawKey) ||
                preg_match('/%(?![a-f0-9]{2})/i', $rawValue)
            ) {
                throw ValidationException::withMessages([
                    'telegram' => 'Dados de autenticação inválidos.',
                ]);
            }

            $key = urldecode($rawKey);
            $value = urldecode($rawValue);

            if (
                !preg_match('/^[a-zA-Z0-9_]+$/D', $key) ||
                array_key_exists($key, $data)
            ) {
                throw ValidationException::withMessages([
                    'telegram' => 'Parâmetros de autenticação inválidos.',
                ]);
            }

            $data[$key] = $value;
        }

        $receivedHash = $data['hash'] ?? null;

        if (
            !is_string($receivedHash) ||
            !preg_match('/^[a-f0-9]{64}$/D', $receivedHash)
        ) {
            throw ValidationException::withMessages([
                'telegram' => 'Assinatura inválida.',
            ]);
        }

        unset($data['hash']);

        ksort($data, SORT_STRING);

        $dataCheckString = implode(
            "\n",
            array_map(
                fn($key, $value) => $key . '=' . $value,
                array_keys($data),
                array_values($data)
            )
        );

        $secretKey = hash_hmac(
            'sha256',
            $botToken,
            'WebAppData',
            true
        );

        $calculatedHash = hash_hmac(
            'sha256',
            $dataCheckString,
            $secretKey
        );

        if (!hash_equals($calculatedHash, $receivedHash)) {
            throw ValidationException::withMessages([
                'telegram' => 'Não foi possível verificar sua identidade.',
            ]);
        }

        $authDateValue = $data['auth_date'] ?? '';

        if (!ctype_digit($authDateValue)) {
            throw ValidationException::withMessages([
                'telegram' => 'Data de autenticação inválida.',
            ]);
        }

        $authDate = (int) $authDateValue;
        $now = now()->timestamp;

        if (
            $authDate <= 0 ||
            $authDate > $now + 30 ||
            $now - $authDate > 3600
        ) {
            throw ValidationException::withMessages([
                'telegram' => 'Dados de autenticação expirados.',
            ]);
        }

        try {
            $telegramUser = json_decode(
                $data['user'] ?? '',
                true,
                512,
                JSON_THROW_ON_ERROR
            );
        } catch (JsonException $exception) {
            throw ValidationException::withMessages([
                'telegram' => 'Identidade Telegram inválida.',
            ]);
        }

        if (
            !is_array($telegramUser) ||
            !isset($telegramUser['id']) ||
            !preg_match('/^[1-9][0-9]*$/D', (string) $telegramUser['id'])
        ) {
            throw ValidationException::withMessages([
                'telegram' => 'Identidade Telegram inválida.',
            ]);
        }

        return [
            'user' => $telegramUser,
            'auth_date' => $authDate,
        ];
    }
}
