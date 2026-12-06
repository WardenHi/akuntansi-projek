<?php
crud([
    't'     => 'jenis_barang',
    'pk'    => 'id_jenis',
    'p'     => 'K',
    'title' => 'jenis barang',

    'f'    => ['nama_jenis' => ['Jenis barang', 'text']],
    'show' => ['nama_jenis' => 'Jenis Barang'],
]);