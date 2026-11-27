<?php

namespace Tests\Feature;

use App\Models\ProdusenData;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class TemplateKlasifikasiPreviewTest extends TestCase
{
    use RefreshDatabase;

    public function test_classification_preview_batches_location_checks_and_preserves_global_metadata(): void
    {
        $user = User::factory()->create();
        $producer = ProdusenData::create(['nama_produsen' => 'Produsen Uji']);
        $classificationId = DB::table('klasifikasi')->insertGetId([
            'nama_klasifikasi' => 'Klasifikasi Uji',
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        $provinceId = 5100000000;
        $districtId = 5103000000;
        DB::table('location')->insert([
            ['location_id' => $provinceId, 'nama_wilayah' => 'Provinsi Uji'],
            ['location_id' => $districtId, 'nama_wilayah' => 'Kabupaten Uji'],
        ]);
        $timeId = DB::table('time')->insertGetId([
            'decade' => 0,
            'year' => 2025,
            'semester' => 0,
            'quarter' => 0,
            'month' => 0,
        ]);
        $referenceId = DB::table('rujukan')->insertGetId([
            'nama_rujukan' => 'Rujukan Uji',
            'produsen_id' => $producer->produsen_id,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $metadataIds = [];
        for ($number = 1; $number <= 10; $number++) {
            $metadataIds[] = DB::table('metadata')->insertGetId([
                'nama' => sprintf('Metadata Uji %02d', $number),
                'konsep' => 'Konsep',
                'definisi' => 'Definisi',
                'klasifikasi_id' => $classificationId,
                'metodologi' => 'Metodologi',
                'penjelasan_metodologi' => 'Penjelasan',
                'tipe_data' => 'Angka',
                'satuan_data' => 'Persen',
                'tahun_mulai_data' => '2025',
                'frekuensi_penerbitan' => 'tahunan',
                'sumber_metadata_pertama' => $producer->produsen_id,
                'tag' => 'Uji',
                'date_inputed' => now(),
                'user_id' => $user->user_id,
                'status' => 2,
            ]);
        }

        DB::table('metadata')->insert([
            'nama' => 'Metadata Tanpa Data',
            'konsep' => 'Konsep',
            'definisi' => 'Definisi',
            'klasifikasi_id' => $classificationId,
            'metodologi' => 'Metodologi',
            'penjelasan_metodologi' => 'Penjelasan',
            'tipe_data' => 'Angka',
            'satuan_data' => 'Persen',
            'tahun_mulai_data' => '2025',
            'frekuensi_penerbitan' => 'tahunan',
            'sumber_metadata_pertama' => $producer->produsen_id,
            'tag' => 'Uji',
            'date_inputed' => now(),
            'user_id' => $user->user_id,
            'status' => 2,
        ]);

        $dataRows = [];
        foreach ($metadataIds as $index => $metadataId) {
            $dataRows[] = [
                'user_id' => $user->user_id,
                'metadata_id' => $metadataId,
                'location_id' => $provinceId,
                'rujukan_id' => $referenceId,
                'time_id' => $timeId,
                'number_value' => 100,
                'status' => 1,
                'date_inputed' => now(),
                'produsen_id' => $producer->produsen_id,
            ];

            if ($index === 0) {
                $dataRows[] = [
                    'user_id' => $user->user_id,
                    'metadata_id' => $metadataId,
                    'location_id' => $districtId,
                    'rujukan_id' => $referenceId,
                    'time_id' => $timeId,
                    'number_value' => 100,
                    'status' => 1,
                    'date_inputed' => now(),
                    'produsen_id' => $producer->produsen_id,
                ];
            }
        }
        DB::table('data')->insert($dataRows);

        $connection = DB::connection();
        $connection->flushQueryLog();
        $connection->enableQueryLog();

        try {
            $locationResponse = $this->postJson(route('template.fetch_klasifikasi'), [
                'klasifikasi' => 'Klasifikasi Uji',
                'location_ids' => [$provinceId],
            ]);
            $queryCount = count($connection->getQueryLog());
        } finally {
            $connection->disableQueryLog();
        }

        $locationResponse->assertOk()
            ->assertJsonCount(10, 'rows')
            ->assertJsonPath('rows.0.has_children', true)
            ->assertJsonPath('rows.1.has_children', false);
        $this->assertLessThan(12, $queryCount);

        $this->postJson(route('template.fetch_klasifikasi'), [
            'klasifikasi' => 'Klasifikasi Uji',
            'location_ids' => [$provinceId],
            'frekuensi' => 'tahunan',
            'period_from' => 2026,
            'period_to' => 2026,
        ])->assertOk()
            ->assertJsonCount(0, 'rows');

        $this->postJson(route('template.fetch_klasifikasi'), [
            'klasifikasi' => 'Klasifikasi Uji',
        ])->assertOk()
            ->assertJsonCount(11, 'rows')
            ->assertJsonFragment(['nama' => 'Metadata Tanpa Data']);
    }
}
