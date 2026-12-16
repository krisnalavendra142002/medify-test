<?php

namespace App\Http\Controllers;

use App\Models\KategoriItem;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class KategoriItemsController extends Controller
{
    public function index()
    {
        return view('kategori_items.index.index');
    }

    public function search(Request $request)
    {
        $data_search = KategoriItem::query();

        if ($request->filled('kode')) {
            $data_search->where('kode', 'LIKE', '%' . $request->kode . '%');
        }
        if ($request->filled('nama')) {
            $data_search->where('nama', 'LIKE', '%' . $request->nama . '%');
        }

        $data_search = $data_search->select('id', 'kode', 'nama')->orderBy('id')->get();

        return response()->json([
            'status' => 200,
            'data' => $data_search,
        ]);
    }

    public function formView($method, $id = 0)
    {
        if ($method == 'new') {
            $item = [];
        } else {
            $item = KategoriItem::findOrFail($id);
        }

        return view('kategori_items.form.index', [
            'item' => $item,
            'method' => $method,
        ]);
    }

    public function singleView($kode)
    {
        $data = KategoriItem::with(['masterItems' => function ($query) {
            $query->orderBy('master_items.id');
        }])->where('kode', $kode)->firstOrFail();

        return view('kategori_items.single.index', ['data' => $data]);
    }

    public function printPdf($kode)
    {
        $data = KategoriItem::with(['masterItems' => function ($query) {
            $query->orderBy('master_items.id');
        }])->where('kode', $kode)->firstOrFail();

        $printedAt = now()->timezone('Asia/Jakarta')->format('d-m-Y H:i:s') . ' WIB';
        $safeKode = preg_replace('/[^A-Za-z0-9_-]/', '_', $data->kode);

        $pdf = Pdf::loadView('kategori_items.single.pdf', [
            'data' => $data,
            'printedAt' => $printedAt,
        ]);

        return $pdf->download('kategori-' . $safeKode . '.pdf');
    }

    public function formSubmit(Request $request, $method, $id = 0)
    {
        $ignoreId = $method == 'edit' ? $id : null;
        $request->validate([
            'kode' => [
                'required',
                'string',
                'max:255',
                Rule::unique('kategori_items', 'kode')->ignore($ignoreId)->whereNull('deleted_at'),
            ],
            'nama' => 'required|string|max:255',
        ]);

        if ($method == 'new') {
            $data_item = new KategoriItem;
        } else {
            $data_item = KategoriItem::findOrFail($id);
        }

        $data_item->kode = $request->kode;
        $data_item->nama = $request->nama;
        $data_item->save();

        return redirect('kategori-items');
    }

    public function delete($id)
    {
        KategoriItem::findOrFail($id)->delete();
        return redirect('kategori-items');
    }
}
