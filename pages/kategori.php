<?php
crud([
    't'     => 'kategori',
    'pk'    => 'id_kategori',
    'p'     => 'K',
    'title' => 'jenis barang',

    'f'    => ['nama_kategori' => ['Jenis barang', 'text']],
    'show' => ['nama_kategori' => 'Jenis Barang'],
]);