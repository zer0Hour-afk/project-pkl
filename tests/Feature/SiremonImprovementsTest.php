<?php

namespace Tests\Feature;

use App\Models\Kegiatan;
use App\Models\Program;
use App\Models\RealisasiTriwulan;
use App\Models\SubKegiatan;
use App\Models\TargetTriwulan;
use App\Models\Tujuan;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SiremonImprovementsTest extends TestCase
{
    use RefreshDatabase;

    public function test_master_data_lists_can_be_searched(): void
    {
        $tujuan = Tujuan::create(['kode' => 'T-01', 'nama' => 'Peningkatan layanan']);
        $program = Program::create([
            'tujuan_id' => $tujuan->id,
            'kode' => 'P-01',
            'nama' => 'Program kesehatan',
            'sasaran' => 'Layanan sehat',
        ]);
        $kegiatan = Kegiatan::create([
            'program_id' => $program->id,
            'kode' => 'K-01',
            'nama' => 'Pelayanan puskesmas',
        ]);
        SubKegiatan::create([
            'kegiatan_id' => $kegiatan->id,
            'kode' => 'SK-01',
            'nama' => 'Imunisasi anak',
            'indikator' => 'Cakupan imunisasi',
            'tahun' => 2024,
        ]);
        Tujuan::create(['kode' => 'T-02', 'nama' => 'Tujuan lain']);

        $this->actingAs(User::factory()->create(['role' => 'operator']))
            ->get(route('tujuan.index', ['q' => 'layanan']))
            ->assertOk()
            ->assertSee('Peningkatan layanan')
            ->assertDontSee('Tujuan lain');

        $this->get(route('program.index', ['q' => 'Peningkatan layanan']))
            ->assertOk()
            ->assertSee('Program kesehatan');

        $this->get(route('kegiatan.index', ['q' => 'Program kesehatan']))
            ->assertOk()
            ->assertSee('Pelayanan puskesmas');

        $this->get(route('sub-kegiatan.index', ['q' => 'Cakupan imunisasi']))
            ->assertOk()
            ->assertSee('Imunisasi anak');
    }

    public function test_dashboard_filters_metrics_and_capaian_by_selected_year_and_quarter(): void
    {
        $tujuan = Tujuan::create(['kode' => 'T-01', 'nama' => 'Tujuan']);
        $program = Program::create(['tujuan_id' => $tujuan->id, 'kode' => 'P-01', 'nama' => 'Program']);
        $kegiatan = Kegiatan::create(['program_id' => $program->id, 'kode' => 'K-01', 'nama' => 'Kegiatan']);
        $sub = SubKegiatan::create([
            'kegiatan_id' => $kegiatan->id,
            'kode' => 'SK-01',
            'nama' => 'Sub kegiatan',
            'tahun' => 2024,
        ]);
        TargetTriwulan::create(['sub_kegiatan_id' => $sub->id, 'triwulan' => 2, 'target' => 200]);
        RealisasiTriwulan::create(['sub_kegiatan_id' => $sub->id, 'triwulan' => 2, 'realisasi' => 100, 'reported_at' => now()]);

        $this->actingAs(User::factory()->create())
            ->get(route('dashboard', ['tahun' => 2024, 'triwulan' => 2]))
            ->assertOk()
            ->assertSee('Program · 2024')
            ->assertSee('Triwulan II')
            ->assertSee('50,00%')
            ->assertDontSee('TW I</span>');
    }

    public function test_report_csv_export_is_available_to_authenticated_users(): void
    {
        $tujuan = Tujuan::create(['kode' => 'T-01', 'nama' => 'Tujuan']);
        $program = Program::create(['tujuan_id' => $tujuan->id, 'kode' => 'P-01', 'nama' => 'Program ekspor']);
        $kegiatan = Kegiatan::create(['program_id' => $program->id, 'kode' => 'K-01', 'nama' => 'Kegiatan ekspor']);
        $sub = SubKegiatan::create([
            'kegiatan_id' => $kegiatan->id,
            'kode' => 'SK-01',
            'nama' => '=Formula aman',
            'tahun' => 2024,
            'target_tahunan' => 100,
        ]);
        TargetTriwulan::create(['sub_kegiatan_id' => $sub->id, 'triwulan' => 1, 'target' => 100]);
        RealisasiTriwulan::create(['sub_kegiatan_id' => $sub->id, 'triwulan' => 1, 'realisasi' => 50, 'reported_at' => now()]);

        $this->actingAs(User::factory()->create());
        foreach (['program', 'triwulan', 'tahunan', 'strategis', 'esakip'] as $report) {
            $response = $this->get(route('laporan.export', ['report' => $report]));
            $response->assertOk()->assertDownload();
            $csv = $response->streamedContent();
            $this->assertStringStartsWith("\xEF\xBB\xBF", $csv);
            $this->assertStringContainsString('Target', $csv);
            if (in_array($report, ['triwulan', 'tahunan', 'esakip'], true)) {
                $this->assertStringContainsString("'=Formula aman", $csv);
            }
        }
    }

    public function test_master_data_delete_uses_an_in_app_confirmation_dialog(): void
    {
        Tujuan::create(['kode' => 'T-01', 'nama' => 'Tujuan hapus']);

        $this->actingAs(User::factory()->create(['role' => 'operator']))
            ->get(route('tujuan.index'))
            ->assertOk()
            ->assertSee('Hapus data ini?')
            ->assertSee('Data turunannya mungkin ikut terhapus')
            ->assertSee('<dialog', false);
    }
}
