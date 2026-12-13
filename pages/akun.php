<?php
// Ubah / hapus saldo
if (isset($_POST['ubah_saldo']) || isset($_POST['hapus_saldo'])) {
    $id = $_POST['ubah_saldo'] ?? $_POST['hapus_saldo'];

    if (q("SELECT 1 FROM jurnal WHERE id_jurnal=? AND jenis_jurnal='saldo_awal'", [$id])) {
        if (isset($_POST['hapus_saldo'])) {
            q("DELETE FROM detail_jurnal WHERE id_jurnal=?", [$id]);
            q("DELETE FROM jurnal WHERE id_jurnal=?", [$id]);
            flash('Saldo dihapus.');
        } elseif ((float)$_POST['jumlah'] > 0) {
            $jumlah = (float)$_POST['jumlah'];
            q("UPDATE detail_jurnal
               SET debit = IF(debit > 0, ?, 0), kredit = IF(kredit > 0, ?, 0)
               WHERE id_jurnal=?", [$jumlah, $jumlah, $id]);
            flash('Saldo diubah.');
        }
    }
    header('Location: ?p=akun');
    exit;
}

// Tambah saldo
if (isset($_POST['saldo'])) {
    try {
        $modalId = q("SELECT id_akun FROM akun WHERE kode_akun='3-100'")[0]['id_akun'] ?? null;
        if (!$modalId || $modalId == $_POST['akun']) {
            throw new Exception('Akun lawan Modal Pemilik (3-100) tidak ada atau tidak boleh dipilih.');
        }

        $amount  = (float)$_POST['jumlah'];
        $isDebit = $_POST['jenis'] == 'debit';

        $lines = $isDebit
            ? [[$amount, 0, $_POST['akun']], [0, $amount, $modalId]]
            : [[0, $amount, $_POST['akun']], [$amount, 0, $modalId]];

        post_jurnal($_POST['tgl'], 'Saldo: ' . $_POST['ket'], 'saldo_awal', $lines);
        flash('Saldo ditambahkan. Lawan transaksi: Modal Pemilik.');
    } catch (Exception $e) {
        flash($e->getMessage());
    }
    header('Location: ?p=akun');
    exit;
}

// Dropdown
$accountOptions = [];
foreach (q("SELECT id_akun,kode_akun,nama_akun FROM akun ORDER BY kode_akun") as $a) {
    $accountOptions[$a['id_akun']] = $a['kode_akun'] . ' ' . $a['nama_akun'];
}
$sideOptions = ['debit' => 'Debit', 'kredit' => 'Kredit'];
?>

<div class=card>
  <b>Tambah saldo</b>
  <form method=post class=grid style="margin-top:8px">
    <input type=hidden name=saldo value=1>
    <label>Nama akun<?=inp('akun', ['', 'select', $accountOptions])?></label>
    <label>Jenis Transaksi<?=inp('jenis', ['', 'select', $sideOptions])?></label>
    <label>Jumlah<input type=number step=any min=1 name=jumlah required></label>
    <label>Tanggal<input type=date name=tgl value="<?=date('Y-m-d')?>" required></label>
    <button>Simpan Saldo</button>
  </form>
</div>

<div class=card>
  <b>Riwayat saldo</b>
  <table>
    <tr><th>Tanggal</th><th>Akun</th><th>Keterangan</th><th>Jumlah</th><th>Aksi</th></tr>
    <?php foreach (q("
        SELECT j.id_jurnal, j.tanggal, j.keterangan, a.nama_akun, d.debit + d.kredit AS jumlah
        FROM jurnal j
        JOIN detail_jurnal d ON d.id_jurnal = j.id_jurnal
        JOIN akun a ON a.id_akun = d.id_akun
        WHERE j.jenis_jurnal = 'saldo_awal' AND a.kode_akun <> '3-100'
        ORDER BY j.tanggal
    ") as $s): ?>
    <tr>
      <td><?=h($s['tanggal'])?></td>
      <td><?=h($s['nama_akun'])?></td>
      <td><?=h($s['keterangan'])?></td>
      <td>
        <form method=post class=grid>
          <input type=number step=any min=1 name=jumlah value="<?=h($s['jumlah'])?>" required>
          <button name=ubah_saldo value="<?=h($s['id_jurnal'])?>">Ubah</button>
        </form>
      </td>
      <td>
        <form method=post onsubmit="return confirm('Hapus saldo ini?')">
          <button class=lnk name=hapus_saldo value="<?=h($s['id_jurnal'])?>">Hapus</button>
        </form>
      </td>
    </tr>
    <?php endforeach ?>
  </table>
</div>

<?php
// CRUD
$kelompok = lst(['Aktiva Lancar', 'Aktiva Tetap', 'Kewajiban Lancar', 'Kewajiban Lainnya', 'Modal', 'Pendapatan', 'Beban']);
$tipe     = lst(['Aset', 'Kewajiban', 'Modal', 'Pendapatan', 'Beban']);

$fields = [
    'kode_akun'    => ['Kode akun', 'text'],
    'nama_akun'    => ['Nama akun', 'text'],
    'kelompok'     => ['Kelompok akun', 'select', $kelompok],
    'tipe'         => ['Tipe akun', 'select', $tipe],
    'saldo_normal' => ['Saldo normal', 'select', $sideOptions],
];

// Kolom saldo hanya muncul saat Edit
if (isset($_GET['edit'])) {
    $fields['saldo_baru'] = ['Saldo baru (kosongkan jika tetap)', 'number', null, 'o'];
}

crud([
    't'     => 'akun',
    'pk'    => 'id_akun',
    'p'     => 'A',
    'title' => 'akun',
    'sql'   => '
        SELECT a.*,
               COALESCE(SUM(d.debit), 0)  AS debit,
               COALESCE(SUM(d.kredit), 0) AS kredit
        FROM akun a
        LEFT JOIN detail_jurnal d ON d.id_akun = a.id_akun
        GROUP BY a.id_akun
        ORDER BY a.kode_akun
    ',
    'rp'    => ['debit', 'kredit'],
    'f'     => $fields,

    'pre' => function ($data) {
        $baru = $data['saldo_baru'] ?? null;
        unset($data['saldo_baru']);   // bukan kolom di tabel akun
        if ($baru === null) return $data;

        $id    = $_POST['id'];
        $modal = akun_id('3-100');
        if ($id == $modal) {
            flash('Saldo Modal Pemilik mengikuti akun lain.');
            header('Location: ?p=akun');
            exit;
        }

        // Selisih antara saldo baru dan saldo sekarang dicatat sebagai jurnal koreksi
        $t = q("SELECT COALESCE(SUM(debit),0) d, COALESCE(SUM(kredit),0) k
                FROM detail_jurnal WHERE id_akun=?", [$id])[0];
        $normalDebit = $data['saldo_normal'] == 'debit';
        $lama    = $normalDebit ? $t['d'] - $t['k'] : $t['k'] - $t['d'];
        $selisih = (float)$baru - $lama;

        if ($selisih != 0) {
            $n = abs($selisih);
            $keDebit = ($selisih > 0) == $normalDebit;
            post_jurnal(date('Y-m-d'), 'Saldo: koreksi', 'saldo_awal', $keDebit
                ? [[$n, 0, $id], [0, $n, $modal]]
                : [[0, $n, $id], [$n, 0, $modal]]);
        }
        return $data;
    },
    'sql'   => 'SELECT * FROM akun ORDER BY kode_akun',

    'f' => [
        'kode_akun'    => ['Kode akun', 'text'],
        'nama_akun'    => ['Nama akun', 'text'],
        'kelompok'     => ['Kelompok akun', 'select', $kelompok],
        'tipe'         => ['Tipe akun', 'select', $tipe],
        'saldo_normal' => ['Saldo normal', 'select', $sideOptions],
        'debit'  => ['Debit', 'number', null, 'o'],
        'kredit' => ['Kredit', 'number', null, 'o'],
    ],          

    'show' => [
        'kode_akun' => 'Kode',
        'nama_akun' => 'Nama Akun',
        'kelompok'  => 'Kelompok',
        'tipe'      => 'Tipe',
        'debit'     => 'Debit',
        'kredit'    => 'Kredit',
    ],

    'rp'  => ['debit', 'kredit'],
    'pre' => function ($data) {
        $data['debit']  ??= 0;
        $data['kredit'] ??= 0;
        return $data;
    },
]);