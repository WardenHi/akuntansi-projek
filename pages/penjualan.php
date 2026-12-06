<?php
/* =====================================================================
 * PENJUALAN (sales)
 *
 * Saving a sale does these together, in one transaction:
 *   1. saves penjualan + detail_penjualan (with the cost per unit in "hpp")
 *   2. takes the quantities out of barang.stok (refused if stock is not enough)
 *   3. posts the journal automatically
 *        tunai  : Dr Kas            / Cr Pendapatan Penjualan
 *        kredit : Dr Piutang Usaha  / Cr Pendapatan Penjualan
 *        and the cost of the goods sold:
 *                 Dr Harga Pokok Penjualan / Cr Persediaan
 * Deleting a sale undoes all of it.
 *
 * Cost per unit (hpp) = barang.harga_beli at the moment of the sale.
 * ===================================================================== */

function simpan_penjualan() {
    global $db;

    $tanggal   = $_POST['tanggal'];
    $pelanggan = trim($_POST['nama_pelanggan'] ?? '');
    $bayar     = (($_POST['pembayaran'] ?? '') == 'kredit') ? 'kredit' : 'tunai';
    $items     = baca_item();

    // Look the accounts up first, so a missing account stops us before anything is written
    $akunTerima     = akun_id($bayar == 'tunai' ? AKUN_KAS : AKUN_PIUTANG);
    $akunPenjualan  = akun_id(AKUN_PENJUALAN);
    $akunHpp        = akun_id(AKUN_HPP);
    $akunPersediaan = akun_id(AKUN_PERSEDIAAN);

    $idPenjualan = nid('PJ');

    $db->beginTransaction();
    try {
        // Lock the items being sold and check there is enough stock
        // (the same item on two rows is added together)
        $diminta = [];
        foreach ($items as [$idBarang, $jumlah]) {
            $diminta[$idBarang] = ($diminta[$idBarang] ?? 0) + $jumlah;
        }
        $barang = [];
        foreach ($diminta as $idBarang => $qty) {
            $row = q("SELECT nama_barang, stok, harga_beli FROM barang WHERE id_barang=? FOR UPDATE", [$idBarang])[0] ?? null;
            if (!$row) {
                throw new Exception('Barang tidak ditemukan.');
            }
            if ($row['stok'] < $qty) {
                throw new Exception("Stok {$row['nama_barang']} tidak cukup (sisa {$row['stok']}, diminta $qty).");
            }
            $barang[$idBarang] = $row;
        }

        // Totals: sales amount and cost of goods sold
        $total    = 0;
        $totalHpp = 0;
        $detail   = [];
        foreach ($items as [$idBarang, $jumlah, $harga]) {
            $hpp       = (float)$barang[$idBarang]['harga_beli'];
            $subtotal  = round($jumlah * $harga, 2);
            $total    += $subtotal;
            $totalHpp += round($jumlah * $hpp, 2);
            $detail[]  = [$idBarang, $jumlah, $harga, $subtotal, $hpp];
        }
        if ($total <= 0) {
            throw new Exception('Total penjualan harus lebih dari 0.');
        }

        // The journal
        $lines = [
            [$total, 0, $akunTerima],
            [0, $total, $akunPenjualan],
        ];
        if ($totalHpp > 0) {
            $lines[] = [$totalHpp, 0, $akunHpp];
            $lines[] = [0, $totalHpp, $akunPersediaan];
        }
        $keterangan = 'Penjualan' . ($pelanggan !== '' ? " kepada $pelanggan" : '') . " ($bayar)";
        $idJurnal   = post_jurnal($tanggal, $keterangan, 'umum', $lines);

        // The sale itself
        q("INSERT INTO penjualan(id_penjualan,tanggal,nama_pelanggan,total,pembayaran,id_jurnal) VALUES(?,?,?,?,?,?)",
          [$idPenjualan, $tanggal, ($pelanggan === '' ? null : $pelanggan), $total, $bayar, $idJurnal]);

        foreach ($detail as [$idBarang, $jumlah, $harga, $subtotal, $hpp]) {
            q("INSERT INTO detail_penjualan(id_detail_penjualan,id_penjualan,id_barang,jumlah,harga_jual,subtotal,hpp) VALUES(?,?,?,?,?,?,?)",
              [nid('DJ'), $idPenjualan, $idBarang, $jumlah, $harga, $subtotal, $hpp]);
            q("UPDATE barang SET stok = stok - ? WHERE id_barang=?", [$jumlah, $idBarang]);
        }
        $db->commit();
    } catch (Exception $e) {
        $db->rollBack();
        throw $e;
    }
}

function hapus_penjualan($id) {
    global $db;

    $db->beginTransaction();
    try {
        $header = q("SELECT id_jurnal FROM penjualan WHERE id_penjualan=?", [$id])[0] ?? null;
        if (!$header) {
            throw new Exception('Penjualan tidak ditemukan.');
        }

        // Put the sold quantities back into stock
        $items = q("SELECT id_barang, SUM(jumlah) jumlah FROM detail_penjualan WHERE id_penjualan=? GROUP BY id_barang", [$id]);
        foreach ($items as $it) {
            q("UPDATE barang SET stok = stok + ? WHERE id_barang=?", [$it['jumlah'], $it['id_barang']]);
        }

        q("DELETE FROM penjualan WHERE id_penjualan=?", [$id]);              // detail_penjualan goes with it
        q("DELETE FROM jurnal WHERE id_jurnal=?", [$header['id_jurnal']]);   // detail_jurnal goes with it
        $db->commit();
    } catch (Exception $e) {
        $db->rollBack();
        throw $e;
    }
}

/* ---------- Handle the form ---------- */
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    try {
        if (isset($_POST['del'])) {
            hapus_penjualan($_POST['del']);
            flash('Penjualan dihapus. Stok dan jurnalnya ikut dibatalkan.');
        } else {
            simpan_penjualan();
            flash('Penjualan tersimpan dan jurnal dibuat otomatis.');
        }
    } catch (Exception $e) {
        flash($e->getMessage());
    }
    header('Location: ?p=penjualan');
    exit;
}

/* ---------- Data for the form ---------- */
// data-harga = the item's selling price, filled in when the item is picked
$barangOptions = '';
foreach (q("SELECT id_barang, kode_barang, nama_barang, harga_jual, stok FROM barang ORDER BY kode_barang") as $b) {
    $barangOptions .= '<option value="' . h($b['id_barang']) . '" data-harga="' . h($b['harga_jual']) . '">'
                    . h($b['kode_barang'] . ' ' . $b['nama_barang'] . ' (stok ' . $b['stok'] . ')') . '</option>';
}

// One blank item row (also reused by the "Tambah baris" button)
$rowHtml = "<tr>"
         . "<td><select name='barang[]' onchange='pilih(this)'><option value=''>- pilih barang -</option>$barangOptions</select></td>"
         . "<td><input type=number name='jumlah[]' class=jml min=1 step=1 value=1></td>"
         . "<td><input type=number name='harga[]' class=harga min=0 step=any></td>"
         . "</tr>";
?>

<?php if (!$barangOptions): ?>
  <div class=msg>Belum ada barang. <a href="?p=barang">Tambah barang</a> dulu.</div>
<?php endif ?>

<form method=post class=card oninput="hitung()">
  <b>Tambah penjualan</b>
  <input type=hidden name=simpan value=1>

  <div class=grid style="margin:8px 0">
    <label>Tanggal<input type=date name=tanggal value="<?=date('Y-m-d')?>" required></label>
    <label>Nama pelanggan (boleh kosong)<input name=nama_pelanggan maxlength=100></label>
    <label>Pembayaran<?=inp('pembayaran', ['', 'select', ['tunai' => 'Tunai', 'kredit' => 'Kredit (piutang)']])?></label>
  </div>

  <table>
    <thead><tr><th>Barang</th><th>Jumlah</th><th>Harga jual</th></tr></thead>
    <tbody id=rows><?=$rowHtml?></tbody>
    <tfoot><tr><th colspan=2>Total</th><th class=n id=total>0</th></tr></tfoot>
  </table>

  <p>
    <button type=button data-r="<?=h($rowHtml)?>"
            onclick="rows.insertAdjacentHTML('beforeend', this.dataset.r)">Tambah baris</button>
    <button>Simpan penjualan</button>
  </p>
  <small>
    Jurnal dibuat otomatis: Kas atau Piutang Usaha (debit) dan Pendapatan Penjualan (kredit),
    ditambah Harga Pokok Penjualan (debit) dan Persediaan (kredit). Stok berkurang.
  </small>
</form>

<script>
// Picking an item fills in its selling price
function pilih(sel) {
  var harga = sel.selectedOptions[0].dataset.harga;
  if (harga !== undefined) sel.closest('tr').querySelector('.harga').value = harga;
  hitung();
}
// Live total
function hitung() {
  var total = 0;
  document.querySelectorAll('#rows tr').forEach(function (r) {
    total += (+r.querySelector('.jml').value || 0) * (+r.querySelector('.harga').value || 0);
  });
  document.getElementById('total').textContent = total.toLocaleString('id-ID');
}
</script>

<?php
/* ---------- Sales list for the selected period ---------- */
[$dari, $sampai] = rng();  // date filter, sets $dari and $sampai

$sales = q("
    SELECT id_penjualan, tanggal, nama_pelanggan, total, pembayaran
    FROM penjualan
    WHERE tanggal BETWEEN ? AND ?
    ORDER BY tanggal DESC, id_penjualan
", [$dari, $sampai]);

$itemsBySale = [];
$detailRows = q("
    SELECT d.id_penjualan, b.nama_barang, d.jumlah, d.harga_jual, d.subtotal
    FROM detail_penjualan d
    JOIN penjualan pj ON pj.id_penjualan = d.id_penjualan
    JOIN barang b     ON b.id_barang     = d.id_barang
    WHERE pj.tanggal BETWEEN ? AND ?
    ORDER BY b.nama_barang
", [$dari, $sampai]);
foreach ($detailRows as $d) {
    $itemsBySale[$d['id_penjualan']][] = $d;
}
$grandTotal = array_sum(array_column($sales, 'total'));
?>

<div class=card>
  <table>
    <tr>
      <th>Tanggal</th><th>Pelanggan / Barang</th>
      <th class=n>Jumlah</th><th class=n>Harga</th><th class=n>Subtotal</th><th>Aksi</th>
    </tr>

    <?php foreach ($sales as $sale): ?>
    <tr class=hd>
      <td><?=h($sale['tanggal'])?></td>
      <td colspan=3>
        <b><?=h($sale['nama_pelanggan'] ?: 'Pelanggan umum')?></b>
        <small><?=h(ucfirst($sale['pembayaran']))?></small>
      </td>
      <td class=n><b><?=rp($sale['total'])?></b></td>
      <td>
        <form method=post style=display:inline
              onsubmit="return confirm('Hapus penjualan ini? Stok dan jurnalnya ikut dibatalkan.')">
          <button class=lnk name=del value="<?=h($sale['id_penjualan'])?>">Hapus</button>
        </form>
      </td>
    </tr>
      <?php foreach ($itemsBySale[$sale['id_penjualan']] ?? [] as $it): ?>
      <tr>
        <td></td>
        <td class=ind><?=h($it['nama_barang'])?></td>
        <td class=n><?=h($it['jumlah'])?></td>
        <td class=n><?=rp($it['harga_jual'])?></td>
        <td class=n><?=rp($it['subtotal'])?></td>
        <td></td>
      </tr>
      <?php endforeach ?>
    <?php endforeach ?>

    <?php if (!$sales): ?>
    <tr><td colspan=6>Belum ada penjualan pada periode ini.</td></tr>
    <?php endif ?>

    <tr>
      <th colspan=4>Total penjualan</th>
      <th class=n><?=rp($grandTotal)?></th>
      <th></th>
    </tr>
  </table>
</div>