<?php

namespace App\Services;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Client\Response;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;

class KurmaApiClient
{
    public function baseUrl(): string
    {
        $raw = trim((string) config('services.rust.url', 'http://127.0.0.1:8080'));
        if ($raw !== '' && ! str_starts_with($raw, 'http://') && ! str_starts_with($raw, 'https://')) {
            $raw = 'http://'.$raw;
        }

        return rtrim($raw, '/');
    }

    private function client(?string $token = null): PendingRequest
    {
        $jwt = $token ?? session('kurma_token');
        $req = Http::baseUrl($this->baseUrl())
            ->timeout(20)
            ->acceptJson();

        if ($jwt) {
            $req = $req->withToken($jwt);
        }

        return $req;
    }

    public function get(string $path, array $query = []): array
    {
        if (request()->attributes->get('kurmaDisconnected')) {
            return [];
        }

        try {
            $res = $this->client()->get('/api'.$path, $query);
            if ($res->status() === 401 && session()->has('kurma_token')) {
                session()->forget(['kurma_token', 'kurma_user']);
            }
            if ($res->successful() && is_array($res->json())) {
                return $res->json();
            }

            request()->attributes->set('kurmaFailed:'.$path, true);

            return [];
        } catch (ConnectionException $e) {
            request()->attributes->set('kurmaDisconnected', true);
            report($e);

            return [];
        } catch (\Throwable $e) {
            request()->attributes->set('kurmaFailed:'.$path, true);
            report($e);

            return [];
        }
    }

    public function request(string $method, string $path, array $payload = [], ?string $token = null): Response
    {
        $url = '/api'.$path;
        $client = $this->client($token);

        $res = match (strtoupper($method)) {
            'GET' => $client->get($url, $payload),
            'POST' => $client->post($url, $payload),
            'PUT' => $client->put($url, $payload),
            'PATCH' => $client->patch($url, $payload),
            'DELETE' => $client->delete($url, $payload),
            default => $client->send($method, $url, ['json' => $payload]),
        };

        if ($res->status() === 401 && $path !== '/auth/login' && session()->has('kurma_token')) {
            session()->forget(['kurma_token', 'kurma_user']);
        }

        return $res;
    }

    /**
     * Forward uploaded files cleanly to Rust Axum multipart endpoint.
     *
     * @param  array<string, mixed>  $fields
     * @param  array<int, UploadedFile>|UploadedFile|null  $files
     */
    public function upload(string $method, string $path, string $fileField, mixed $files, array $fields = []): Response
    {
        $client = $this->client()->asMultipart();

        $multipart = [];
        foreach ($fields as $key => $val) {
            $multipart[] = [
                'name' => (string) $key,
                'contents' => (string) ($val ?? ''),
            ];
        }

        $fileList = is_array($files) ? $files : ($files ? [$files] : []);
        foreach ($fileList as $file) {
            if ($file instanceof UploadedFile && $file->isValid()) {
                $multipart[] = [
                    'name' => $fileField,
                    'contents' => fopen($file->getRealPath(), 'rb'),
                    'filename' => $file->getClientOriginalName(),
                ];
            }
        }

        return $client->send(strtoupper($method), '/api'.$path, [
            'multipart' => $multipart,
        ]);
    }
}
