<?php
// This page serves both "hutang" and "piutang" ($jenis comes from index.php)
$u = (($_GET['p'] ?? '') === 'hutang') ? 'hutang' : 'piutang';

crud([
    't'     => 'hutang_piutang',
    'pk'    => 'id_hp',
    'p'     => 'H',
    'title' => $u,
    'w'     => "jenis='$u'",
    'fix'   => ['jenis' => $u],

    'f' => [
        'nama'   => ["Nama $u",    'text'],
        'tanggal'=> ["Tanggal $u", 'date'],
        'debit'  => ['Debit',  'number', null, 'o'],
        'kredit' => ['Kredit', 'number', null, 'o'],
    ],

    'show' => [
        'nama'    => 'Nama',
        'tanggal' => 'Tanggal',
        'debit'   => 'Debit',
        'kredit'  => 'Kredit',
    ],

    'rp' => ['debit', 'kredit'],

    // Empty debit/kredit are saved as 0
    'pre' => function ($data) {
        $data['debit']  ??= 0;
        $data['kredit'] ??= 0;
        return $data;
    },
]);

$hint = ($u == 'hutang')
    ? 'Kredit = hutang bertambah, debit = pembayaran.'
    : 'Debit = piutang bertambah, kredit = penerimaan.';
?>

<p><small><?=$hint?></small></p>
