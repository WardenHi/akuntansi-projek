<?php
$listSql = "
    SELECT b.*,
           k.nama_kategori,
           COALESCE((SELECT SUM(jumlah_stok) FROM stok s WHERE s.id_barang = b.id_barang), 0) stok
    FROM barang b
    LEFT JOIN kategori k ON k.id_kategori = b.id_kategori
    ORDER BY b.kode_barang
";

crud([
    't'     => 'barang',
    'pk'    => 'id_barang',
    'p'     => 'B',
    'title' => 'barang',
    'sql'   => $listSql,

    'f' => [
        'kode_barang'  => ['Kode barang', 'text'],
        'nama_barang'  => ['Nama barang', 'text'],
        'id_kategori'  => ['Jenis barang', 'select', opt('kategori', 'id_kategori', 'nama_kategori')],
        'id_satuan'    => ['Satuan', 'select', opt('satuan', 'id_satuan', 'nama_satuan')],
        'harga_beli'   => ['Harga beli', 'number'],
        'harga_jual'   => ['Harga jual', 'number'],
        'stok_minimum' => ['Stok minimum', 'number', null, 'o'],
        'stok_awal'    => ['Stok awal', 'number', null, 'vo'],
    ],

    'show' => [
        'kode_barang'   => 'Kode',
        'nama_barang'   => 'Nama Barang',
        'nama_kategori' => 'Jenis',
        'harga_jual'    => 'Harga',
        'stok'          => 'Stok',
    ],

    'rp' => ['harga_jual'],

    'post' => function ($id, $virtual) {
        $openingStock = $virtual['stok_awal'] ?? 0;
        if ($openingStock > 0) {
            q("INSERT INTO stok VALUES(?,?,?,?,?,?,?)", [
                nid('ST'), $openingStock, $id, 'barang', 'persediaan', date('Y-m-d'), $id,
            ]);
        }
    },
]);