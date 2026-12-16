<?php

namespace Tests\Feature;

use App\Models\MasterItem;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

class MasterItemsSearchTest extends TestCase
{
    use DatabaseTransactions;

    private function createItem(string $kode, string $nama, int $hargaBeli): MasterItem
    {
        $item = new MasterItem;
        $item->kode = $kode;
        $item->nama = $nama;
        $item->harga_beli = $hargaBeli;
        $item->laba = 10;
        $item->supplier = 'Tokopaedi';
        $item->jenis = 'Obat';
        $item->save();

        return $item;
    }

    public function test_search_filter_harga_min_and_harga_max(): void
    {
        $prefix = 'FilterTest_';
        $this->createItem('T0001', $prefix . 'Gratis', 0);
        $this->createItem('T0002', $prefix . 'Murah', 5000);
        $this->createItem('T0003', $prefix . 'Sedang', 15000);
        $this->createItem('T0004', $prefix . 'Mahal', 50000);

        // Hanya harga min
        $resMinOnly = $this->get('/master-items/search?nama=' . $prefix . '&hargamin=15000&hargamax=');
        $resMinOnly->assertStatus(200);
        $kodesMinOnly = collect($resMinOnly->json('data'))->pluck('kode')->all();
        $this->assertSame(['T0003', 'T0004'], $kodesMinOnly);

        // Hanya harga max
        $resMaxOnly = $this->get('/master-items/search?nama=' . $prefix . '&hargamin=&hargamax=15000');
        $resMaxOnly->assertStatus(200);
        $kodesMaxOnly = collect($resMaxOnly->json('data'))->pluck('kode')->all();
        $this->assertSame(['T0001', 'T0002', 'T0003'], $kodesMaxOnly);

        // Harga min dan harga max bersamaan
        $resBoth = $this->get('/master-items/search?nama=' . $prefix . '&hargamin=5000&hargamax=15000');
        $resBoth->assertStatus(200);
        $kodesBoth = collect($resBoth->json('data'))->pluck('kode')->all();
        $this->assertSame(['T0002', 'T0003'], $kodesBoth);

        // Harga min = 0 dan harga max = 5000
        $resZeroMin = $this->get('/master-items/search?nama=' . $prefix . '&hargamin=0&hargamax=5000');
        $resZeroMin->assertStatus(200);
        $kodesZeroMin = collect($resZeroMin->json('data'))->pluck('kode')->all();
        $this->assertSame(['T0001', 'T0002'], $kodesZeroMin);

        // Harga max = 0
        $resZeroMax = $this->get('/master-items/search?nama=' . $prefix . '&hargamin=&hargamax=0');
        $resZeroMax->assertStatus(200);
        $kodesZeroMax = collect($resZeroMax->json('data'))->pluck('kode')->all();
        $this->assertSame(['T0001'], $kodesZeroMax);

        // Tanpa filter harga
        $resNoPrice = $this->get('/master-items/search?nama=' . $prefix . '&hargamin=&hargamax=');
        $resNoPrice->assertStatus(200);
        $kodesNoPrice = collect($resNoPrice->json('data'))->pluck('kode')->all();
        $this->assertSame(['T0001', 'T0002', 'T0003', 'T0004'], $kodesNoPrice);

        // Min > Max mengembalikan kosong
        $resInvalidRange = $this->get('/master-items/search?nama=' . $prefix . '&hargamin=30000&hargamax=10000');
        $resInvalidRange->assertStatus(200);
        $this->assertSame([], $resInvalidRange->json('data'));
    }
}
