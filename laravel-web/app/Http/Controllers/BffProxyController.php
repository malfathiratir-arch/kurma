<?php

namespace App\Http\Controllers;

use App\Services\KurmaApiClient;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;

class BffProxyController extends Controller
{
    public function __construct(private readonly KurmaApiClient $api) {}

    public function submitMasukan(Request $request)
    {
        $res = $this->api->request('POST', '/masukan', $request->only(['nama', 'rombel', 'masukan']));
        return response()->json($this->decodeBody($res), $res->status());
    }

    public function proxyJson(Request $request, string $path)
    {
        $payload = [];
        if ($request->isJson() && trim($request->getContent()) !== '') {
            $decoded = json_decode($request->getContent(), true);
            if (is_array($decoded)) {
                $payload = $decoded;
            }
        } else {
            $payload = $request->all();
        }

        $res = $this->api->request(
            $request->method(),
            '/' . ltrim($path, '/'),
            $payload
        );

        return response()->json($this->decodeBody($res), $res->status());
    }

    public function proxyDashboardFoto(Request $request, string $jenis)
    {
        $file = $request->file('foto');
        if (!$file instanceof UploadedFile) {
            return response()->json(['message' => 'Pilih file gambar terlebih dahulu'], 422);
        }
        if (!$file->isValid()) {
            return response()->json(['message' => 'Upload foto gagal: ' . $file->getErrorMessage()], 422);
        }

        $res = $this->api->upload(
            'POST',
            '/dashboard/' . $jenis,
            'foto',
            $file,
            [
                'title' => (string) ($request->input('title') ?? ''),
                'desc' => (string) ($request->input('desc') ?? ''),
            ]
        );

        return response()->json($this->decodeBody($res), $res->status());
    }

    public function proxyEntityFoto(Request $request, string $entity, int $id)
    {
        if (!in_array($entity, ['pengajian', 'gelar-terpal'], true)) {
            return response()->json(['message' => 'Entity tidak valid'], 400);
        }

        $rawFiles = $request->file('foto');
        $files = is_array($rawFiles) ? $rawFiles : ($rawFiles ? [$rawFiles] : []);
        $validFiles = [];
        foreach ($files as $f) {
            if ($f instanceof UploadedFile) {
                if (!$f->isValid()) {
                    return response()->json(['message' => 'Upload foto gagal: ' . $f->getErrorMessage()], 422);
                }
                $validFiles[] = $f;
            }
        }

        if (empty($validFiles)) {
            return response()->json(['message' => 'Pilih minimal 1 gambar valid terlebih dahulu'], 422);
        }

        $res = $this->api->upload('POST', "/{$entity}/{$id}/foto", 'foto', $validFiles);

        return response()->json($this->decodeBody($res), $res->status());
    }

    public function proxyPengurus(Request $request, ?int $id = null)
    {
        $file = $request->file('foto');
        if ($file instanceof UploadedFile && !$file->isValid()) {
            return response()->json(['message' => 'Upload foto profil gagal: ' . $file->getErrorMessage()], 422);
        }

        $method = $id ? 'PUT' : 'POST';
        $path = $id ? "/pengurus/{$id}" : '/pengurus';

        $res = $this->api->upload(
            $method,
            $path,
            'foto',
            $file,
            [
                'nama' => (string) ($request->input('nama') ?? ''),
                'jabatan' => (string) ($request->input('jabatan') ?? ''),
                'divisi' => (string) ($request->input('divisi') ?? 'anggota'),
                'kelas' => (string) ($request->input('kelas') ?? ''),
                'urutan' => (string) ($request->input('urutan') ?? '0'),
            ]
        );

        return response()->json($this->decodeBody($res), $res->status());
    }

    public function streamUpload(string $filename)
    {
        if (str_contains($filename, '..') || str_contains($filename, '/') || str_contains($filename, '\\')) {
            abort(404);
        }

        try {
            $res = Http::baseUrl($this->api->baseUrl())
                ->timeout(15)
                ->get('/uploads/' . $filename);

            if (!$res->successful()) {
                abort(404);
            }

            return response($res->body(), 200, [
                'Content-Type' => $res->header('Content-Type') ?? 'application/octet-stream',
                'Cache-Control' => 'public, max-age=86400',
            ]);
        } catch (\Throwable) {
            abort(404);
        }
    }

    private function decodeBody(\Illuminate\Http\Client\Response $res): array
    {
        $json = $res->json();
        if (is_array($json)) {
            return $json;
        }
        $raw = trim(strip_tags((string) $res->body()));
        if (!$res->successful()) {
            return ['message' => $raw !== '' ? $raw : "Permintaan ke server API gagal ({$res->status()})"];
        }
        return [];
    }
}
