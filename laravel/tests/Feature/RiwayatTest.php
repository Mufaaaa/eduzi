<?php

namespace Tests\Feature;

use Tests\TestCase;
use App\Models\User;
use App\Models\DataAnak;
use App\Models\HasilKalkulator;
use Illuminate\Foundation\Testing\RefreshDatabase;

class RiwayatTest extends TestCase
{
    use RefreshDatabase;

    /**
     * Pengujian halaman riwayat dapat diakses.
     */
    public function test_riwayat_page_can_be_accessed()
    {
        $user = User::factory()->create();

        $dataAnak = DataAnak::factory()->create([
            'id_user' => $user->id,
        ]);

        HasilKalkulator::factory()->create([
            'id_anak' => $dataAnak->id,
        ]);

        $response = $this->actingAs($user)
            ->get('/riwayat');

        $response->assertStatus(200);
        $response->assertViewIs('riwayat');
        $response->assertViewHas('riwayat');
    }

    /**
     * Pengujian filter riwayat berdasarkan nama anak.
     */
    public function test_riwayat_can_be_filtered_by_child_name()
    {
        $user = User::factory()->create();

        $anak1 = DataAnak::factory()->create([
            'id_user' => $user->id,
            'nama_anak' => 'Andi',
        ]);

        $anak2 = DataAnak::factory()->create([
            'id_user' => $user->id,
            'nama_anak' => 'Budi',
        ]);

        $hasil1 = HasilKalkulator::factory()->create([
            'id_anak' => $anak1->id,
        ]);

        $hasil2 = HasilKalkulator::factory()->create([
            'id_anak' => $anak2->id,
        ]);

        $response = $this->actingAs($user)
            ->get('/riwayat?nama_anak=Andi');

        $response->assertStatus(200);
        $response->assertViewHas('riwayat', function ($riwayat) use ($hasil1, $hasil2) {
            return $riwayat->contains('id', $hasil1->id)
                && !$riwayat->contains('id', $hasil2->id);
        });
    }

    /**
     * Pengujian filter riwayat berdasarkan tanggal.
     */
    public function test_riwayat_can_be_filtered_by_date()
    {
        $user = User::factory()->create();

        $dataAnak = DataAnak::factory()->create([
            'id_user' => $user->id,
        ]);

        $tanggalFilter = now()->toDateString();

        $hasil1 = HasilKalkulator::factory()->create([
            'id_anak' => $dataAnak->id,
            'created_at' => $tanggalFilter . ' 10:00:00',
        ]);

        $hasil2 = HasilKalkulator::factory()->create([
            'id_anak' => $dataAnak->id,
            'created_at' => now()->subDays(2),
        ]);

        $response = $this->actingAs($user)
            ->get('/riwayat?tanggal=' . $tanggalFilter);

        $response->assertStatus(200);

        $response->assertViewHas('riwayat', function ($riwayat) use ($hasil1, $hasil2) {
            return $riwayat->contains('id', $hasil1->id)
                && !$riwayat->contains('id', $hasil2->id);
        });
    }

    /**
     * Pengujian export riwayat ke PDF.
     */
    public function test_riwayat_can_be_exported_to_pdf()
    {
        $user = User::factory()->create();

        $dataAnak = DataAnak::factory()->create([
            'id_user' => $user->id,
            'nama_anak' => 'Andi',
        ]);

        HasilKalkulator::factory()->create([
            'id_anak' => $dataAnak->id,
        ]);

        $response = $this->actingAs($user)
            ->get('/riwayat/export/pdf');

        $response->assertStatus(200);

        $response->assertHeader(
            'content-type',
            'application/pdf'
        );

        $response->assertDownload('Riwayat_Gizi_' . now()->format('Y-m-d') . '.pdf');
    }

    /**
     * Pengujian export PDF dengan filter nama anak dan tanggal.
     */
    public function test_riwayat_pdf_can_be_exported_with_filters()
    {
        $user = User::factory()->create();

        $dataAnak = DataAnak::factory()->create([
            'id_user' => $user->id,
            'nama_anak' => 'Andi',
        ]);

        HasilKalkulator::factory()->create([
            'id_anak' => $dataAnak->id,
        ]);

        $tanggal = now()->toDateString();

        $response = $this->actingAs($user)
            ->get('/riwayat/export/pdf?nama_anak=Andi&tanggal=' . $tanggal);

        $response->assertStatus(200);

        $response->assertHeader(
            'content-type',
            'application/pdf'
        );

        $response->assertDownload(
            'Riwayat_Gizi_Andi_' . $tanggal . '.pdf'
        );
    }
}
