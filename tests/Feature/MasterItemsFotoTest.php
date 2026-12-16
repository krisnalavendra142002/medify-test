<?php

namespace Tests\Feature;

use App\Models\MasterItem;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class MasterItemsFotoTest extends TestCase
{
    use DatabaseTransactions;

    public function test_create_master_item_with_foto(): void
    {
        Storage::fake('public');

        $file = UploadedFile::fake()->image('obat.jpg', 200, 200);

        $response = $this->post('/master-items/form/new', [
            'nama' => 'FotoTest Item Baru',
            'harga_beli' => 12000,
            'laba' => 15,
            'supplier' => 'Tokopaedi',
            'jenis' => 'Obat',
            'foto' => $file,
        ]);

        $response->assertRedirect('/master-items');

        $item = MasterItem::where('nama', 'FotoTest Item Baru')->first();
        $this->assertNotNull($item);
        $this->assertNotNull($item->foto);
        $this->assertStringStartsWith('master-items/', $item->foto);
        Storage::disk('public')->assertExists($item->foto);

        // Single view menampilkan gambar dan modal preview
        $singleResponse = $this->get('/master-items/view/' . $item->kode);
        $singleResponse->assertStatus(200);
        $singleResponse->assertSee('storage/' . $item->foto);
        $singleResponse->assertSee('id="fotoPreviewModal"', false);
        $singleResponse->assertSee('id="fotoPreviewModalImg"', false);
        $singleResponse->assertSee('btn-preview-foto', false);
        $singleResponse->assertSee('data-bs-toggle="modal"', false);

        // Search JSON mengembalikan field foto
        $searchResponse = $this->get('/master-items/search?kode=' . $item->kode);
        $searchResponse->assertStatus(200);
        $this->assertSame($item->foto, $searchResponse->json('data.0.foto'));
    }

    public function test_edit_master_item_keeps_or_replaces_foto(): void
    {
        Storage::fake('public');

        $oldFile = UploadedFile::fake()->image('lama.png', 100, 100);
        $oldPath = $oldFile->store('master-items', 'public');

        $item = new MasterItem;
        $item->kode = 'F0001';
        $item->nama = 'FotoTest Edit';
        $item->harga_beli = 10000;
        $item->laba = 10;
        $item->supplier = 'Tokopaedi';
        $item->jenis = 'Obat';
        $item->foto = $oldPath;
        $item->save();

        // Edit tanpa upload foto baru -> foto lama tetap ada
        $resKeep = $this->post('/master-items/form/edit/' . $item->id, [
            'nama' => 'FotoTest Edit Updated',
            'harga_beli' => 11000,
            'laba' => 10,
            'supplier' => 'Tokopaedi',
            'jenis' => 'Obat',
        ]);
        $resKeep->assertRedirect('/master-items');
        $item->refresh();
        $this->assertSame($oldPath, $item->foto);
        Storage::disk('public')->assertExists($oldPath);

        // Edit dengan upload foto baru -> foto lama terhapus, foto baru tersimpan
        $newFile = UploadedFile::fake()->image('baru.jpg', 100, 100);
        $resReplace = $this->post('/master-items/form/edit/' . $item->id, [
            'nama' => 'FotoTest Edit Replaced',
            'harga_beli' => 11000,
            'laba' => 10,
            'supplier' => 'Tokopaedi',
            'jenis' => 'Obat',
            'foto' => $newFile,
        ]);
        $resReplace->assertRedirect('/master-items');
        $item->refresh();
        $this->assertNotSame($oldPath, $item->foto);
        Storage::disk('public')->assertMissing($oldPath);
        Storage::disk('public')->assertExists($item->foto);
    }

    public function test_rejects_non_image_upload(): void
    {
        Storage::fake('public');

        $invalidFile = UploadedFile::fake()->create('document.pdf', 100, 'application/pdf');

        $response = $this->post('/master-items/form/new', [
            'nama' => 'FotoTest Invalid',
            'harga_beli' => 10000,
            'laba' => 10,
            'supplier' => 'Tokopaedi',
            'jenis' => 'Obat',
            'foto' => $invalidFile,
        ]);

        $response->assertSessionHasErrors('foto');
        $this->assertNull(MasterItem::where('nama', 'FotoTest Invalid')->first());
    }

    public function test_views_render_foto_field(): void
    {
        $formNew = $this->get('/master-items/form/new');
        $formNew->assertStatus(200);
        $formNew->assertSee('enctype="multipart/form-data"', false);
        $formNew->assertSee('name="foto"', false);

        $index = $this->get('/master-items');
        $index->assertStatus(200);
        $index->assertSee('<th>Foto</th>', false);
        $index->assertSee('id="fotoPreviewModal"', false);
        $index->assertSee('id="fotoPreviewModalImg"', false);
        $index->assertSee('btn-preview-foto', false);
        $index->assertSee('data-bs-toggle="modal"', false);
    }
}
