<?php

namespace App\Http\Controllers;

use App\Services\KurmaApiClient;

class DashboardController extends Controller
{
    public function __construct(private readonly KurmaApiClient $api) {}

    /** @return list<array{id: mixed, tema: string, tanggal: string, status: string, lokasi: string, waktu: string}> */
    private function agendaSummaries(array $events): array
    {
        return array_map(static fn (array $event): array => [
            'id' => $event['id'],
            'tema' => $event['tema'],
            'tanggal' => substr($event['tanggal'] ?? '', 0, 10),
            'status' => $event['status'] ?? '',
            'lokasi' => $event['lokasi'] ?? '',
            'waktu' => $event['jadwal'][0]['waktu'] ?? '',
        ], $events);
    }

    // ── KETUA KELAS ───────────────────────────────────────────

    public function ketuaHome()
    {
        $pengajian = $this->api->get('/pengajian');
        $terpal = $this->api->get('/gelar-terpal');
        $uangMakan = $this->api->get('/uang-makan');

        return view('panel.ketua-home', [
            'pengajianList' => $this->agendaSummaries($pengajian),
            'totalPengajian' => count($pengajian),
            'totalTerpal' => count($terpal),
            'totalUangMakan' => array_sum(array_column($uangMakan, 'nominal')),
            'uangMakanCount' => count($uangMakan),
        ]);
    }

    public function ketuaPengajian()
    {
        return view('panel.ketua-pengajian', [
            'pengajianList' => $this->api->get('/pengajian'),
        ]);
    }

    public function ketuaTerpal()
    {
        return view('panel.ketua-terpal', [
            'pengajianList' => $this->api->get('/pengajian'),
            'gelarList' => $this->api->get('/gelar-terpal'),
        ]);
    }

    public function ketuaUangMakan()
    {
        return view('panel.ketua-uang-makan', [
            'uangMakanList' => $this->api->get('/uang-makan'),
        ]);
    }

    // ── PANITIA ───────────────────────────────────────────────

    public function panitiaHome()
    {
        $pengajian = $this->api->get('/pengajian');
        $users = $this->api->get('/users');
        $terpal = $this->api->get('/gelar-terpal');
        $dashboard = $this->api->get('/dashboard');

        return view('panel.panitia-home', [
            'stats' => [
                'pengajian' => count($pengajian),
                'users' => count($users),
                'terpal' => count($terpal),
                'foto' => count($dashboard['fotoGaleri'] ?? []) + count($dashboard['fotoAktivitas'] ?? []) + count($dashboard['fotoBanner'] ?? []),
            ],
            'recentPengajian' => $this->agendaSummaries($pengajian),
        ]);
    }

    public function panitiaPengajian()
    {
        return view('panel.manage-pengajian', [
            'pengajianList' => $this->api->get('/pengajian'),
            'rolePrefix' => 'panitia',
            'canEditPembina' => false,
        ]);
    }

    public function panitiaTerpal()
    {
        return view('panel.manage-terpal', [
            'pengajianList' => $this->api->get('/pengajian'),
            'gelarList' => $this->api->get('/gelar-terpal'),
            'rolePrefix' => 'panitia',
        ]);
    }

    public function panitiaFoto()
    {
        return view('panel.manage-foto', [
            'dashboard' => $this->api->get('/dashboard'),
        ]);
    }

    public function panitiaUsers()
    {
        return view('panel.manage-users', [
            'usersList' => $this->api->get('/users'),
            'canManageAdmins' => false,
        ]);
    }

    public function panitiaUangMakan()
    {
        return view('panel.manage-uang-makan', [
            'uangMakanList' => $this->api->get('/uang-makan'),
            'canDeleteAll' => false,
        ]);
    }

    // ── ADMIN ─────────────────────────────────────────────────

    public function adminHome()
    {
        $pengajian = $this->api->get('/pengajian');
        $users = $this->api->get('/users');
        $terpal = $this->api->get('/gelar-terpal');
        $dashboard = $this->api->get('/dashboard');
        $sumbangan = $this->api->get('/sumbangan');
        $absensi = $this->api->get('/absensi');
        $masukan = $this->api->get('/masukan');

        return view('panel.admin-home', [
            'stats' => [
                'pengajian' => count($pengajian),
                'users' => count($users),
                'terpal' => count($terpal),
                'sumbangan' => array_sum(array_column($sumbangan, 'nominal')),
                'siswa' => count($absensi),
                'masukan' => count($masukan),
            ],
            'recentPengajian' => $this->agendaSummaries($pengajian),
            'dashboard' => $dashboard,
        ]);
    }

    public function adminPengajian()
    {
        return view('panel.manage-pengajian', [
            'pengajianList' => $this->api->get('/pengajian'),
            'rolePrefix' => 'admin',
            'canEditPembina' => true,
        ]);
    }

    public function adminTerpal()
    {
        return view('panel.manage-terpal', [
            'pengajianList' => $this->api->get('/pengajian'),
            'gelarList' => $this->api->get('/gelar-terpal'),
            'rolePrefix' => 'admin',
        ]);
    }

    public function adminUsers()
    {
        return view('panel.manage-users', [
            'usersList' => $this->api->get('/users'),
            'canManageAdmins' => true,
        ]);
    }

    public function adminSumbangan()
    {
        return view('panel.admin-sumbangan', [
            'sumbanganList' => $this->api->get('/sumbangan'),
        ]);
    }

    public function adminUangMakan()
    {
        return view('panel.manage-uang-makan', [
            'uangMakanList' => $this->api->get('/uang-makan'),
            'canDeleteAll' => true,
        ]);
    }

    public function adminPiket()
    {
        return view('panel.admin-piket', [
            'piketList' => $this->api->get('/piket'),
        ]);
    }

    public function adminAbsensi()
    {
        return view('panel.admin-absensi', [
            'absensiList' => $this->api->get('/absensi'),
            'tanggalList' => $this->api->get('/absensi/tanggal'),
        ]);
    }

    public function adminOrganisasi()
    {
        return view('panel.admin-organisasi', [
            'pengurusList' => $this->api->get('/pengurus'),
            'dakwahList' => $this->api->get('/dakwah'),
        ]);
    }

    public function adminSettings()
    {
        return view('panel.admin-settings', [
            'dashboard' => $this->api->get('/dashboard'),
            'masukanList' => $this->api->get('/masukan'),
        ]);
    }
}
