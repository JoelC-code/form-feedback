<?php
namespace App\Service;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use RuntimeException;

class SupabaseAuth
{
    public function signUp(string $name, string $email, string $password): array
    {
        $response = $this->send('signup', [
            'email' => $email,
            'password' => $password,
            'data' => ['name' => $name],
        ]);

        // With "Confirm email" turned off, Supabase returns a session right away.
        // If it only returns the user, confirmation is still enabled in the dashboard.
        if (empty($response['access_token'])) {
            throw new RuntimeException(
                'Supabase still requires email confirmation. Turn off "Confirm email" under Authentication > Sign In / Providers > Email.'
            );
        }

        return $this->identity($response['user'] ?? [], $name);
    }

    public function signIn(string $email, string $password): array
    {
        $response = $this->send('token?grant_type=password', [
            'email' => $email,
            'password' => $password,
        ]);

        return $this->identity($response['user'] ?? [], null);
    }

    private function send(string $path, array $payload): array
    {
        try {
            $response = $this->client()->post($path, $payload);
        } catch (ConnectionException) {
            throw new RuntimeException('Could not reach the authentication service. Please try again.');
        }

        if ($response->failed()) {
            throw new RuntimeException($this->readableError($response->json() ?? []));
        }

        return $response->json() ?? [];
    }

    private function client(): PendingRequest
    {
        return Http::baseUrl(rtrim((string) config('services.supabase.url'), '/') . '/auth/v1')
            ->withHeaders(['apikey' => (string) config('services.supabase.publishable_key')])
            ->acceptJson()
            ->asJson()
            ->timeout(10);
    }

    private function readableError(array $body): string
    {
        $message = (string) ($body['msg'] ?? $body['error_description'] ?? $body['message'] ?? '');

        if (($body['error_code'] ?? '') === 'invalid_credentials' || str_contains(strtolower($message), 'invalid login')) {
            return 'Email or password is incorrect.';
        }

        return $message !== '' ? $message : 'Authentication failed. Please try again.';
    }

    private function identity(array $user, ?string $fallbackName): array
    {
        if (empty($user['id'])) {
            throw new RuntimeException('Unexpected response from the authentication service.');
        }

        $email = (string) ($user['email'] ?? '');

        return [
            'id' => $user['id'],
            'email' => $email,
            'name' => $user['user_metadata']['name'] ?? $fallbackName ?? Str::before($email, '@'),
        ];
    }
}
