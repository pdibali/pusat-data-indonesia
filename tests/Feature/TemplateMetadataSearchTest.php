<?php

namespace Tests\Feature;

use App\Models\ProdusenData;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class TemplateMetadataSearchTest extends TestCase
{
    use RefreshDatabase;

    public function test_search_matches_all_terms_even_when_they_are_not_adjacent(): void
    {
        $metadataName = 'Pajak Tidak Langsung di Industri Besar dan Sedang Alat Angkutan Lainnya';
        $metadataIds = $this->createMetadataRecords([$metadataName]);

        $this->getJson(route('template.search_metadata', ['q' => 'pajak alat angkutan lainnya']))
            ->assertOk()
            ->assertJsonCount(1)
            ->assertJsonPath('0.metadata_id', $metadataIds[$metadataName])
            ->assertJsonPath('0.nama', $metadataName);
    }

    public function test_search_returns_non_prefix_matches_after_prefix_matches(): void
    {
        $names = [
            'PDRB Per Kapita Harga Berlaku',
            'Distribusi PDRB Atas Dasar Harga Berlaku',
            'Rasio Kredit Koperasi terhadap PDRB Konstan',
        ];
        $this->createMetadataRecords($names);

        $this->getJson(route('template.search_metadata', ['q' => 'pdrb']))
            ->assertOk()
            ->assertJsonCount(3)
            ->assertJsonPath('0.nama', $names[0])
            ->assertJsonPath('1.nama', $names[1])
            ->assertJsonPath('2.nama', $names[2]);
    }

    private function createMetadataRecords(array $names): array
    {
        $user = User::factory()->create();
        $producer = ProdusenData::create(['nama_produsen' => 'Produsen Uji']);
        $classificationId = DB::table('klasifikasi')->insertGetId([
            'nama_klasifikasi' => 'Klasifikasi Uji',
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        $metadataIds = [];

        foreach ($names as $name) {
            $metadataIds[$name] = DB::table('metadata')->insertGetId([
                'nama' => $name,
                'konsep' => 'Konsep',
                'definisi' => 'Definisi',
                'klasifikasi_id' => $classificationId,
                'metodologi' => 'Metodologi',
                'penjelasan_metodologi' => 'Penjelasan',
                'tipe_data' => 'Angka',
                'satuan_data' => 'Ribu Rp',
                'tahun_mulai_data' => '2025',
                'frekuensi_penerbitan' => 'tahunan',
                'sumber_metadata_pertama' => $producer->produsen_id,
                'tag' => 'Uji',
                'date_inputed' => now(),
                'user_id' => $user->user_id,
                'status' => 2,
            ]);
        }

        return $metadataIds;
    }
}
