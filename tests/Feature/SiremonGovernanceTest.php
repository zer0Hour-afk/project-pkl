<?php

namespace Tests\Feature;

use App\Models\AuditLog;
use App\Models\BackupRun;
use App\Models\Kegiatan;
use App\Models\Program;
use App\Models\RealisasiTriwulan;
use App\Models\SubKegiatan;
use App\Models\TargetTriwulan;
use App\Models\Tujuan;
use App\Models\User;
use App\Notifications\QuarterlyReminderNotification;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class SiremonGovernanceTest extends TestCase
{
    use RefreshDatabase;

    public function test_root_shows_welcome_to_guests_and_redirects_authenticated_users_to_dashboard(): void
    {
        $this->get('/')->assertOk()->assertSee('SIREMON');

        $this->actingAs(User::factory()->create())
            ->get('/')
            ->assertRedirect(route('dashboard'));
    }

    public function test_only_admin_can_delete_own_account_from_profile(): void
    {
        $operator = User::factory()->create(['role' => 'operator']);
        $this->actingAs($operator)
            ->get(route('profile.edit'))
            ->assertOk()
            ->assertDontSee('Delete Account');

        $this->delete(route('profile.destroy'), ['password' => 'password'])
            ->assertRedirect(route('profile.edit'))
            ->assertSessionHasErrors('account');
        $this->assertDatabaseHas('users', ['id' => $operator->id]);

        $admin = User::factory()->create(['role' => 'admin']);
        User::factory()->create(['role' => 'admin']);
        $this->actingAs($admin)
            ->get(route('profile.edit'))
            ->assertOk()
            ->assertSee('Delete Account');

        $this->delete(route('profile.destroy'), ['password' => 'password'])
            ->assertRedirect('/');
        $this->assertDatabaseMissing('users', ['id' => $admin->id]);
    }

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
            ->assertDontSee('>Id<', false)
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

    public function test_annual_realization_uses_the_last_reported_quarter_not_a_sum(): void
    {
        [$sub] = $this->createSubActivity(2026, 'Kegiatan realisasi tahunan', 100);
        [$subNoData] = $this->createSubActivity(2026, 'Kegiatan tahunan belum dilaporkan', 100);
        [$subNoTarget] = $this->createSubActivity(2026, 'Kegiatan tahunan tanpa target', 0);
        foreach ([1 => 12, 2 => 20, 3 => 52.14, 4 => 88] as $quarter => $value) {
            RealisasiTriwulan::create([
                'sub_kegiatan_id' => $sub->id,
                'triwulan' => $quarter,
                'realisasi' => $value,
                'reported_at' => $quarter === 4 ? null : now(),
            ]);
        }

        $this->assertSame(52.14, $sub->fresh()->realisasiTahunan());
        $this->assertNull($subNoData->realisasiTahunan());
        RealisasiTriwulan::create([
            'sub_kegiatan_id' => $subNoTarget->id,
            'triwulan' => 3,
            'realisasi' => 52.14,
            'reported_at' => now(),
        ]);
        $this->assertNull($subNoTarget->fresh()->targetTahunan());
        $this->actingAs(User::factory()->create(['role' => 'pimpinan']))
            ->get(route('laporan.tahunan', ['tahun' => 2026]))
            ->assertOk()
            ->assertSee('52,14')
            ->assertSee('Belum ada data')
            ->assertSee('Tidak ada target')
            ->assertDontSee('172,14');

        $csv = $this->get(route('laporan.export', ['report' => 'tahunan', 'tahun' => 2026]));
        $csv->assertOk()->assertDownload();
        $this->assertStringContainsString('52,14', $csv->streamedContent());
        $this->assertStringNotContainsString('172,14', $csv->streamedContent());
    }

    public function test_below_target_report_uses_last_reported_value_and_supports_csv_export(): void
    {
        [$below] = $this->createSubActivity(2026, 'Kegiatan di bawah target', 100);
        [$met] = $this->createSubActivity(2026, 'Kegiatan mencapai target', 100);
        [$unreported] = $this->createSubActivity(2026, 'Kegiatan belum dilaporkan', 100);

        foreach ([
            [$below, 1, 25, now()],
            [$below, 3, 52.14, now()],
            [$below, 4, 90, null],
            [$met, 4, 100, now()],
        ] as [$sub, $quarter, $value, $reportedAt]) {
            RealisasiTriwulan::create([
                'sub_kegiatan_id' => $sub->id,
                'triwulan' => $quarter,
                'realisasi' => $value,
                'reported_at' => $reportedAt,
            ]);
        }

        $this->actingAs(User::factory()->create(['role' => 'pimpinan']))
            ->get(route('laporan.belum-mencapai-target', ['tahun' => 2026]))
            ->assertOk()
            ->assertSee('Kegiatan di bawah target')
            ->assertSee('52,14')
            ->assertDontSee('Kegiatan mencapai target')
            ->assertDontSee('Kegiatan belum dilaporkan');

        $csv = $this->get(route('laporan.export', ['report' => 'belum-mencapai-target', 'tahun' => 2026]));
        $csv->assertOk()->assertDownload();
        $this->assertStringContainsString('TW 3', $csv->streamedContent());
        $this->assertStringContainsString('52,14', $csv->streamedContent());
        $this->assertStringNotContainsString('Kegiatan mencapai target', $csv->streamedContent());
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

    public function test_import_templates_include_reporting_fields_and_legacy_templates_remain_supported(): void
    {
        [$sub] = $this->createSubActivity(2026, 'Kegiatan uji kolom laporan');
        $admin = User::factory()->create(['role' => 'admin']);
        $this->actingAs($admin);

        $subTemplate = $this->get(route('import.template', 'sub_kegiatan'));
        $subTemplate->assertOk()->assertDownload();
        $this->assertStringContainsString('penanggung_jawab', $subTemplate->streamedContent());
        $this->assertStringContainsString('link_bukti_dukung', $subTemplate->streamedContent());

        $quarterTemplate = $this->get(route('import.template', 'triwulan'));
        $quarterTemplate->assertOk()->assertDownload();
        $this->assertStringContainsString('faktor_penghambat', $quarterTemplate->streamedContent());
        $this->assertStringContainsString('faktor_pendorong', $quarterTemplate->streamedContent());
        $this->assertStringContainsString('rekomendasi', $quarterTemplate->streamedContent());

        $this->post(route('import.preview'), [
            'type' => 'sub_kegiatan',
            'file' => UploadedFile::fake()->createWithContent(
                'sub-kegiatan.csv',
                "kode;nama;kegiatan_kode;sasaran;indikator;satuan;target_tahunan;tahun;penanggung_jawab;link_bukti_dukung\n"
                . "SK-2026;Kegiatan uji kolom laporan;K-2026;;;;100;2026;Kepala Bidang;https://example.test/bukti\n",
            ),
        ])->assertRedirect(route('import.index'));
        $this->post(route('import.apply'))->assertSessionHas('success');
        $this->assertDatabaseHas('sub_kegiatans', [
            'id' => $sub->id,
            'penanggung_jawab' => 'Kepala Bidang',
            'link_bukti_dukung' => 'https://example.test/bukti',
        ]);

        RealisasiTriwulan::create([
            'sub_kegiatan_id' => $sub->id,
            'triwulan' => 1,
            'realisasi' => 5,
            'faktor_penghambat' => 'Faktor lama tetap ada',
            'faktor_pendorong' => 'Dukungan lama tetap ada',
            'rekomendasi' => 'Rekomendasi lama tetap ada',
        ]);
        $this->post(route('import.preview'), [
            'type' => 'triwulan',
            'file' => UploadedFile::fake()->createWithContent(
                'triwulan-lama.csv',
                "sub_kegiatan_kode;tahun;triwulan;target;realisasi;keterangan\n"
                . "SK-2026;2026;1;10;6;\n",
            ),
        ])->assertRedirect(route('import.index'));
        $this->post(route('import.apply'))->assertSessionHas('success');
        $this->assertDatabaseHas('realisasi_triwulans', [
            'sub_kegiatan_id' => $sub->id,
            'triwulan' => 1,
            'faktor_penghambat' => 'Faktor lama tetap ada',
            'faktor_pendorong' => 'Dukungan lama tetap ada',
            'rekomendasi' => 'Rekomendasi lama tetap ada',
        ]);

        $this->post(route('import.preview'), [
            'type' => 'triwulan',
            'file' => UploadedFile::fake()->createWithContent(
                'triwulan-baru.csv',
                "sub_kegiatan_kode;tahun;triwulan;target;realisasi;keterangan;faktor_penghambat;faktor_pendorong;rekomendasi\n"
                . "SK-2026;2026;1;10;7;;Anggaran terbatas;Koordinasi lintas sektor;Jadwalkan evaluasi\n",
            ),
        ])->assertRedirect(route('import.index'));
        $this->post(route('import.apply'))->assertSessionHas('success');
        $this->assertDatabaseHas('realisasi_triwulans', [
            'sub_kegiatan_id' => $sub->id,
            'triwulan' => 1,
            'faktor_penghambat' => 'Anggaran terbatas',
            'faktor_pendorong' => 'Koordinasi lintas sektor',
            'rekomendasi' => 'Jadwalkan evaluasi',
        ]);
    }

    public function test_subactivity_and_quarterly_forms_save_nullable_reporting_fields_to_audit_log(): void
    {
        [$sub] = $this->createSubActivity(2026, 'Kegiatan input laporan');
        RealisasiTriwulan::create([
            'sub_kegiatan_id' => $sub->id,
            'triwulan' => 1,
            'realisasi' => 0,
            'faktor_penghambat' => 'Nilai penghambat sebelumnya',
            'faktor_pendorong' => 'Nilai pendorong sebelumnya',
            'rekomendasi' => 'Nilai rekomendasi sebelumnya',
        ]);
        $operator = User::factory()->create(['role' => 'operator']);
        $this->actingAs($operator);

        $this->get(route('sub-kegiatan.edit', $sub))->assertOk()
            ->assertSee('Penanggung Jawab')
            ->assertSee('Link Bukti Dukung');
        $this->get(route('triwulan.edit', $sub))->assertOk()
            ->assertSee('Faktor Penghambat')
            ->assertSee('Faktor Pendorong')
            ->assertSee('Rekomendasi');

        $this->put(route('sub-kegiatan.update', $sub), [
            'kegiatan_id' => $sub->kegiatan_id,
            'kode' => $sub->kode,
            'nama' => $sub->nama,
            'tahun' => $sub->tahun,
            'target_tahunan' => $sub->target_tahunan,
            'link_bukti_dukung' => 'javascript:alert(1)',
        ])->assertSessionHasErrors('link_bukti_dukung');

        $this->put(route('sub-kegiatan.update', $sub), [
            'kegiatan_id' => $sub->kegiatan_id,
            'kode' => $sub->kode,
            'nama' => $sub->nama,
            'tahun' => $sub->tahun,
            'target_tahunan' => $sub->target_tahunan,
            'penanggung_jawab' => 'Kepala Bidang Pariwisata',
            'link_bukti_dukung' => 'https://example.test/dokumen',
        ])->assertRedirect(route('sub-kegiatan.index'));

        $this->put(route('triwulan.update', $sub), [
            'target' => [1 => 10, 2 => 10, 3 => 10, 4 => 10],
            'realisasi' => [1 => 5, 2 => '', 3 => '', 4 => ''],
            'keterangan' => [],
            'faktor_penghambat' => [1 => 'Kendala koordinasi'],
            'faktor_pendorong' => [1 => 'Dukungan mitra'],
            'rekomendasi' => [1 => 'Koordinasi berkala'],
        ])->assertRedirect(route('triwulan.index'));

        $this->assertDatabaseHas('sub_kegiatans', [
            'id' => $sub->id,
            'penanggung_jawab' => 'Kepala Bidang Pariwisata',
            'link_bukti_dukung' => 'https://example.test/dokumen',
        ]);
        $subLog = AuditLog::where('auditable_type', 'SubKegiatan')
            ->where('auditable_id', $sub->id)
            ->where('event', 'updated')
            ->latest('id')
            ->firstOrFail();
        $this->assertSame('Kepala Bidang Pariwisata', $subLog->changes['penanggung_jawab']['after']);
        $this->assertSame('https://example.test/dokumen', $subLog->changes['link_bukti_dukung']['after']);
        $this->assertDatabaseHas('realisasi_triwulans', [
            'sub_kegiatan_id' => $sub->id,
            'triwulan' => 1,
            'faktor_penghambat' => 'Kendala koordinasi',
            'faktor_pendorong' => 'Dukungan mitra',
            'rekomendasi' => 'Koordinasi berkala',
        ]);
        $log = AuditLog::where('auditable_type', 'RealisasiTriwulan')
            ->where('auditable_id', $sub->realisasiTriwulans()->where('triwulan', 1)->value('id'))
            ->where('event', 'updated')
            ->latest('id')
            ->firstOrFail();
        $this->assertSame('Kendala koordinasi', $log->changes['faktor_penghambat']['after']);
        $this->assertSame('Dukungan mitra', $log->changes['faktor_pendorong']['after']);
        $this->assertSame('Koordinasi berkala', $log->changes['rekomendasi']['after']);
    }

    public function test_subactivity_year_is_required_on_create_and_update(): void
    {
        [$sub] = $this->createSubActivity(2026, 'Kegiatan tahun wajib');
        $operator = User::factory()->create(['role' => 'operator']);
        $this->actingAs($operator);

        $this->post(route('sub-kegiatan.store'), [
            'kegiatan_id' => $sub->kegiatan_id,
            'kode' => 'SK-WITHOUT-YEAR',
            'nama' => 'Subkegiatan tanpa tahun',
            'target_tahunan' => 10,
            'tahun' => '',
        ])->assertSessionHasErrors('tahun');

        $this->put(route('sub-kegiatan.update', $sub), [
            'kegiatan_id' => $sub->kegiatan_id,
            'kode' => $sub->kode,
            'nama' => $sub->nama,
            'target_tahunan' => $sub->target_tahunan,
            'tahun' => '',
        ])->assertSessionHasErrors('tahun');
        $this->assertDatabaseHas('sub_kegiatans', ['id' => $sub->id, 'tahun' => 2026]);
    }

    public function test_quarterly_save_preserves_reported_time_and_only_realization_marks_reported(): void
    {
        [$sub] = $this->createSubActivity(2026, 'Kegiatan waktu laporan');
        $reportedAt = Carbon::parse('2026-04-11 10:30:00');
        RealisasiTriwulan::create([
            'sub_kegiatan_id' => $sub->id,
            'triwulan' => 1,
            'realisasi' => 5,
            'reported_at' => $reportedAt,
        ]);
        $operator = User::factory()->create(['role' => 'operator']);
        $this->actingAs($operator);

        Carbon::setTestNow('2026-04-12 12:00:00');
        try {
            $this->put(route('triwulan.update', $sub), [
                'target' => [1 => 10, 2 => 10, 3 => 10, 4 => 10],
                'realisasi' => [1 => 6, 2 => '', 3 => '', 4 => ''],
                'keterangan' => [1 => 'Catatan baru'],
                'faktor_penghambat' => [],
                'faktor_pendorong' => [],
                'rekomendasi' => [],
            ])->assertRedirect(route('triwulan.index'));

            $saved = RealisasiTriwulan::where('sub_kegiatan_id', $sub->id)->where('triwulan', 1)->firstOrFail();
            $this->assertTrue($saved->reported_at->eq($reportedAt));

            $newRecord = RealisasiTriwulan::where('sub_kegiatan_id', $sub->id)->where('triwulan', 2)->firstOrFail();
            $this->assertNull($newRecord->reported_at);
        } finally {
            Carbon::setTestNow();
        }
    }

    public function test_esakip_report_and_csv_export_include_reporting_details_and_clickable_evidence(): void
    {
        [$sub] = $this->createSubActivity(2026, 'Kegiatan laporan E-SAKIP');
        $sub->update([
            'penanggung_jawab' => 'Kepala Bidang',
            'link_bukti_dukung' => 'https://example.test/bukti',
        ]);
        TargetTriwulan::create(['sub_kegiatan_id' => $sub->id, 'triwulan' => 1, 'target' => 10]);
        RealisasiTriwulan::create([
            'sub_kegiatan_id' => $sub->id,
            'triwulan' => 1,
            'realisasi' => 8,
            'reported_at' => now(),
            'faktor_penghambat' => 'Cuaca kurang mendukung',
            'faktor_pendorong' => 'Dukungan masyarakat',
            'rekomendasi' => 'Atur ulang jadwal kegiatan',
        ]);
        $this->actingAs(User::factory()->create(['role' => 'pimpinan']));

        $this->get(route('laporan.esakip', ['tahun' => 2026]))
            ->assertOk()
            ->assertSee('Faktor Penghambat')
            ->assertSee('Faktor Pendorong')
            ->assertSee('Rekomendasi')
            ->assertSee('Penanggung Jawab')
            ->assertSee('Cuaca kurang mendukung')
            ->assertSee('Dukungan masyarakat')
            ->assertSee('Atur ulang jadwal kegiatan')
            ->assertSee('Kepala Bidang')
            ->assertSee('href="https://example.test/bukti"', false)
            ->assertSee('Buka bukti');

        $csv = $this->get(route('laporan.export', ['report' => 'esakip', 'tahun' => 2026]));
        $csv->assertOk()->assertDownload();
        $contents = $csv->streamedContent();
        $this->assertStringContainsString('Faktor Penghambat', $contents);
        $this->assertStringContainsString('Penanggung Jawab', $contents);
        $this->assertStringContainsString('https://example.test/bukti', $contents);
        $this->assertStringContainsString('Cuaca kurang mendukung', $contents);
        $this->assertStringContainsString('Dukungan masyarakat', $contents);
        $this->assertStringContainsString('Atur ulang jadwal kegiatan', $contents);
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

    public function test_csv_preview_rejects_empty_targets_na_and_spreadsheet_errors(): void
    {
        [$sub] = $this->createSubActivity(2026, 'Kegiatan validasi impor');
        $this->actingAs(User::factory()->create(['role' => 'admin']));

        $this->post(route('import.preview'), [
            'type' => 'triwulan',
            'file' => UploadedFile::fake()->createWithContent(
                'target-kosong.csv',
                "sub_kegiatan_kode;tahun;triwulan;target;realisasi;keterangan\n"
                . "SK-2026;2026;1;;;Belum dilaporkan\n",
            ),
        ])->assertRedirect(route('import.index'));
        $this->get(route('import.index'))->assertSee('Kolom target wajib diisi dengan angka.');
        $this->post(route('import.apply'))->assertSessionHasErrors('import');
        $this->assertDatabaseMissing('target_triwulans', ['sub_kegiatan_id' => $sub->id, 'triwulan' => 1]);

        $this->post(route('import.preview'), [
            'type' => 'sub_kegiatan',
            'file' => UploadedFile::fake()->createWithContent(
                'target-tahunan-kosong.csv',
                "kode;nama;kegiatan_kode;sasaran;indikator;satuan;target_tahunan;tahun;penanggung_jawab;link_bukti_dukung\n"
                . "SK-BLANK;Sub target kosong;{$sub->kegiatan->kode};;;;;2026;;\n",
            ),
        ])->assertRedirect(route('import.index'));
        $this->get(route('import.index'))->assertSee('Kolom target_tahunan wajib diisi dengan angka.');
        $this->post(route('import.apply'))->assertSessionHasErrors('import');
        $this->assertDatabaseMissing('sub_kegiatans', ['kode' => 'SK-BLANK']);

        $this->post(route('import.preview'), [
            'type' => 'triwulan',
            'file' => UploadedFile::fake()->createWithContent(
                'na.csv',
                "sub_kegiatan_kode;tahun;triwulan;target;realisasi;keterangan\n"
                . "SK-2026;2026;1;10;N/A;\n",
            ),
        ])->assertRedirect(route('import.index'));
        $this->get(route('import.index'))->assertSee('kolom realisasi berisi N/A, bukan angka yang valid.');
        $this->post(route('import.apply'))->assertSessionHasErrors('import');

        $this->post(route('import.preview'), [
            'type' => 'triwulan',
            'file' => UploadedFile::fake()->createWithContent(
                'formula-error.csv',
                "sub_kegiatan_kode;tahun;triwulan;target;realisasi;keterangan\n"
                . "SK-2026;2026;1;#VALUE!;;\n",
            ),
        ])->assertRedirect(route('import.index'));
        $this->get(route('import.index'))->assertSee('kolom target berisi galat spreadsheet #VALUE!.');
        $this->post(route('import.apply'))->assertSessionHasErrors('import');
        $this->assertDatabaseMissing('target_triwulans', ['sub_kegiatan_id' => $sub->id, 'triwulan' => 1]);
    }

    public function test_admin_manages_quarter_locks_and_operator_cannot_change_closed_quarter(): void
    {
        [$sub] = $this->createSubActivity(2026, 'Kegiatan periode terkunci');
        TargetTriwulan::create(['sub_kegiatan_id' => $sub->id, 'triwulan' => 1, 'target' => 10]);
        RealisasiTriwulan::create([
            'sub_kegiatan_id' => $sub->id,
            'triwulan' => 1,
            'realisasi' => 5,
            'reported_at' => now(),
        ]);
        $admin = User::factory()->create(['role' => 'admin']);
        $this->actingAs($admin)
            ->post(route('triwulan.lock', ['tahun' => 2026, 'triwulan' => 1]))
            ->assertRedirect();
        $this->assertDatabaseHas('triwulan_period_locks', ['tahun' => 2026, 'triwulan' => 1]);
        $this->assertDatabaseHas('audit_logs', [
            'user_id' => $admin->id,
            'event' => 'created',
            'auditable_type' => 'TriwulanPeriodLock',
        ]);

        $operator = User::factory()->create(['role' => 'operator']);
        $this->actingAs($operator)
            ->post(route('triwulan.lock', ['tahun' => 2026, 'triwulan' => 2]))
            ->assertForbidden();
        $this->actingAs($operator)
            ->get(route('triwulan.edit', $sub))
            ->assertOk()
            ->assertSee('Input periode berikut ditutup')
            ->assertSee('TW I');

        $this->put(route('triwulan.update', $sub), [
            'target' => [1 => 99, 2 => 20, 3 => 30, 4 => 40],
            'realisasi' => [1 => 99, 2 => 7, 3 => '', 4 => ''],
            'keterangan' => [],
            'faktor_penghambat' => [],
            'faktor_pendorong' => [],
            'rekomendasi' => [],
        ])->assertRedirect(route('triwulan.index'))
            ->assertSessionHas('success', 'Data target & realisasi triwulan berhasil disimpan. Input TW I tidak diubah karena periodenya ditutup.');

        $this->assertDatabaseHas('target_triwulans', ['sub_kegiatan_id' => $sub->id, 'triwulan' => 1, 'target' => 10]);
        $this->assertDatabaseHas('realisasi_triwulans', ['sub_kegiatan_id' => $sub->id, 'triwulan' => 1, 'realisasi' => 5]);
        $this->assertDatabaseHas('target_triwulans', ['sub_kegiatan_id' => $sub->id, 'triwulan' => 2, 'target' => 20]);
        $this->assertDatabaseHas('realisasi_triwulans', ['sub_kegiatan_id' => $sub->id, 'triwulan' => 2, 'realisasi' => 7]);

        $this->actingAs($admin)
            ->delete(route('triwulan.unlock', ['tahun' => 2026, 'triwulan' => 1]))
            ->assertRedirect();
        $this->assertDatabaseMissing('triwulan_period_locks', ['tahun' => 2026, 'triwulan' => 1]);
        $this->assertDatabaseHas('audit_logs', [
            'user_id' => $admin->id,
            'event' => 'deleted',
            'auditable_type' => 'TriwulanPeriodLock',
        ]);
    }

    public function test_scheduled_reminders_are_sent_to_admin_and_operator_without_duplicates(): void
    {
        Carbon::setTestNow('2026-04-07 08:00:00');
        config(['mail.default' => 'array']);

        try {
            [$sub] = $this->createSubActivity(2026, 'Kegiatan pengingat terjadwal');
            TargetTriwulan::create(['sub_kegiatan_id' => $sub->id, 'triwulan' => 1, 'target' => 10]);
            $admin = User::factory()->create(['role' => 'admin']);
            $operator = User::factory()->create(['role' => 'operator']);

            $this->artisan('siremon:send-reminders')->assertSuccessful();
            $this->artisan('siremon:send-reminders')->assertSuccessful();
            $this->assertDatabaseCount('notifications', 2);
            $this->assertDatabaseHas('notifications', [
                'notifiable_type' => User::class,
                'notifiable_id' => $admin->id,
                'type' => QuarterlyReminderNotification::class,
            ]);
            $this->assertDatabaseHas('notifications', [
                'notifiable_type' => User::class,
                'notifiable_id' => $operator->id,
                'type' => QuarterlyReminderNotification::class,
            ]);
            $this->assertDatabaseHas('sub_kegiatans', ['id' => $sub->id]);
        } finally {
            Carbon::setTestNow();
        }
    }

    public function test_scheduled_reminders_exclude_subactivities_without_quarter_target(): void
    {
            Carbon::setTestNow('2026-04-07 08:00:00');
            config(['mail.default' => 'array']);

            try {
                [$withTarget] = $this->createSubActivity(2026, 'Subkegiatan punya target');
                [$withoutTarget] = $this->createSubActivity(2026, 'Subkegiatan tanpa target');
                TargetTriwulan::create(['sub_kegiatan_id' => $withTarget->id, 'triwulan' => 1, 'target' => 10]);
                TargetTriwulan::create(['sub_kegiatan_id' => $withoutTarget->id, 'triwulan' => 1, 'target' => 0]);
                $operator = User::factory()->create(['role' => 'operator']);

                $this->artisan('siremon:send-reminders')->assertSuccessful();
                $notification = $operator->notifications()->firstOrFail();
                $this->assertSame(1, $notification->data['count']);
            } finally {
                Carbon::setTestNow();
    }
        }

    public function test_database_notifications_are_visible_and_can_be_marked_read(): void
    {
        config(['mail.default' => 'array']);
        $admin = User::factory()->create(['role' => 'admin']);
        $dueDate = Carbon::create(2026, 4, 10);
        $admin->notify(new QuarterlyReminderNotification(
            2026,
            1,
            4,
            $dueDate,
            'h-3',
            '2026-1-h-3',
        ));

        $this->actingAs($admin)
            ->get(route('notifications.index'))
            ->assertOk()
            ->assertSee('Pengingat realisasi TW 1')
            ->assertSee('4 subkegiatan belum dilaporkan');

        $notification = $admin->notifications()->firstOrFail();
        $this->post(route('notifications.read', $notification->id))
            ->assertRedirect(route('triwulan.index'));
        $this->assertNotNull($notification->fresh()->read_at);
    }

    public function test_scheduled_backup_failure_is_monitored_and_notifies_admin(): void
    {
        Notification::fake();
        config(['siremon.backup.path' => storage_path('framework/testing/siremon-backups')]);
        $admin = User::factory()->create(['role' => 'admin']);

        $this->artisan('siremon:backup')->assertFailed();

        $run = BackupRun::latest('started_at')->firstOrFail();
        $this->assertSame('failed', $run->status);
        $this->assertNotNull($run->error);
        Notification::assertSentTo($admin, \App\Notifications\BackupStatusNotification::class);

        $this->actingAs($admin)
            ->get(route('import.index'))
            ->assertOk()
            ->assertSee('Pemantauan backup terjadwal')
            ->assertSee('Gagal');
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
                ->assertSee('1 subkegiatan belum menandai realisasi sebagai dilaporkan')
                ->assertSee('Pemeriksaan data');
        } finally {
            Carbon::setTestNow();
        }
    }

    public function test_dashboard_shows_reporting_coverage_and_no_data_for_empty_quarters(): void
    {
        [$reported] = $this->createSubActivity(2024, 'Sub sudah dilaporkan', 100);
        [$unreported] = $this->createSubActivity(2024, 'Sub belum dilaporkan', 100);
        TargetTriwulan::create(['sub_kegiatan_id' => $reported->id, 'triwulan' => 4, 'target' => 3]);
        RealisasiTriwulan::create([
            'sub_kegiatan_id' => $reported->id,
            'triwulan' => 4,
            'realisasi' => 3,
            'reported_at' => now(),
        ]);

        $this->actingAs(User::factory()->create())
            ->get(route('dashboard', ['tahun' => 2024]))
            ->assertOk()
            ->assertSee('100,00%')
            ->assertSee('1 dari 1 target dilaporkan');

        $this->get(route('dashboard', ['tahun' => 2024, 'triwulan' => 1]))
            ->assertOk()
        ->assertSee('Tidak ada target')
            ->assertDontSee('0,00%');
    }

    public function test_dashboard_does_not_show_100_percent_for_empty_quarter_four(): void
    {
        [$sub] = $this->createSubActivity(2024, 'Subkegiatan TW IV belum dilaporkan', 100);
        TargetTriwulan::create(['sub_kegiatan_id' => $sub->id, 'triwulan' => 4, 'target' => 10]);

        $this->actingAs(User::factory()->create())
            ->get(route('dashboard', ['tahun' => 2024, 'triwulan' => 4]))
            ->assertOk()
            ->assertSee('Belum ada data')
            ->assertSee('0 dari 1 target dilaporkan')
            ->assertDontSee('100,00%');
    }

    public function test_program_and_strategic_reports_average_subactivity_capaian(): void
    {
        [$subA] = $this->createSubActivity(2026, 'Subkegiatan capaian 50', 100);
        [$subB] = $this->createSubActivity(2026, 'Subkegiatan capaian 100', 100);
        $subB->update(['kegiatan_id' => $subA->kegiatan_id, 'kode' => 'SK-2026-B']);
        foreach ([$subA, $subB] as $sub) {
            TargetTriwulan::create([
                'sub_kegiatan_id' => $sub->id,
                'triwulan' => 1,
                'target' => 100,
            ]);
        }
        RealisasiTriwulan::create([
            'sub_kegiatan_id' => $subA->id,
            'triwulan' => 1,
            'realisasi' => 50,
            'reported_at' => now(),
        ]);
        RealisasiTriwulan::create([
            'sub_kegiatan_id' => $subB->id,
            'triwulan' => 1,
            'realisasi' => 100,
            'reported_at' => now(),
        ]);

        $this->actingAs(User::factory()->create())
            ->get(route('laporan.program', ['tahun' => 2026]))
            ->assertOk()
            ->assertSee('75,00%');

        $this->get(route('laporan.strategis', ['tahun' => 2026]))
            ->assertOk()
            ->assertSee('75,00%');
    }

    public function test_zero_target_is_not_counted_or_displayed_as_a_percentage(): void
    {
        [$withTarget] = $this->createSubActivity(2024, 'Sub dengan target', 100);
        [$withoutTarget] = $this->createSubActivity(2024, 'Sub tanpa target', 100);

        TargetTriwulan::create(['sub_kegiatan_id' => $withTarget->id, 'triwulan' => 1, 'target' => 100]);
        RealisasiTriwulan::create([
        'sub_kegiatan_id' => $withTarget->id,
        'triwulan' => 1,
        'realisasi' => 50,
        'reported_at' => now(),
        ]);
        TargetTriwulan::create(['sub_kegiatan_id' => $withoutTarget->id, 'triwulan' => 1, 'target' => 0]);
        RealisasiTriwulan::create([
        'sub_kegiatan_id' => $withoutTarget->id,
        'triwulan' => 1,
        'realisasi' => 3,
        'reported_at' => now(),
        ]);

        $this->actingAs(User::factory()->create())
        ->get(route('dashboard', ['tahun' => 2024, 'triwulan' => 1]))
        ->assertOk()
        ->assertSee('50,00%')
        ->assertSee('1 dari 1 target dilaporkan')
        ->assertDontSee('53,00%')
        ->assertDontSee('100,00%');

        $this->get(route('triwulan.index'))
        ->assertOk()
        ->assertSee('Tidak ada target');

        $csv = $this->get(route('laporan.export', ['report' => 'program', 'tahun' => 2024]));
        $csv->assertOk()->assertDownload();
        $this->assertStringContainsString('50,00', $csv->streamedContent());
        $this->assertStringNotContainsString('53,00', $csv->streamedContent());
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
                ->assertSee('Informasi subkegiatan belum lengkap')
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
            ->assertSee('Belum ada subkegiatan untuk diisi')
            ->assertSee('Buka data subkegiatan');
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
