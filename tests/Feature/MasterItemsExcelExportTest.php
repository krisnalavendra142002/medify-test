<?php

namespace Tests\Feature;

use App\Models\KategoriItem;
use App\Models\MasterItem;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use PhpOffice\PhpSpreadsheet\IOFactory;
use Tests\TestCase;

class MasterItemsExcelExportTest extends TestCase
{
    use DatabaseTransactions;

    public function test_master_items_page_and_navbar_have_excel_download_menu(): void
    {
        $response = $this->get('/master-items');
        $response->assertStatus(200);
        $response->assertSee('href="' . url('/master-items/export-excel') . '"', false);
        $response->assertSee('Download Excel');
    }

    public function test_export_excel_downloads_xlsx_with_expected_columns_and_data(): void
    {
        $kat1 = new KategoriItem;
        $kat1->kode = 'EX-KAT-1';
        $kat1->nama = 'Antibiotik';
        $kat1->save();

        $kat2 = new KategoriItem;
        $kat2->kode = 'EX-KAT-2';
        $kat2->nama = 'Vitamin';
        $kat2->save();

        $item1 = new MasterItem;
        $item1->kode = 'EX-001';
        $item1->nama = 'Amoxicillin Export';
        $item1->harga_beli = 25000;
        $item1->laba = 20;
        $item1->supplier = 'Tokopaedi';
        $item1->jenis = 'Obat';
        $item1->save();
        $item1->kategoriItems()->attach([$kat1->id, $kat2->id]);

        $item2 = new MasterItem;
        $item2->kode = 'EX-002';
        $item2->nama = 'Kasa Steril Export';
        $item2->harga_beli = 0;
        $item2->laba = 0;
        $item2->supplier = 'Blublu';
        $item2->jenis = 'Alkes';
        $item2->save();

        $response = $this->get('/master-items/export-excel');
        $response->assertStatus(200);
        $this->assertStringContainsString(
            'attachment;',
            (string) $response->headers->get('content-disposition')
        );
        $this->assertStringContainsString(
            'master-items.xlsx',
            (string) $response->headers->get('content-disposition')
        );

        // Symfony BinaryFileResponse streams file via getFile() or streamed content
        $binaryResponse = $response->baseResponse;
        $filePath = method_exists($binaryResponse, 'getFile')
            ? $binaryResponse->getFile()->getPathname()
            : null;

        if ($filePath !== null && file_exists($filePath)) {
            $spreadsheet = IOFactory::load($filePath);
        } else {
            $tmpFile = tempnam(sys_get_temp_dir(), 'xlsx_test_');
            file_put_contents($tmpFile, $response->getContent());
            $spreadsheet = IOFactory::load($tmpFile);
            @unlink($tmpFile);
        }

        $rows = $spreadsheet->getActiveSheet()->toArray(null, true, false, false);

        $this->assertSame([
            'No',
            'Nama kategori',
            'Nama items',
            'Nama supplier',
            'Harga',
            'Laba',
            'Harga jual',
        ], $rows[0]);

        $row1 = collect($rows)->first(fn ($row) => ($row[2] ?? null) === 'Amoxicillin Export');
        $this->assertNotNull($row1);
        $this->assertIsInt($row1[0]);
        $this->assertSame('Antibiotik, Vitamin', $row1[1]);
        $this->assertSame('Amoxicillin Export', $row1[2]);
        $this->assertSame('Tokopaedi', $row1[3]);
        $this->assertSame(25000, $row1[4]);
        $this->assertSame(20, $row1[5]);
        $this->assertSame(30000, $row1[6]);

        $row2 = collect($rows)->first(fn ($row) => ($row[2] ?? null) === 'Kasa Steril Export');
        $this->assertNotNull($row2);
        $this->assertSame($row1[0] + 1, $row2[0]);
        $this->assertSame('-', $row2[1]);
        $this->assertSame('Kasa Steril Export', $row2[2]);
        $this->assertSame('Blublu', $row2[3]);
        $this->assertSame(0, $row2[4]);
        $this->assertSame(0, $row2[5]);
        $this->assertSame(0, $row2[6]);
    }
}
