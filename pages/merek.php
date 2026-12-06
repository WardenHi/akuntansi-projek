<?php
crud([
    't'     => 'merek',
    'pk'    => 'id_merek',
    'p'     => 'M',
    'title' => 'merek',

    'f'    => ['nama_merek' => ['Merek barang', 'text']],
    'show' => ['nama_merek' => 'Merek Barang'],
]);