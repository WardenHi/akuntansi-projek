<?php
crud([
    't'     => 'supplier',
    'pk'    => 'id_supplier',
    'p'     => 'S',
    'title' => 'supplier',

    'f' => [
        'nama_supplier' => ['Nama supplier', 'text'],
        'no_telepon'    => ['No. telepon', 'text'],
        'alamat'        => ['Alamat', 'text'],
    ],

    'show' => [
        'id_supplier'   => 'Kode Supplier',
        'nama_supplier' => 'Nama Supplier',
        'no_telepon'    => 'Telepon',
        'alamat'        => 'Alamat',
    ],
]);