<?php

namespace App\Http\Controllers;

use App\Services\KurmaApiClient;
use Illuminate\Http\Request;

class AuthController extends Controller
{
    public function __construct(private readonly KurmaApiClient $api) {}

    public function showLogin()
    {
        if (session('kurma_user')) {
            return redirect($this->dashboardFor(session('kurma_user.role')));
        }
        $dashboard = $this->api->get('/dashboard');
        return view('auth.login', compact('dashboard'));
    }

    public function login(Request $request)
    {
        $data = $request->validate([
            'username' => ['required', 'string'],
            'password' => ['required', 'string'],
        ]);

        try {
            $res = $this->api->request('POST', '/auth/login', $data);
        } catch (\Throwable $e) {
            return back()->withErrors(['username' => 'Layanan Rust API belum merespons. Coba beberapa saat lagi.'])->withInput();
        }

        if (!$res->successful()) {
            $msg = $res->json('message') ?? 'Username atau password salah';
            return back()->withErrors(['username' => $msg])->withInput();
        }

        $body = $res->json();
        session([
            'kurma_token' => $body['token'],
            'kurma_user' => $body['user'],
        ]);
        $request->session()->regenerate();

        return redirect($this->dashboardFor($body['user']['role'] ?? ''))
            ->with('toast_success', 'Selamat datang, ' . ($body['user']['nama'] ?? 'Pengguna') . '!');
    }

    public function showRegister()
    {
        if (session('kurma_user')) {
            return redirect($this->dashboardFor(session('kurma_user.role')));
        }
        $status = $this->api->get('/auth/register-status');
        $registerOpen = (bool) ($status['registerTerbuka'] ?? false);
        $dashboard = $this->api->get('/dashboard');

        return view('auth.register', compact('registerOpen', 'dashboard'));
    }

    public function register(Request $request)
    {
        $data = $request->validate([
            'nama' => ['required', 'string', 'max:120'],
            'kelas' => ['nullable', 'string', 'max:60'],
            'username' => ['required', 'string', 'min:3', 'max:60'],
            'password' => ['required', 'string', 'min:6'],
        ]);

        try {
            $res = $this->api->request('POST', '/auth/register', $data);
        } catch (\Throwable $e) {
            return back()->withErrors(['username' => 'Gagal terhubung ke server API.'])->withInput();
        }

        if (!$res->successful()) {
            $msg = $res->json('message') ?? 'Registrasi gagal';
            return back()->withErrors(['username' => $msg])->withInput();
        }

        $body = $res->json();
        session([
            'kurma_token' => $body['token'],
            'kurma_user' => $body['user'],
        ]);
        $request->session()->regenerate();

        return redirect('/ketua')->with('toast_success', 'Akun Ketua Kelas berhasil dibuat!');
    }

    public function logout(Request $request)
    {
        $request->session()->forget(['kurma_token', 'kurma_user']);
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect('/')->with('toast_success', 'Anda telah keluar dari sesi.');
    }

    private function dashboardFor(?string $role): string
    {
        return match ($role) {
            'admin' => '/admin',
            'panitia' => '/panitia',
            'ketua_kelas' => '/ketua',
            default => '/',
        };
    }
}
