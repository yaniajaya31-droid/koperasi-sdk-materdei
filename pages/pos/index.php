<?php
require_once __DIR__ . '/../../includes/auth.php';
if (session_status() === PHP_SESSION_NONE) session_start();
require_role(['admin','pegawai']);
$page_title = 'Transaksi POS';

$barangs = $pdo->query("SELECT b.id,b.nama,b.ukuran,b.harga_jual,b.stok,k.nama kat FROM barang b JOIN kategori k ON k.id=b.kategori_id ORDER BY k.nama, b.nama, b.ukuran")->fetchAll();

include __DIR__ . '/../../includes/header.php';
?>
<div class="pos-layout">
  <div class="card">
    <h3 class="card-title">Pilih Produk</h3>
    <input id="search" class="form-control" placeholder="🔍 Cari produk..." style="margin-bottom:10px">
    <div class="product-grid" id="grid">
      <?php foreach($barangs as $b): $out = $b['stok']<=0; ?>
        <div class="product-card <?= $out?'out':'' ?>" data-id="<?= $b['id'] ?>" data-nama="<?= e($b['nama'].' '.$b['ukuran']) ?>" data-harga="<?= $b['harga_jual'] ?>" data-stok="<?= $b['stok'] ?>" data-search="<?= e(strtolower($b['nama'].' '.$b['ukuran'].' '.$b['kat'])) ?>">
          <div class="nm"><?= e($b['nama']) ?></div>
          <?php if($b['ukuran']): ?><div class="sk"><?= e($b['ukuran']) ?></div><?php endif; ?>
          <div class="pr"><?= rupiah($b['harga_jual']) ?></div>
          <div class="sk">Stok: <?= $b['stok'] ?></div>
        </div>
      <?php endforeach; ?>
    </div>
  </div>
  <div class="cart">
    <h3 class="card-title">Keranjang</h3>
    <div id="cart-items" class="cart-items"><p style="color:#999;text-align:center;padding:20px">Belum ada item</p></div>
    <div class="cart-total">Total: <span id="cart-total">Rp 0</span></div>
    <div class="form-group"><label>Bayar</label><input type="number" id="bayar" class="form-control" min="0" value="0"></div>
    <div class="form-group"><label>Kembalian</label><input id="kembalian" class="form-control" readonly value="Rp 0"></div>
    <button class="btn btn-success" id="btn-proses" style="width:100%">💳 Proses Transaksi</button>
  </div>
</div>

<script>
const cart = new Map();
const csrf = '<?= csrf_token() ?>';

function render(){
  const c = document.getElementById('cart-items');
  if(cart.size===0){
    c.innerHTML='<p style="color:#999;text-align:center;padding:20px">Belum ada item</p>';
    document.getElementById('cart-total').textContent = 'Rp 0';
    return;
  }
  let h='', total=0;
  for(const [id,it] of cart){
    const sub = it.harga*it.qty; total += sub;
    h += `<div class="cart-item"><div><strong>${it.nama}</strong><br><small>${rupiah(it.harga)} x </small><input type="number" min="1" max="${it.stok}" value="${it.qty}" data-id="${id}" class="qty"></div><div>${rupiah(sub)}</div><button class="btn btn-sm btn-danger" data-rm="${id}">×</button></div>`;
  }
  c.innerHTML=h;
  document.getElementById('cart-total').textContent = rupiah(total);
  updateKembalian();
}

function updateKembalian(){
  let total = 0;
  for(const it of cart.values()) total += it.harga*it.qty;
  const bayar = +document.getElementById('bayar').value || 0;
  const kembalian = bayar - total;
  document.getElementById('kembalian').value = rupiah(kembalian);
  document.getElementById('kembalian').style.color = kembalian < 0 ? 'var(--danger)' : 'var(--success)';
}

document.getElementById('grid').addEventListener('click', e=>{
  const card = e.target.closest('.product-card');
  if(!card || card.classList.contains('out')) return;
  const id = card.dataset.id;
  const stok = +card.dataset.stok;
  const cur = cart.get(id);
  if(cur){
    if(cur.qty < stok) cur.qty++;
    else { toast('Stok tidak cukup untuk ' + cur.nama, 'warning'); return; }
  } else {
    cart.set(id, {nama:card.dataset.nama, harga:+card.dataset.harga, qty:1, stok});
  }
  render();
});

document.getElementById('cart-items').addEventListener('input', e=>{
  if(e.target.classList.contains('qty')){
    const it = cart.get(e.target.dataset.id);
    let v = +e.target.value;
    if(v<1) v=1;
    if(v>it.stok){ v=it.stok; toast('Melebihi stok tersedia', 'warning'); }
    it.qty=v; e.target.value=v;
    render();
  }
});

document.getElementById('cart-items').addEventListener('click', e=>{
  if(e.target.dataset.rm){ cart.delete(e.target.dataset.rm); render(); }
});

document.getElementById('bayar').addEventListener('input', updateKembalian);

document.getElementById('search').addEventListener('input', e=>{
  const q = e.target.value.toLowerCase();
  document.querySelectorAll('.product-card').forEach(c=>{
    c.style.display = c.dataset.search.includes(q) ? '' : 'none';
  });
});

document.getElementById('btn-proses').addEventListener('click', async ()=>{
  if(cart.size===0){ toast('Keranjang kosong', 'warning'); return; }
  let total = 0;
  for(const it of cart.values()) total += it.harga*it.qty;
  const bayar = +document.getElementById('bayar').value || 0;
  if(bayar < total){ toast('Pembayaran kurang! Kurang ' + rupiah(total - bayar), 'danger'); return; }
  if(!confirm('Proses transaksi sebesar '+rupiah(total)+'?')) return;

  const btn = document.getElementById('btn-proses');
  btn.disabled = true;
  btn.textContent = 'Memproses...';

  const items = Array.from(cart.entries()).map(([id,it])=>({barang_id:+id,qty:it.qty}));
  const fd = new FormData();
  fd.append('csrf_token', csrf);
  fd.append('items', JSON.stringify(items));
  fd.append('total', total);
  fd.append('bayar', bayar);
  const res = await api('<?= BASE_URL ?>/api/transaksi.php', {method:'POST', body:fd});

  btn.disabled = false;
  btn.textContent = ' Proses Transaksi';

  if(res.ok){
    toast('Transaksi berhasil! ' + res.kode, 'success');
    if(confirm('Cetak struk?')){
      window.open('<?= BASE_URL ?>/pages/pos/struk.php?id='+res.id,'_blank');
    }
    setTimeout(()=>location.reload(), 1000);
  } else {
    toast('Gagal: '+(res.msg||'unknown error'), 'danger');
  }
});
</script>
<?php include __DIR__ . '/../../includes/footer.php'; ?>