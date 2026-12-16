<?php

namespace Tests\Feature;

use App\Imports\WaterBalanceImport;
use App\Mail\DailyWaterBalanceAlert;
use App\Models\DailyWaterBalance;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class DailyWaterBalanceImportSafetyTest extends TestCase
{
    use RefreshDatabase;

    public function test_duplicate_daily_record_is_updated_in_place_instead_of_created_twice(): void
    {
        $importer = new WaterBalanceImport;
        $importer->collection(new Collection([
            new Collection([
                'pg' => 'PG 01',
                'lokasi' => 'Lokasi A',
                'tanggal' => '2026-09-01',
                'rainfall_mm' => 12.5,
                'irigasi_mm' => 40,
                'evapotranspirasi_mm' => 25,
            ]),
        ]));
        $importer->collection(new Collection([
            new Collection([
                'pg' => 'PG 01',
                'lokasi' => 'Lokasi A',
                'tanggal' => '2026-09-01',
                'rainfall_mm' => 20,
                'irigasi_mm' => 45,
                'evapotranspirasi_mm' => 30,
            ]),
        ]));

        $this->assertDatabaseCount('daily_water_balances', 1);
        $this->assertDatabaseHas('daily_water_balances', [
            'pg' => '01',
            'lokasi' => 'A',
            'tanggal' => '2026-09-01',
            'rainfall_mm' => '20.00',
        ]);
    }

    public function test_import_preserves_existing_dates_missing_from_the_uploaded_file(): void
    {
        DailyWaterBalance::create([
            'pg' => '01',
            'lokasi' => 'A',
            'tanggal' => '2026-08-01',
            'rainfall_mm' => 0,
            'irigasi_mm' => 0,
            'evapotranspirasi_mm' => 5,
            'water_balance_mm' => 100,
            'status_zone' => 'FC - MAD 50%',
        ]);

        $importer = new WaterBalanceImport;
        $importer->collection(new Collection([
            new Collection([
                'pg' => 'PG 01',
                'lokasi' => 'Lokasi A',
                'tanggal' => '2026-09-01',
                'rainfall_mm' => 0,
                'irigasi_mm' => 0,
                'evapotranspirasi_mm' => 5,
            ]),
        ]));

        $this->assertSame(1, $importer->getSummary()['created']);
        $this->assertDatabaseHas('daily_water_balances', [
            'pg' => '01',
            'lokasi' => 'A',
            'tanggal' => '2026-09-01',
        ]);
        $this->assertDatabaseHas('daily_water_balances', [
            'pg' => '01',
            'lokasi' => 'A',
            'tanggal' => '2026-08-01',
        ]);
        $this->assertDatabaseCount('daily_water_balances', 2);
    }

    public function test_import_normalizes_legacy_pg_prefix_before_adding_new_dates(): void
    {
        DailyWaterBalance::create([
            'pg' => 'PG 3',
            'lokasi' => '514D',
            'tanggal' => '2026-08-31',
            'rainfall_mm' => 0,
            'irigasi_mm' => 0,
            'evapotranspirasi_mm' => 5,
            'water_balance_mm' => 100,
            'status_zone' => 'FC - MAD 50%',
        ]);

        $importer = new WaterBalanceImport;
        $importer->collection(new Collection([
            new Collection([
                'pg' => '3',
                'lokasi' => '514D',
                'tanggal' => '2026-09-01',
                'rainfall_mm' => 0,
                'irigasi_mm' => 0,
                'evapotranspirasi_mm' => 5,
            ]),
        ]));

        $this->assertDatabaseCount('daily_water_balances', 2);
        $this->assertDatabaseHas('daily_water_balances', [
            'pg' => '3',
            'lokasi' => '514D',
            'tanggal' => '2026-08-31',
        ]);
        $this->assertDatabaseHas('daily_water_balances', [
            'pg' => '3',
            'lokasi' => '514D',
            'tanggal' => '2026-09-01',
        ]);
    }

    public function test_import_accepts_supported_aliases_for_required_columns(): void
    {
        $importer = new WaterBalanceImport;
        $importer->collection(new Collection([
            new Collection([
                'pabrik_gula' => 'PG 01',
                'lokasi' => 'Lokasi A',
                'tgl' => '2026-09-02',
                'curah_hujan' => 5,
                'siram' => 10,
                'et' => 3,
            ]),
        ]));

        $this->assertSame(1, $importer->getSummary()['created']);
        $this->assertDatabaseHas('daily_water_balances', [
            'pg' => '01',
            'lokasi' => 'A',
            'tanggal' => '2026-09-02',
            'rainfall_mm' => '5.00',
            'irigasi_mm' => '10.00',
            'evapotranspirasi_mm' => '3.00',
        ]);
    }

    public function test_water_balance_includes_effective_irrigation_as_water_input(): void
    {
        $importer = new WaterBalanceImport;
        $importer->collection(new Collection([
            new Collection([
                'pg' => '01',
                'lokasi' => 'A',
                'tanggal' => '2026-09-01',
                'rainfall_mm' => 12,
                'irigasi_mm' => 40,
                'luas_siram_rencana_ha' => 20,
                'luas_siram_real_ha' => 5,
                'evapotranspirasi_mm' => 25,
            ]),
            new Collection([
                'pg' => '01',
                'lokasi' => 'A',
                'tanggal' => '2026-09-02',
                'rainfall_mm' => 0,
                'irigasi_mm' => 20,
                'luas_siram_rencana_ha' => 20,
                'luas_siram_real_ha' => 5,
                'evapotranspirasi_mm' => 10,
            ]),
        ]));

        $this->assertDatabaseHas('daily_water_balances', [
            'pg' => '01',
            'lokasi' => 'A',
            'tanggal' => '2026-09-01',
            'irigasi_mm' => '40.00',
            'irigasi_efektif_mm' => '10.00',
            'water_balance_mm' => '102.00',
        ]);
        $this->assertDatabaseHas('daily_water_balances', [
            'pg' => '01',
            'lokasi' => 'A',
            'tanggal' => '2026-09-02',
            'irigasi_mm' => '20.00',
            'irigasi_efektif_mm' => '5.00',
            'water_balance_mm' => '97.00',
        ]);
    }

    public function test_import_saves_location_status_and_preserves_it_when_later_file_omits_it(): void
    {
        $importer = new WaterBalanceImport;
        $importer->collection(new Collection([
            new Collection([
                'pg' => 'PG 01',
                'lokasi' => 'Lokasi A',
                'tanggal' => '2026-09-02',
                'rainfall_mm' => 5,
                'irigasi_mm' => 10,
                'evapotranspirasi_mm' => 3,
                'Status Lokasi' => ' nsfc ',
            ]),
        ]));
        $importer->collection(new Collection([
            new Collection([
                'pg' => 'PG 01',
                'lokasi' => 'Lokasi A',
                'tanggal' => '2026-09-02',
                'rainfall_mm' => 5,
                'irigasi_mm' => 10,
                'evapotranspirasi_mm' => 3,
            ]),
        ]));

        $this->assertDatabaseHas('daily_water_balances', [
            'pg' => '01',
            'lokasi' => 'A',
            'tanggal' => '2026-09-02',
            'status_lokasi' => 'NSFC',
        ]);
    }

    public function test_status_only_import_updates_all_dates_for_matching_location(): void
    {
        foreach ([
            ['tanggal' => '2026-09-01', 'rainfall' => 12],
            ['tanggal' => '2026-09-02', 'rainfall' => 18],
        ] as $record) {
            DailyWaterBalance::create([
                'pg' => '01',
                'lokasi' => 'A',
                'tanggal' => $record['tanggal'],
                'rainfall_mm' => $record['rainfall'],
                'water_balance_mm' => 90,
                'status_zone' => 'FC - MAD 50%',
            ]);
        }
        DailyWaterBalance::create([
            'pg' => '01',
            'lokasi' => 'B',
            'tanggal' => '2026-09-01',
            'rainfall_mm' => 7,
            'water_balance_mm' => 85,
            'status_zone' => 'FC - MAD 50%',
        ]);

        $importer = new WaterBalanceImport;
        $importer->collection(new Collection([
            new Collection([
                'Lokasi' => 'Lokasi A',
                'Status Lokasi' => 'nsfc',
            ]),
        ]));

        $this->assertDatabaseHas('daily_water_balances', [
            'lokasi' => 'A',
            'tanggal' => '2026-09-01',
            'status_lokasi' => 'NSFC',
            'rainfall_mm' => '12.00',
        ]);
        $this->assertDatabaseHas('daily_water_balances', [
            'lokasi' => 'A',
            'tanggal' => '2026-09-02',
            'status_lokasi' => 'NSFC',
            'rainfall_mm' => '18.00',
        ]);
        $this->assertDatabaseHas('daily_water_balances', [
            'lokasi' => 'B',
            'tanggal' => '2026-09-01',
            'status_lokasi' => null,
            'rainfall_mm' => '7.00',
        ]);
        $this->assertSame(2, $importer->getSummary()['updated']);
        $this->assertSame(0, $importer->getSummary()['skipped']);
    }

    public function test_status_only_import_accepts_english_location_headers(): void
    {
        DailyWaterBalance::create([
            'pg' => '3',
            'lokasi' => '519E2',
            'tanggal' => '2026-09-01',
            'water_balance_mm' => 90,
            'status_zone' => 'FC - MAD 50%',
        ]);

        $importer = new WaterBalanceImport;
        $importer->collection(new Collection([
            new Collection([
                'Location' => '519E2',
                'Status Location' => 'nsfc',
            ]),
        ]));

        $this->assertDatabaseHas('daily_water_balances', [
            'pg' => '3',
            'lokasi' => '519E2',
            'tanggal' => '2026-09-01',
            'status_lokasi' => 'NSFC',
        ]);
        $this->assertSame(1, $importer->getSummary()['updated']);
        $this->assertSame(0, $importer->getSummary()['skipped']);
    }

    public function test_partial_daily_import_updates_only_matching_location_and_date_fields(): void
    {
        DailyWaterBalance::create([
            'pg' => '01',
            'lokasi' => 'A',
            'tanggal' => '2026-09-01',
            'rainfall_mm' => 12,
            'irigasi_mm' => 10,
            'water_balance_mm' => 90,
            'status_zone' => 'FC - MAD 50%',
        ]);
        DailyWaterBalance::create([
            'pg' => '01',
            'lokasi' => 'A',
            'tanggal' => '2026-09-02',
            'rainfall_mm' => 18,
            'irigasi_mm' => 15,
            'water_balance_mm' => 85,
            'status_zone' => 'FC - MAD 50%',
        ]);

        $importer = new WaterBalanceImport;
        $importer->collection(new Collection([
            new Collection([
                'Lokasi' => 'A',
                'Tanggal' => '2026-09-01',
                'Rainfall (mm)' => 20,
            ]),
        ]));

        $this->assertDatabaseHas('daily_water_balances', [
            'lokasi' => 'A',
            'tanggal' => '2026-09-01',
            'rainfall_mm' => '20.00',
            'irigasi_mm' => '10.00',
            'water_balance_mm' => '90.00',
        ]);
        $this->assertDatabaseHas('daily_water_balances', [
            'lokasi' => 'A',
            'tanggal' => '2026-09-02',
            'rainfall_mm' => '18.00',
            'irigasi_mm' => '15.00',
        ]);
        $this->assertSame(1, $importer->getSummary()['updated']);
        $this->assertSame(0, $importer->getSummary()['created']);
    }

    public function test_partial_daily_import_requires_a_date_when_daily_fields_are_uploaded(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('requires both Lokasi and Tanggal');

        $importer = new WaterBalanceImport;
        $importer->collection(new Collection([
            new Collection([
                'Lokasi' => 'A',
                'Rainfall (mm)' => 20,
            ]),
        ]));
    }

    public function test_daily_alert_is_sent_when_a_location_exceeds_the_wp_threshold(): void
    {
        Mail::fake();
        config(['water-balance.alert_recipients' => ['ops@example.com']]);

        foreach (range(1, 5) as $day) {
            DailyWaterBalance::create([
                'pg' => '01',
                'wilayah' => 'Wilayah A',
                'lokasi' => 'Lokasi A',
                'tanggal' => sprintf('2026-09-%02d', $day),
                'rainfall_mm' => 0,
                'irigasi_mm' => 0,
                'evapotranspirasi_mm' => 5,
                'water_balance_mm' => 54,
                'status_zone' => $day <= 2 ? 'At WP' : 'MAD 50% - WP',
            ]);
        }

        $this->artisan('app:send-daily-water-balance-alert')
            ->assertSuccessful();

        Mail::assertSent(DailyWaterBalanceAlert::class, function (DailyWaterBalanceAlert $mail): bool {
            return $mail->hasTo('ops@example.com')
                && $mail->alerts[0]['persentase_wp'] === 40.0;
        });
    }
}
