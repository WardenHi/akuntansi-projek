<?php
crud([
    't'     => 'supplier',
    'pk'    => 'id_supplier',
    'p'     => 'S',
    'title' => 'supplier',

    'f'    => ['nama_supplier' => ['Nama supplier', 'text']],
    'show' => [
        'id_supplier'   => 'Kode Supplier',
        'nama_supplier' => 'Nama Supplier',
    ],
]);