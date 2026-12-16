<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Detail Kategori - {{ $data->kode }}</title>
    <style>
        @page {
            margin: 25px 25px 55px 25px;
        }
        body {
            font-family: DejaVu Sans, sans-serif;
            font-size: 12px;
            color: #222;
        }
        footer {
            position: fixed;
            bottom: -35px;
            left: 0;
            right: 0;
            height: 25px;
            border-top: 1px solid #ccc;
            padding-top: 6px;
            font-size: 10px;
            color: #555;
            text-align: right;
        }
        h2 {
            margin: 0 0 12px 0;
            font-size: 18px;
        }
        .info-table {
            margin-bottom: 18px;
            border-collapse: collapse;
        }
        .info-table th,
        .info-table td {
            padding: 4px 8px 4px 0;
            text-align: left;
        }
        .items-table {
            width: 100%;
            border-collapse: collapse;
        }
        .items-table th,
        .items-table td {
            border: 1px solid #444;
            padding: 6px 8px;
            text-align: left;
        }
        .items-table th {
            background-color: #f0f0f0;
        }
        .text-right {
            text-align: right !important;
        }
        .text-center {
            text-align: center !important;
        }
    </style>
</head>
<body>
    <footer>
        Dicetak pada: {{ $printedAt }}
    </footer>

    <h2>Detail Kategori Item</h2>

    <table class="info-table">
        <tr>
            <th>Kode Kategori</th>
            <td>:</td>
            <td>{{ $data->kode }}</td>
        </tr>
        <tr>
            <th>Nama Kategori</th>
            <td>:</td>
            <td>{{ $data->nama }}</td>
        </tr>
    </table>

    <h3>Daftar Item</h3>
    <table class="items-table">
        <thead>
            <tr>
                <th class="text-center" style="width: 35px;">No</th>
                <th>Kode</th>
                <th>Nama</th>
                <th>Jenis</th>
                <th class="text-right">Harga Beli</th>
                <th class="text-right">Harga Jual</th>
                <th>Supplier</th>
            </tr>
        </thead>
        <tbody>
            @forelse($data->masterItems as $index => $item)
            <tr>
                <td class="text-center">{{ $index + 1 }}</td>
                <td>{{ $item->kode }}</td>
                <td>{{ $item->nama }}</td>
                <td>{{ $item->jenis }}</td>
                <td class="text-right">{{ number_format($item->harga_beli, 0, ',', '.') }}</td>
                <td class="text-right">{{ number_format(round($item->harga_beli + $item->harga_beli * $item->laba / 100), 0, ',', '.') }}</td>
                <td>{{ $item->supplier }}</td>
            </tr>
            @empty
            <tr>
                <td colspan="7" class="text-center">Belum ada item pada kategori ini.</td>
            </tr>
            @endforelse
        </tbody>
    </table>
</body>
</html>
