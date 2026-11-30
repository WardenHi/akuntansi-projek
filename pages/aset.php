<?php
crud([
    't'     => 'aset',
    'pk'    => 'id_aset',
    'p'     => 'AS',
    'title' => 'aset',

    'f' => [
        'nama_aset'          => ['Nama aset', 'text'],
        'tanggal_perolehan'  => ['Tanggal perolehan', 'date'],
        'unit'               => ['Jumlah unit', 'number'],
        'umur_manfaat'       => ['Umur manfaat (bulan)', 'number'],
        'harga_perolehan'    => ['Harga perolehan', 'number'],
        'penyusutan_bulanan' => ['Akumulasi penyusutan / bulan (kosong = otomatis)', 'number', null, 'o'],
    ],

    'show' => [
        'nama_aset'          => 'Nama Aset',
        'tanggal_perolehan'  => 'Tgl Perolehan',
        'unit'               => 'Unit',
        'umur_manfaat'       => 'Umur Manfaat (bln)',
        'harga_perolehan'    => 'Harga Perolehan',
        'penyusutan_bulanan' => 'Penyusutan / Bulan',
    ],

    'rp' => ['harga_perolehan', 'penyusutan_bulanan'],

    'pre' => function ($data) {
        $data['penyusutan_bulanan'] ??= $data['harga_perolehan'] / max(1, $data['umur_manfaat']);
        return $data;
    },
]);