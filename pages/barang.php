<?php
// List query: each item with its jenis and merek names
$listSql = "
    SELECT b.*, j.nama_jenis, m.nama_merek
    FROM barang b
    LEFT JOIN jenis_barang j ON j.id_jenis = b.id_jenis
    LEFT JOIN merek m        ON m.id_merek = b.id_merek
    ORDER BY b.kode_barang
";

crud([
    't'     => 'barang',
    'pk'    => 'id_barang',
    'p'     => 'B',
    'title' => 'barang',
    'sql'   => $listSql,

    // Flag 'o' = optional
    'f' => [
        'kode_barang'  => ['Kode barang', 'text'],
        'nama_barang'  => ['Nama barang', 'text'],
        'id_jenis'     => ['Jenis barang', 'select', opt('jenis_barang', 'id_jenis', 'nama_jenis')],
        'id_merek'     => ['Merek', 'select', opt('merek', 'id_merek', 'nama_merek')],
        'harga_beli'   => ['Harga beli', 'number'],
        'harga_jual'   => ['Harga jual', 'number'],
        'stok'         => ['Stok', 'number'],
        'stok_minimum' => ['Stok minimum', 'number', null, 'o'],
    ],

    'show' => [
        'kode_barang' => 'Kode',
        'nama_barang' => 'Nama Barang',
        'nama_jenis'  => 'Jenis',
        'nama_merek'  => 'Merek',
        'harga_jual'  => 'Harga',
        'stok'        => 'Stok',
    ],

    'rp' => ['harga_jual'],
]);