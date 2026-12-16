<?php

namespace Tests\Feature;

use App\Models\KategoriItem;
use App\Models\MasterItem;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

class KategoriItemsTest extends TestCase
{
    use DatabaseTransactions;

    public function test_kategori_crud_and_search_filters(): void
    {
        // Create
        $resCreate = $this->post('/kategori-items/form/new', [
            'kode' => 'KAT-001',
            'nama' => 'Antibiotik',
        ]);
        $resCreate->assertRedirect('/kategori-items');

        $this->post('/kategori-items/form/new', [
            'kode' => 'KAT-002',
            'nama' => 'Vitamin',
        ])->assertRedirect('/kategori-items');

        $kat1 = KategoriItem::where('kode', 'KAT-001')->first();
        $this->assertNotNull($kat1);
        $this->assertSame('Antibiotik', $kat1->nama);

        // Filter by kode
        $resKode = $this->get('/kategori-items/search?kode=KAT-001&nama=');
        $resKode->assertStatus(200);
        $this->assertSame(['KAT-001'], collect($resKode->json('data'))->pluck('kode')->all());

        // Filter by nama
        $resNama = $this->get('/kategori-items/search?kode=&nama=Vit');
        $resNama->assertStatus(200);
        $this->assertSame(['KAT-002'], collect($resNama->json('data'))->pluck('kode')->all());

        // Edit
        $resEdit = $this->post('/kategori-items/form/edit/' . $kat1->id, [
            'kode' => 'KAT-001A',
            'nama' => 'Antibiotik Keras',
        ]);
        $resEdit->assertRedirect('/kategori-items');
        $kat1->refresh();
        $this->assertSame('KAT-001A', $kat1->kode);
        $this->assertSame('Antibiotik Keras', $kat1->nama);

        // Delete
        $resDelete = $this->get('/kategori-items/delete/' . $kat1->id);
        $resDelete->assertRedirect('/kategori-items');
        $this->assertSoftDeleted('kategori_items', ['id' => $kat1->id]);
    }

    public function test_many_to_many_kategori_on_master_item_and_single_views(): void
    {
        $katA = new KategoriItem;
        $katA->kode = 'KT-A';
        $katA->nama = 'Kategori Alpha';
        $katA->save();

        $katB = new KategoriItem;
        $katB->kode = 'KT-B';
        $katB->nama = 'Kategori Beta';
        $katB->save();

        // Create MasterItem dengan 2 kategori
        $resCreateItem = $this->post('/master-items/form/new', [
            'nama' => 'Amoxicillin Test',
            'harga_beli' => 25000,
            'laba' => 20,
            'supplier' => 'Tokopaedi',
            'jenis' => 'Obat',
            'kategori_ids' => [$katA->id, $katB->id],
        ]);
        $resCreateItem->assertRedirect('/master-items');

        $item = MasterItem::with('kategoriItems')->where('nama', 'Amoxicillin Test')->first();
        $this->assertNotNull($item);
        $this->assertEqualsCanonicalizing([$katA->id, $katB->id], $item->kategoriItems->pluck('id')->all());

        // Single view kategori menampilkan nama, kode, dan list master item terkait
        $singleKat = $this->get('/kategori-items/view/' . $katA->kode);
        $singleKat->assertStatus(200);
        $singleKat->assertSee('KT-A');
        $singleKat->assertSee('Kategori Alpha');
        $singleKat->assertSee('Amoxicillin Test');
        $singleKat->assertSee($item->kode);

        // Single view master item menampilkan kategori
        $singleItem = $this->get('/master-items/view/' . $item->kode);
        $singleItem->assertStatus(200);
        $singleItem->assertSee('Kategori Alpha');
        $singleItem->assertSee('Kategori Beta');

        // Search master items JSON menyertakan kategori_items
        $searchItem = $this->get('/master-items/search?kode=' . $item->kode);
        $searchItem->assertStatus(200);
        $this->assertCount(2, $searchItem->json('data.0.kategori_items'));

        // Edit master item mengubah kategori menjadi hanya katB
        $this->post('/master-items/form/edit/' . $item->id, [
            'nama' => 'Amoxicillin Test',
            'harga_beli' => 25000,
            'laba' => 20,
            'supplier' => 'Tokopaedi',
            'jenis' => 'Obat',
            'kategori_ids' => [$katB->id],
        ])->assertRedirect('/master-items');

        $item->refresh();
        $this->assertSame([$katB->id], $item->kategoriItems->pluck('id')->all());

        $singleKatAfter = $this->get('/kategori-items/view/' . $katA->kode);
        $singleKatAfter->assertDontSee('Amoxicillin Test');
    }

    public function test_navbar_has_master_items_and_kategori_items_links(): void
    {
        $resMaster = $this->get('/master-items');
        $resMaster->assertStatus(200);
        $resMaster->assertSee('href="' . url('/master-items') . '"', false);
        $resMaster->assertSee('href="' . url('/kategori-items') . '"', false);
        $resMaster->assertSee('<th>Kategori</th>', false);

        $resKategori = $this->get('/kategori-items');
        $resKategori->assertStatus(200);
        $resKategori->assertSee('href="' . url('/master-items') . '"', false);
        $resKategori->assertSee('href="' . url('/kategori-items') . '"', false);
    }

    public function test_kategori_single_pdf_download(): void
    {
        $kat = new KategoriItem;
        $kat->kode = 'PDF-01';
        $kat->nama = 'Alat Kesehatan';
        $kat->save();

        $item = new MasterItem;
        $item->kode = 'P0001';
        $item->nama = 'Termometer Digital';
        $item->harga_beli = 50000;
        $item->laba = 20;
        $item->supplier = 'Tokopaedi';
        $item->jenis = 'Alkes';
        $item->save();
        $kat->masterItems()->attach($item->id);

        // Single view memiliki tombol Download PDF
        $singleRes = $this->get('/kategori-items/view/' . $kat->kode);
        $singleRes->assertStatus(200);
        $singleRes->assertSee(url('/kategori-items/print/' . $kat->kode), false);

        // Endpoint PDF mengembalikan file PDF valid
        $pdfRes = $this->get('/kategori-items/print/' . $kat->kode);
        $pdfRes->assertStatus(200);
        $pdfRes->assertHeader('content-type', 'application/pdf');
        $this->assertStringContainsString('attachment;', (string) $pdfRes->headers->get('content-disposition'));
        $this->assertStringContainsString('kategori-PDF-01.pdf', (string) $pdfRes->headers->get('content-disposition'));
        $this->assertStringStartsWith('%PDF-', $pdfRes->getContent());

        // Template PDF memuat kode, nama, tabel item, dan footer waktu cetak
        $kat->load('masterItems');
        $html = view('kategori_items.single.pdf', [
            'data' => $kat,
            'printedAt' => '16-12-2026 12:20:00 WIB',
        ])->render();

        $this->assertStringContainsString('PDF-01', $html);
        $this->assertStringContainsString('Alat Kesehatan', $html);
        $this->assertStringContainsString('Termometer Digital', $html);
        $this->assertStringContainsString('<table class="items-table">', $html);
        $this->assertStringContainsString('<footer>', $html);
        $this->assertStringContainsString('Dicetak pada: 16-12-2026 12:20:00 WIB', $html);
    }
}
