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
        $user = User::factory()->create();
        $producer = ProdusenData::create(['nama_produsen' => 'Produsen Uji']);
        $classificationId = DB::table('klasifikasi')->insertGetId([
            'nama_klasifikasi' => 'Klasifikasi Uji',
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        $metadataName = 'Pajak Tidak Langsung di Industri Besar dan Sedang Alat Angkutan Lainnya';
        $metadataId = DB::table('metadata')->insertGetId([
            'nama' => $metadataName,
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

        $this->getJson(route('template.search_metadata', ['q' => 'pajak alat angkutan lainnya']))
            ->assertOk()
            ->assertJsonCount(1)
            ->assertJsonPath('0.metadata_id', $metadataId)
            ->assertJsonPath('0.nama', $metadataName);
    }
}
