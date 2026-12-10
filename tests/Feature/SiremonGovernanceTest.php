<?php

namespace Tests\Feature;

use App\Models\AuditLog;
use App\Models\Kegiatan;
use App\Models\Program;
use App\Models\RealisasiTriwulan;
use App\Models\SubKegiatan;
use App\Models\TargetTriwulan;
use App\Models\Tujuan;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class SiremonGovernanceTest extends TestCase
{
    use RefreshDatabase;

    public function test_read_only_role_can_view_lists_but_cannot_change_data_or_access_admin_tools(): void
    {
        $pimpinan = User::factory()->create(['role' => 'pimpinan']);

        $this->actingAs($pimpinan)
            ->get(route('tujuan.index'))
            ->assertOk()
            ->assertDontSee('Tambah Data');

        $this->get(route('tujuan.create'))->assertForbidden();
        $this->get(route('users.index'))->assertForbidden();
        $this->get(route('import.index'))->assertForbidden();
        $this->get(route('audit.index'))->assertForbidden();
    }

    public function test_operator_can_manage_records_but_not_admin_tools(): void
    {
        $operator = User::factory()->create(['role' => 'operator']);

        $this->actingAs($operator)
            ->get(route('tujuan.create'))
            ->assertOk();

        $this->get(route('backup.download'))->assertMethodNotAllowed();
        $this->get(route('users.index'))->assertForbidden();
    }

    public function test_model_changes_are_audited_without_recording_passwords(): void
    {
        $user = User::factory()->create(['name' => 'Operator Lama']);
        $user->name = 'Operator Baru';
        $user->password = 'ChangedSecret!2026';
        $user->save();

        $log = AuditLog::where('auditable_type', 'User')
            ->where('auditable_id', $user->id)
            ->where('event', 'updated')
            ->latest('id')
            ->firstOrFail();

        $this->assertSame('Operator Lama', $log->changes['name']['before']);
        $this->assertSame('Operator Baru', $log->changes['name']['after']);
        $this->assertArrayNotHasKey('password', $log->changes);
    }

    public function test_admin_can_filter_and_search_audit_logs_and_read_before_after_values(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $operator = User::factory()->create(['name' => 'Operator Pelaksana']);

        AuditLog::create([
            'user_id' => $operator->id,
            'event' => 'updated',
            'auditable_type' => 'RealisasiTriwulan',
            'auditable_id' => 42,
            'changes' => ['realisasi' => ['before' => '12.00', 'after' => '18.00']],
        ]);
        AuditLog::create([
            'user_id' => $operator->id,
            'event' => 'updated',
            'auditable_type' => 'Program',
            'auditable_id' => 43,
            'changes' => ['nama' => ['before' => 'Program Lama', 'after' => 'Program Lain']],
        ]);

        $this->actingAs($admin)
            ->get(route('audit.index', [
                'q' => '18.00',
                'event' => 'updated',
                'type' => 'RealisasiTriwulan',
                'from' => now()->toDateString(),
                'to' => now()->toDateString(),
            ]))
            ->assertOk()
            ->assertSee('Operator Pelaksana')
            ->assertSee('Realisasi triwulan #42')
            ->assertSee('Sebelum')
            ->assertSee('12.00')
            ->assertSee('Sesudah')
            ->assertSee('18.00')
            ->assertDontSee('Program Lain');
    }

    public function test_audit_history_uses_before_after_labels_and_uppercase_id(): void
    {
        AuditLog::create([
            'event' => 'created',
            'auditable_type' => 'Tujuan',
            'auditable_id' => 7,
            'changes' => ['id' => 7, 'nama' => 'Tujuan baru'],
        ]);

        $this->actingAs(User::factory()->create(['role' => 'admin']))
            ->get(route('audit.index'))
            ->assertOk()
            ->assertSee('ID')
            ->assertSee('Sebelum')
            ->assertSee('Sesudah')
            ->assertDontSee('Id')
            ->assertDontSee('Tersimpan')
            ->assertDontSee('Nilai');
    }

    public function test_reports_share_the_selected_year_with_csv_exports(): void
    {
        [$sub2024] = $this->createSubActivity(2024, 'Kegiatan tahun 2024');
        [$sub2025] = $this->createSubActivity(2025, 'Kegiatan tahun 2025');
        TargetTriwulan::create(['sub_kegiatan_id' => $sub2024->id, 'triwulan' => 1, 'target' => 20]);
        TargetTriwulan::create(['sub_kegiatan_id' => $sub2025->id, 'triwulan' => 1, 'target' => 30]);

        $this->actingAs(User::factory()->create())
            ->get(route('laporan.triwulan', ['tahun' => 2024]))
            ->assertOk()
            ->assertSee('Sub 2024')
            ->assertDontSee('Sub 2025');

        $response = $this->get(route('laporan.export', ['report' => 'triwulan', 'tahun' => 2024]));
        $response->assertOk()->assertDownload();
        $this->assertStringContainsString('Sub 2024', $response->streamedContent());
        $this->assertStringNotContainsString('Sub 2025', $response->streamedContent());
    }

    public function test_strategic_report_and_csv_export_share_the_selected_objective_filter(): void
    {
        [$subA] = $this->createSubActivity(2026, 'Kegiatan sasaran satu');
        [$subB] = $this->createSubActivity(2025, 'Kegiatan sasaran dua');
        $subA->kegiatan->program->tujuan->update(['nama' => 'Sasaran Pariwisata']);
        $subB->kegiatan->program->tujuan->update(['kode' => 'T-OTHER', 'nama' => 'Sasaran Pemuda']);
        TargetTriwulan::create(['sub_kegiatan_id' => $subA->id, 'triwulan' => 1, 'target' => 10]);
        TargetTriwulan::create(['sub_kegiatan_id' => $subB->id, 'triwulan' => 1, 'target' => 20]);

        $this->actingAs(User::factory()->create(['role' => 'pimpinan']));
        $pageResponse = $this->get(route('laporan.strategis', [
            'tahun' => 'all',
            'tujuan_id' => $subA->kegiatan->program->tujuan_id,
        ]));
        $pageResponse->assertOk()
            ->assertSee('Sasaran Pariwisata')
            ->assertSee('Cetak / Simpan PDF')
            ->assertSee('Dicetak');
        $this->assertSame(1, substr_count($pageResponse->getContent(), 'Sasaran Pemuda'));

        $response = $this->get(route('laporan.export', [
            'report' => 'strategis',
            'tahun' => 'all',
            'tujuan_id' => $subA->kegiatan->program->tujuan_id,
        ]));
        $response->assertOk()->assertDownload();
        $this->assertStringContainsString('Sasaran Pariwisata', $response->streamedContent());
        $this->assertStringNotContainsString('Sasaran Pemuda', $response->streamedContent());
    }

    public function test_strategic_report_shows_empty_state_when_filter_has_no_matching_activity(): void
    {
        $tujuan = Tujuan::create(['kode' => 'T-EMPTY', 'nama' => 'Tujuan tanpa kegiatan']);

        $this->actingAs(User::factory()->create(['role' => 'pimpinan']))
            ->get(route('laporan.strategis', ['tahun' => 2026, 'tujuan_id' => $tujuan->id]))
            ->assertOk()
            ->assertSee('Belum ada data untuk filter ini')
            ->assertDontSee('TW 1');
    }

    public function test_admin_can_preview_and_apply_csv_import_atomically(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $this->actingAs($admin);

        $response = $this->post(route('import.preview'), [
            'type' => 'tujuan',
            'file' => UploadedFile::fake()->createWithContent('tujuan.csv', "kode;nama\nT-CSV;Tujuan CSV\n"),
        ]);
        $response->assertRedirect(route('import.index'));
        $this->assertDatabaseMissing('tujuans', ['kode' => 'T-CSV']);

        $this->post(route('import.apply'))
            ->assertRedirect(route('import.index'))
            ->assertSessionHas('success');
        $this->assertDatabaseHas('tujuans', ['kode' => 'T-CSV', 'nama' => 'Tujuan CSV']);
    }

    public function test_csv_import_keeps_blank_realization_unreported(): void
    {
        [$sub] = $this->createSubActivity(2026, 'Kegiatan uji realisasi');
        $admin = User::factory()->create(['role' => 'admin']);
        $this->actingAs($admin);

        $this->post(route('import.preview'), [
            'type' => 'triwulan',
            'file' => UploadedFile::fake()->createWithContent(
                'triwulan.csv',
                "sub_kegiatan_kode;tahun;triwulan;target;realisasi;keterangan\n"
                . "SK-2026;2026;1;10;5;\n"
                . "SK-2026;2026;2;10;;\n",
            ),
        ])->assertRedirect(route('import.index'));

        $this->post(route('import.apply'))
            ->assertRedirect(route('import.index'))
            ->assertSessionHas('success');

        $sub->load(['targetTriwulans', 'realisasiTriwulans']);
        $this->assertNotNull($sub->realisasiTriwulans->firstWhere('triwulan', 1)->reported_at);
        $this->assertNull($sub->realisasiTriwulans->firstWhere('triwulan', 2)->reported_at);
        $this->assertSame(50.0, $sub->capaian(1));
        $this->assertNull($sub->capaian(2));
    }

    public function test_csv_preview_blocks_unknown_parent_references(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $this->actingAs($admin);
        $this->post(route('import.preview'), [
            'type' => 'program',
            'file' => UploadedFile::fake()->createWithContent('program.csv', "kode;nama;tujuan_kode;sasaran\nP-1;Program;MISSING;Sasaran\n"),
        ]);

        $this->assertDatabaseMissing('programs', ['kode' => 'P-1']);
        $this->get(route('import.index'))->assertSee('kode induk MISSING tidak ditemukan.');
        $this->post(route('import.apply'))->assertSessionHasErrors('import');
    }

    public function test_dashboard_reminder_dates_use_indonesian_month_names(): void
    {
        Carbon::setTestNow('2024-12-05 12:00:00');
        try {
            $this->createSubActivity(2024, 'Kegiatan pengujian pengingat');

            $this->actingAs(User::factory()->create())
                ->get(route('dashboard', ['tahun' => 2024]))
                ->assertOk()
                ->assertSee('TW I melewati batas 10 April 2024')
                ->assertSee('TW II melewati batas 10 Juli 2024')
                ->assertSee('TW III melewati batas 10 Oktober 2024');
        } finally {
            Carbon::setTestNow();
        }
    }

    public function test_dashboard_marks_overdue_unreported_quarter_and_inconsistent_targets(): void
    {
        Carbon::setTestNow('2024-04-11 12:00:00');
        try {
            [$sub] = $this->createSubActivity(2024, 'Kegiatan terlambat', 100);
            TargetTriwulan::create(['sub_kegiatan_id' => $sub->id, 'triwulan' => 1, 'target' => 80]);
            RealisasiTriwulan::create([
                'sub_kegiatan_id' => $sub->id,
                'triwulan' => 1,
                'realisasi' => 0,
                'reported_at' => null,
            ]);

            $this->actingAs(User::factory()->create())
                ->get(route('dashboard', ['tahun' => 2024, 'triwulan' => 1]))
                ->assertOk()
                ->assertSee('1 sub kegiatan belum menandai realisasi sebagai dilaporkan')
                ->assertSee('Pemeriksaan data');
        } finally {
            Carbon::setTestNow();
        }
    }

    public function test_dashboard_shows_actionable_data_quality_findings(): void
    {
        Carbon::setTestNow('2024-02-01 12:00:00');
        try {
            $tujuan = Tujuan::create(['kode' => 'T-QA', 'nama' => 'Tujuan pemeriksaan']);
            $program = Program::create(['tujuan_id' => $tujuan->id, 'kode' => 'P-QA', 'nama' => 'Program pemeriksaan']);
            $kegiatan = Kegiatan::create(['program_id' => $program->id, 'kode' => 'K-QA', 'nama' => 'Kegiatan pemeriksaan']);
            $sub = SubKegiatan::create([
                'kegiatan_id' => $kegiatan->id,
                'kode' => 'SK-DUP',
                'nama' => 'Sub kegiatan belum lengkap',
                'tahun' => 2024,
                'target_tahunan' => 100,
            ]);
            SubKegiatan::create([
                'kegiatan_id' => $kegiatan->id,
                'kode' => 'SK-DUP',
                'nama' => 'Sub kegiatan kode berulang',
                'tahun' => 2024,
            ]);
            TargetTriwulan::create(['sub_kegiatan_id' => $sub->id, 'triwulan' => 1, 'target' => 80]);

            $this->actingAs(User::factory()->create(['role' => 'operator']))
                ->get(route('dashboard', ['tahun' => 2024]))
                ->assertOk()
                ->assertSee('Kode yang digunakan lebih dari sekali')
                ->assertSee('SK-DUP')
                ->assertSee('Target tahunan perlu ditinjau dengan target triwulan')
                ->assertSee('Informasi sub kegiatan belum lengkap')
                ->assertSee('indikator, satuan');
        } finally {
            Carbon::setTestNow();
        }
    }

    public function test_dashboard_accepts_cumulative_or_additive_quarterly_targets(): void
    {
        Carbon::setTestNow('2024-02-01 12:00:00');
        try {
            $createSub = function (string $suffix, string $name): SubKegiatan {
                $tujuan = Tujuan::create(['kode' => "T-{$suffix}", 'nama' => "Tujuan {$suffix}"]);
                $program = Program::create(['tujuan_id' => $tujuan->id, 'kode' => "P-{$suffix}", 'nama' => "Program {$suffix}"]);
                $kegiatan = Kegiatan::create(['program_id' => $program->id, 'kode' => "K-{$suffix}", 'nama' => "Kegiatan {$suffix}"]);

                return SubKegiatan::create([
                    'kegiatan_id' => $kegiatan->id,
                    'kode' => "SK-{$suffix}",
                    'nama' => $name,
                    'indikator' => "Indikator {$suffix}",
                    'satuan' => 'Dokumen',
                    'tahun' => 2024,
                    'target_tahunan' => 100,
                ]);
            };

            $cumulative = $createSub('CUMULATIVE', 'Target kumulatif cocok di TW IV');
            $additive = $createSub('ADDITIVE', 'Target per triwulan cocok jika dijumlahkan');
            $mismatch = $createSub('MISMATCH', 'Target yang benar-benar perlu ditinjau');

            foreach ([$cumulative, $additive, $mismatch] as $sub) {
                $targets = match ($sub->kode) {
                    'SK-CUMULATIVE' => [25, 50, 75, 100],
                    'SK-ADDITIVE' => [25, 25, 25, 25],
                    default => [10, 10, 10, 50],
                };
                foreach ($targets as $index => $target) {
                    TargetTriwulan::create([
                        'sub_kegiatan_id' => $sub->id,
                        'triwulan' => $index + 1,
                        'target' => $target,
                    ]);
                }
            }

            $this->actingAs(User::factory()->create(['role' => 'operator']))
                ->get(route('dashboard', ['tahun' => 2024]))
                ->assertOk()
                ->assertSee('Target tahunan perlu ditinjau dengan target triwulan (1)')
                ->assertSee('Target yang benar-benar perlu ditinjau')
                ->assertDontSee('Target kumulatif cocok di TW IV')
                ->assertDontSee('Target per triwulan cocok jika dijumlahkan');
        } finally {
            Carbon::setTestNow();
        }
    }

    public function test_empty_data_lists_explain_the_required_order_and_next_step(): void
    {
        $this->actingAs(User::factory()->create(['role' => 'operator']))
            ->get(route('tujuan.index'))
            ->assertOk()
            ->assertSee('Tambah tujuan pertama');

        $this->get(route('program.index'))
            ->assertOk()
            ->assertSee('Tujuan perlu dibuat lebih dulu')
            ->assertSee('Buka data tujuan');

        $this->get(route('kegiatan.index'))
            ->assertOk()
            ->assertSee('Program perlu dibuat lebih dulu')
            ->assertSee('Buka data program');

        $this->get(route('sub-kegiatan.index'))
            ->assertOk()
            ->assertSee('Kegiatan perlu dibuat lebih dulu')
            ->assertSee('Buka data kegiatan');

        $this->get(route('triwulan.index'))
            ->assertOk()
            ->assertSee('Belum ada sub kegiatan untuk diisi')
            ->assertSee('Buka data sub kegiatan');
    }

    public function test_admin_backup_is_unavailable_when_database_is_not_mysql(): void
    {
        $this->actingAs(User::factory()->create(['role' => 'admin']))
            ->post(route('backup.download'))
            ->assertStatus(501);
    }

    private function createSubActivity(int $year, string $name, float $annualTarget = 0): array
    {
        $tujuan = Tujuan::create(['kode' => "T-{$year}", 'nama' => "Tujuan {$year}"]);
        $program = Program::create(['tujuan_id' => $tujuan->id, 'kode' => "P-{$year}", 'nama' => "Program {$year}"]);
        $kegiatan = Kegiatan::create(['program_id' => $program->id, 'kode' => "K-{$year}", 'nama' => $name]);
        $sub = SubKegiatan::create([
            'kegiatan_id' => $kegiatan->id,
            'kode' => "SK-{$year}",
            'nama' => "Sub {$year}",
            'tahun' => $year,
            'target_tahunan' => $annualTarget,
        ]);

        return [$sub, $kegiatan];
    }
}
