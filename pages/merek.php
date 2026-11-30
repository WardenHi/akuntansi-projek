<?php
crud([
    't'     => 'merek',
    'pk'    => 'id_merek',
    'p'     => 'M',
    'title' => 'merek',

    'f' => [
        'id_barang'  => ['Barang', 'select', opt('barang', 'id_barang', 'nama_barang')],
        'nama_merek' => ['Merek barang', 'text'],
    ],

    'show' => [
        'id_barang'  => 'ID Barang',
        'nama_merek' => 'Merek Barang',
    ],
]);
