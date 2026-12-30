<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\Http;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class PortalTest extends TestCase
{
    public function test_home_shows_the_nearest_active_event_and_the_recorded_balance(): void
    {
        Http::fake([
            '*/api/pengajian' => Http::response([
                ['id' => 1, 'tema' => 'Arsip', 'status' => 'selesai'],
                ['id' => 2, 'tema' => 'Kajian pekan depan', 'status' => 'upcoming', 'tanggal' => '2027-01-08'],
                ['id' => 3, 'tema' => 'Kajian hari ini', 'status' => 'ongoing', 'tanggal' => '2027-01-01'],
            ]),
            '*/api/sumbangan' => Http::response([['nominal' => 120000], ['nominal' => -5000]]),
            '*' => Http::response([]),
        ]);

        $this->get('/')->assertOk()
            ->assertSeeTextInOrder(['Agenda terdekat', 'Kajian hari ini', 'Kas organisasi', 'Rp 115.000']);
    }

    public function test_an_offline_server_does_not_display_an_incorrect_zero_balance(): void
    {
        Http::fake(['*' => Http::failedConnection()]);

        $this->get('/')->assertOk()
            ->assertSeeText('Jadwal belum dapat dimuat')
            ->assertDontSeeText('Rp 0');

        Http::assertSentCount(1);
    }

    public function test_a_failed_balance_request_does_not_hide_the_empty_schedule(): void
    {
        Http::fake(['*/api/sumbangan' => Http::response([], 503), '*' => Http::response([])]);

        $this->get('/')->assertOk()
            ->assertSeeText('Belum ada agenda mendatang')
            ->assertDontSeeText('Rp 0');
    }

    public function test_cash_report_distinguishes_a_failed_request_from_an_empty_ledger(): void
    {
        Http::fake(['*/api/sumbangan' => Http::response([], 503), '*' => Http::response([])]);

        $this->get('/uang-sumbangan')->assertOk()
            ->assertSeeText('Laporan kas belum dapat dimuat')
            ->assertDontSeeText('Rp 0');
    }

    public function test_without_a_schedule_the_room_preview_is_explicitly_labeled_as_a_simulation(): void
    {
        Http::fake(['*' => Http::response([])]);

        $this->get('/pengajian')->assertOk()->assertSeeText('Simulasi · Bukan jadwal resmi');
    }

    public function test_an_actual_schedule_replaces_the_example_and_links_to_the_correct_agenda(): void
    {
        Http::fake([
            '*/api/pengajian' => Http::response([
                ['id' => 71, 'tema' => 'Kajian Jumat', 'tanggal' => '2027-01-08', 'status' => 'upcoming'],
            ]),
            '*' => Http::response([]),
        ]);

        $this->get('/pengajian')->assertOk()->assertDontSeeText('Simulasi · Bukan jadwal resmi');
        $this->withSession(['kurma_user' => ['role' => 'admin'], 'kurma_token' => 'test'])
            ->get('/admin')->assertOk()
            ->assertSeeText('Kajian Jumat')
            ->assertSee('/admin/pengajian?agenda=71#rincian-pengajian', false);
    }

    public static function panels(): array
    {
        return [
            'admin' => ['admin', '/admin', '/admin/settings', '/panitia/foto'],
            'panitia' => ['panitia', '/panitia', '/panitia/foto', '/admin/settings'],
            'ketua kelas' => ['ketua_kelas', '/ketua', '/ketua/uang-makan', '/admin/settings'],
        ];
    }

    #[DataProvider('panels')]
    public function test_dashboard_shows_role_specific_navigation(string $role, string $path, string $allowed, string $hidden): void
    {
        Http::fake(['*' => Http::response([])]);

        $this->withSession(['kurma_user' => ['role' => $role, 'nama' => 'Nadia'], 'kurma_token' => 'test'])
            ->get($path)->assertOk()
            ->assertSeeText('Assalamualaikum, Nadia')
            ->assertSee('href="'.$allowed.'"', false)
            ->assertDontSee('href="'.$hidden.'"', false);
    }

    public function test_a_guest_cannot_open_the_admin_panel(): void
    {
        $this->get('/admin')->assertRedirect('/login');
    }
}
