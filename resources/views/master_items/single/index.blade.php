@extends('layouts.app')

@section('content')
<div class="container">
    <div class="row justify-content-center">
        <div class="col-md-8">
            <div class="form-group mb-3">
                <a href="{{url('master-items')}}" class="btn btn-secondary">Kembali ke Daftar Item</a>
            </div>
            <div class="card">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <span>Detail Master Item</span>
                    <span class="badge bg-light text-dark border">{{ $data->kode }}</span>
                </div>

                <div class="card-body">
                    <div class="row g-3 align-items-start">
                        <div class="col-md-7">
                            <table class="table table-bordered table-striped align-middle mb-0">
                                <tbody>
                                    <tr>
                                        <th style="width: 140px;">Kode</th>
                                        <td>{{ $data->kode }}</td>
                                    </tr>
                                    <tr>
                                        <th>Nama</th>
                                        <td>{{ $data->nama }}</td>
                                    </tr>
                                    <tr>
                                        <th>Harga Beli</th>
                                        <td>Rp {{ number_format($data->harga_beli, 0, ',', '.') }}</td>
                                    </tr>
                                    <tr>
                                        <th>Laba</th>
                                        <td>{{ $data->laba }}%</td>
                                    </tr>
                                    <tr>
                                        <th>Harga Jual</th>
                                        <td>Rp {{ number_format(round($data->harga_beli + $data->harga_beli * $data->laba / 100), 0, ',', '.') }}</td>
                                    </tr>
                                    <tr>
                                        <th>Supplier</th>
                                        <td>{{ $data->supplier }}</td>
                                    </tr>
                                    <tr>
                                        <th>Jenis</th>
                                        <td>{{ $data->jenis }}</td>
                                    </tr>
                                    <tr>
                                        <th>Kategori</th>
                                        <td>
                                            @if($data->kategoriItems->isNotEmpty())
                                                <div class="d-flex flex-wrap gap-1">
                                                    @foreach($data->kategoriItems as $kategori)
                                                        <a href="{{ url('kategori-items/view/' . $kategori->kode) }}" class="badge bg-secondary text-decoration-none">{{ $kategori->nama }}</a>
                                                    @endforeach
                                                </div>
                                            @else
                                                -
                                            @endif
                                        </td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>
                        <div class="col-md-5 text-center">
                            <div class="border rounded p-3 bg-light">
                                <div class="fw-semibold mb-2">Foto</div>
                                @if(!empty($data->foto))
                                    <img src="{{ asset('storage/' . $data->foto) }}" alt="{{ $data->nama }}" class="btn-preview-foto img-thumbnail" data-bs-toggle="modal" data-bs-target="#fotoPreviewModal" data-foto-url="{{ asset('storage/' . $data->foto) }}" data-foto-nama="{{ $data->nama }}" title="Klik untuk memperbesar" style="max-width: 100%; max-height: 220px; object-fit: cover; cursor: pointer;">
                                    <div class="small text-muted mt-2">Klik foto untuk memperbesar</div>
                                @else
                                    <div class="text-muted py-4">-</div>
                                @endif
                            </div>
                        </div>
                    </div>

                    <div class="mt-3 pt-3 border-top d-flex gap-2">
                        <a class="btn btn-info" href="{{url('master-items/form/edit')}}/{{$data->id}}">Edit</a>
                        <a class="btn btn-danger" href="{{url('master-items/delete')}}/{{$data->id}}" onclick="return confirm('Are you sure you want to delete this item?');">Delete</a>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

@include('master_items.partials.foto_preview_modal')
@endsection
@section('js')
@endsection