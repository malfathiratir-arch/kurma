<?php

namespace App\Http\Controllers;

use App\Services\KurmaApiClient;

class GuestController extends Controller
{
    public function __construct(private readonly KurmaApiClient $api) {}

    public function home()
    {
        $dashboard = $this->api->get('/dashboard');
        $pengajian = $this->api->get('/pengajian');
        $gelarTerpal = $this->api->get('/gelar-terpal');
        $sumbangan = $this->api->get('/sumbangan');
        $pengurus = $this->api->get('/pengurus');
        $piket = $this->api->get('/piket');
        $absensi = $this->api->get('/absensi');
        $masukan = array_values(array_filter(
            $this->api->get('/masukan'),
            fn ($m) => (bool) ($m['isVisible'] ?? true)
        ));

        return view('guest.home', [
            'dashboard' => $dashboard,
            'pengajianList' => $pengajian,
            'totalPengajian' => count($pengajian),
            'totalTerpal' => count($gelarTerpal),
            'totalSumbangan' => array_sum(array_column($sumbangan, 'nominal')),
            'totalSiswa' => count($absensi),
            'piketList' => array_slice($piket, 0, 2),
            'pengurusList' => $pengurus,
            'masukanList' => array_slice($masukan, 0, 4),
        ]);
    }

    public function pengajian()
    {
        return view('guest.pengajian', [
            'dashboard' => $this->api->get('/dashboard'),
            'pengajianList' => $this->api->get('/pengajian'),
        ]);
    }

    public function terpal()
    {
        return view('guest.terpal', [
            'dashboard' => $this->api->get('/dashboard'),
            'pengajianList' => $this->api->get('/pengajian'),
            'gelarList' => $this->api->get('/gelar-terpal'),
        ]);
    }

    public function galeri()
    {
        return view('guest.galeri', [
            'dashboard' => $this->api->get('/dashboard'),
        ]);
    }

    public function sumbangan()
    {
        return view('guest.sumbangan', [
            'dashboard' => $this->api->get('/dashboard'),
            'sumbanganList' => $this->api->get('/sumbangan'),
        ]);
    }

    public function dakwah()
    {
        return view('guest.dakwah', [
            'dashboard' => $this->api->get('/dashboard'),
            'dakwahList' => $this->api->get('/dakwah'),
        ]);
    }

    public function piket()
    {
        return view('guest.piket', [
            'dashboard' => $this->api->get('/dashboard'),
            'piketList' => $this->api->get('/piket'),
        ]);
    }

    public function absensi()
    {
        return view('guest.absensi', [
            'dashboard' => $this->api->get('/dashboard'),
            'absensiList' => $this->api->get('/absensi'),
            'tanggalList' => $this->api->get('/absensi/tanggal'),
        ]);
    }

    public function organisasi()
    {
        return view('guest.organisasi', [
            'dashboard' => $this->api->get('/dashboard'),
            'pengurusList' => $this->api->get('/pengurus'),
        ]);
    }

    public function aplikasi()
    {
        $apkPath = public_path('downloads/kurma-sistem.apk');
        $exists = file_exists($apkPath);
        $sizeBytes = $exists ? filesize($apkPath) : 0;

        return view('guest.aplikasi', [
            'dashboard' => $this->api->get('/dashboard'),
            'apkAvailable' => $exists,
            'apkSizeMb' => $exists ? number_format($sizeBytes / 1048576, 1) : '0.0',
            'apkUpdatedAt' => $exists ? date('d M Y, H:i', filemtime($apkPath)) : null,
            'apkSha256' => $exists ? strtoupper(substr(hash_file('sha256', $apkPath), 0, 16)) : null,
            'lanIp' => $this->detectLanIpv4(),
        ]);
    }

    public function downloadApk()
    {
        $apkPath = public_path('downloads/kurma-sistem.apk');
        abort_unless(file_exists($apkPath), 404, 'File APK belum tersedia.');

        return response()->download($apkPath, 'KurmaSistem-v1.0.0.apk', [
            'Content-Type' => 'application/vnd.android.package-archive',
        ]);
    }

    private function detectLanIpv4(): string
    {
        $host = request()->getHost();
        if (filter_var($host, FILTER_VALIDATE_IP) && !in_array($host, ['127.0.0.1', '::1'], true)) {
            return $host;
        }
        $resolved = gethostbyname(gethostname() ?: 'localhost');
        if (filter_var($resolved, FILTER_VALIDATE_IP) && !str_starts_with($resolved, '127.')) {
            return $resolved;
        }
        return '172.24.28.209';
    }
}
