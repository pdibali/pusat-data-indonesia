<?php

namespace Tests\Feature;

use App\Models\ProdusenData;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class MetadataLongNameUpdateTest extends TestCase
{
    use RefreshDatabase;

    public function test_metadata_name_and_alias_longer_than_100_characters_can_be_updated(): void
    {
        $user = User::factory()->create();
        $producer = ProdusenData::create(['nama_produsen' => 'Produsen Uji']);
        $classificationId = DB::table('klasifikasi')->insertGetId([
            'nama_klasifikasi' => 'Klasifikasi Uji',
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        $metadataId = DB::table('metadata')->insertGetId([
            'nama' => 'Nama Metadata Lama',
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
        $longName = 'Laju Implisit PDRB Pada Lapangan Usaha Administrasi dan Pemerintahan, Pertahanan dan Jaminan Sosial Wajib yang memiliki nama metadata lebih dari seratus karakter';
        $longAlias = 'Alias panjang untuk metadata PDRB yang melebihi batas seratus karakter agar dapat disimpan dengan benar';

        $this->actingAs($user)
            ->put(route('metadata.update', $metadataId), [
                'nama' => $longName,
                'alias' => $longAlias,
                'konsep' => 'Konsep',
                'definisi' => 'Definisi',
                'klasifikasi_id' => $classificationId,
                'metodologi' => 'Metodologi',
                'penjelasan_metodologi' => 'Penjelasan',
                'tipe_data' => 'Angka',
                'satuan_data' => 'Persen',
                'tahun_mulai_data' => '2025',
                'frekuensi_penerbitan' => 'tahunan',
                'flag_desimal' => 0,
                'tag' => 'PDRB',
                'produsen_id' => $producer->produsen_id,
                'tipe_group' => 0,
            ])
            ->assertRedirect(route('metadata.detail', $metadataId));

        $this->assertDatabaseHas('metadata', [
            'metadata_id' => $metadataId,
            'nama' => $longName,
            'alias' => $longAlias,
        ]);
    }
}
