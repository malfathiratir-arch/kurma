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
        $meta = $this->readAppMeta();

        return view('guest.aplikasi', [
            'dashboard' => $this->api->get('/dashboard'),
            'apkAvailable' => $meta['apkAvailable'],
            'appVersion' => $meta['version'],
            'appBuild' => $meta['buildNumber'],
            'appChangelog' => $meta['changelog'],
            'apkSizeMb' => $meta['apkAvailable'] ? number_format($meta['sizeBytes'] / 1048576, 1) : '0.0',
            'apkUpdatedAt' => $meta['updatedAtLabel'],
            'apkSha256' => $meta['sha256Short'],
            'lanIp' => $this->detectLanIpv4(),
        ]);
    }

    public function appVersion()
    {
        $meta = $this->readAppMeta();

        return response()->json([
            'version' => $meta['version'],
            'buildNumber' => $meta['buildNumber'],
            'minBuildNumber' => $meta['minBuildNumber'],
            'releasedAt' => $meta['releasedAt'],
            'apkName' => 'KurmaSistem-v' . $meta['version'] . '.apk',
            'apkUrl' => url('/download/kurma-app.apk'),
            'apkAvailable' => $meta['apkAvailable'],
            'sizeBytes' => $meta['sizeBytes'],
            'sizeLabel' => $meta['apkAvailable'] ? number_format($meta['sizeBytes'] / 1048576, 1) . ' MB' : '0.0 MB',
            'sha256' => $meta['sha256'],
            'changelog' => $meta['changelog'],
        ], 200, [
            'Cache-Control' => 'no-cache, no-store, must-revalidate',
        ]);
    }

    public function downloadApk()
    {
        $meta = $this->readAppMeta();
        $apkPath = $meta['apkPath'];
        abort_unless($meta['apkAvailable'], 404, 'File APK belum tersedia.');

        $downloadName = 'KurmaSistem-v' . $meta['version'] . '.apk';

        return response()->download($apkPath, $downloadName, [
            'Content-Type' => 'application/vnd.android.package-archive',
            'Cache-Control' => 'no-cache, must-revalidate',
        ]);
    }

    public function sitemap()
    {
        $lastmod = date('Y-m-d');
        $pages = [
            ['loc' => url('/'), 'freq' => 'daily', 'priority' => '1.0'],
            ['loc' => url('/pengajian'), 'freq' => 'daily', 'priority' => '0.9'],
            ['loc' => url('/aplikasi'), 'freq' => 'weekly', 'priority' => '0.9'],
            ['loc' => url('/organisasi'), 'freq' => 'weekly', 'priority' => '0.8'],
            ['loc' => url('/terpal'), 'freq' => 'weekly', 'priority' => '0.8'],
            ['loc' => url('/dakwah'), 'freq' => 'weekly', 'priority' => '0.8'],
            ['loc' => url('/piket'), 'freq' => 'weekly', 'priority' => '0.8'],
            ['loc' => url('/absen'), 'freq' => 'daily', 'priority' => '0.7'],
            ['loc' => url('/uang-sumbangan'), 'freq' => 'weekly', 'priority' => '0.7'],
            ['loc' => url('/galeri'), 'freq' => 'weekly', 'priority' => '0.7'],
        ];

        $xml = "<?xml version=\"1.0\" encoding=\"UTF-8\"?>\n";
        $xml .= "<urlset xmlns=\"http://www.sitemaps.org/schemas/sitemap/0.9\">\n";
        foreach ($pages as $p) {
            $loc = htmlspecialchars($p['loc'], ENT_XML1, 'UTF-8');
            $xml .= "  <url>\n";
            $xml .= "    <loc>{$loc}</loc>\n";
            $xml .= "    <lastmod>{$lastmod}</lastmod>\n";
            $xml .= "    <changefreq>{$p['freq']}</changefreq>\n";
            $xml .= "    <priority>{$p['priority']}</priority>\n";
            $xml .= "  </url>\n";
        }
        $xml .= "</urlset>\n";

        return response($xml, 200, [
            'Content-Type' => 'application/xml; charset=UTF-8',
            'Cache-Control' => 'public, max-age=3600',
        ]);
    }

    private function readAppMeta(): array
    {
        $apkPath = public_path('downloads/kurma-sistem.apk');
        $jsonPath = public_path('downloads/version.json');
        $exists = file_exists($apkPath);
        $sizeBytes = $exists ? (int) filesize($apkPath) : 0;
        $sha256 = $exists ? strtoupper((string) hash_file('sha256', $apkPath)) : null;

        $defaults = [
            'version' => '2.0.0',
            'buildNumber' => 3,
            'minBuildNumber' => 1,
            'releasedAt' => $exists ? date('Y-m-d', filemtime($apkPath)) : date('Y-m-d'),
            'changelog' => [
                'Tampilan dan fitur aplikasi kini 100% setara dengan website: Hero Haramain, Murottal, Mushaf Al-Quran 30 Juz, Struktur 6 Tingkat, Galeri Lightbox, dan Panel Kerja Admin lengkap.',
                'Jadwal Sholat Kemenag + Adzan Otomatis (suara Adzan Makkah offline via AlarmManager meskipun layar mati).',
                'Kompas Arah Kiblat real-time dengan sensor magnetik HP, deteksi GPS, dan perhitungan jarak ke Ka\'bah.',
            ],
        ];

        if (file_exists($jsonPath)) {
            $decoded = json_decode((string) file_get_contents($jsonPath), true);
            if (is_array($decoded)) {
                $defaults['version'] = (string) ($decoded['version'] ?? $defaults['version']);
                $defaults['buildNumber'] = (int) ($decoded['buildNumber'] ?? $defaults['buildNumber']);
                $defaults['minBuildNumber'] = (int) ($decoded['minBuildNumber'] ?? $defaults['minBuildNumber']);
                $defaults['releasedAt'] = (string) ($decoded['releasedAt'] ?? $defaults['releasedAt']);
                if (!empty($decoded['changelog']) && is_array($decoded['changelog'])) {
                    $defaults['changelog'] = array_values(array_map('strval', $decoded['changelog']));
                }
            }
        }

        return [
            'apkPath' => $apkPath,
            'apkAvailable' => $exists,
            'sizeBytes' => $sizeBytes,
            'sha256' => $sha256,
            'sha256Short' => $sha256 ? substr($sha256, 0, 16) : null,
            'updatedAtLabel' => $exists ? date('d M Y, H:i', filemtime($apkPath)) : null,
            'version' => $defaults['version'],
            'buildNumber' => $defaults['buildNumber'],
            'minBuildNumber' => $defaults['minBuildNumber'],
            'releasedAt' => $defaults['releasedAt'],
            'changelog' => $defaults['changelog'],
        ];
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
