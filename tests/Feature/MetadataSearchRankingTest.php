<?php

namespace Tests\Feature;

use App\Models\ProdusenData;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class MetadataSearchRankingTest extends TestCase
{
    use RefreshDatabase;

    public function test_name_matches_are_ordered_by_search_relevance_before_existing_priorities(): void
    {
        $user = User::factory()->create();
        $producer = ProdusenData::create(['nama_produsen' => 'Produsen Uji']);
        $classificationId = DB::table('klasifikasi')->insertGetId([
            'nama_klasifikasi' => 'Klasifikasi Uji',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $names = [
            'PDRB',
            'PDRB Per Kapita Harga Berlaku',
            'Distribusi PDRB atas Dasar Harga Berlaku',
            'Rasio Kredit Koperasi terhadap PDRB Konstan',
            'Persentase Pengeluaran Rumah Tangga Per Kapita Terhadap PDRB',
        ];

        foreach ($names as $name) {
            DB::table('metadata')->insert([
                'nama' => $name,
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

        $this->actingAs($user)
            ->get(route('metadata.index', ['filter_nama' => 'PDRB']))
            ->assertOk()
            ->assertSeeInOrder([
                'PDRB',
                'PDRB Per Kapita Harga Berlaku',
                'Distribusi PDRB atas Dasar Harga Berlaku',
                'Rasio Kredit Koperasi terhadap PDRB Konstan',
                'Persentase Pengeluaran Rumah Tangga Per Kapita Terhadap PDRB',
            ]);
    }
}
