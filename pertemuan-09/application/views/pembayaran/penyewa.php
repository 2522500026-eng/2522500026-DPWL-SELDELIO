<?php
require APPPATH . 'views/katalog/header.php';
$e = static fn($v) => htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8');
$rupiah = static fn($v) => 'Rp ' . number_format((float)$v, 0, ',', '.');
require APPPATH . 'views/katalog/navbar.php';
?>
<style>
.payment-hero{background:linear-gradient(120deg,#198754,#46ad75);padding:42px 0;color:#fff}
.payment-hero h1{font-size:30px;font-weight:700;margin:0 0 8px}
.payment-hero p{margin:0;color:rgba(255,255,255,.9)}
.payment-section{padding:42px 0 64px;min-height:330px;background:#f7f9fb}
.payment-card{background:#fff;border:1px solid #e8edf1;border-radius:14px;box-shadow:0 8px 24px rgba(30,45,60,.06);overflow:hidden}
.payment-card-head{padding:22px 24px;border-bottom:1px solid #edf0f2;display:flex;justify-content:space-between;align-items:center;gap:12px}
.payment-card-head h2{font-size:19px;font-weight:700;color:#212529;margin:0}
.payment-card-head p{font-size:13px;color:#78838d;margin:5px 0 0}
.payment-table-wrap{padding:0 22px 22px}
.payment-table{margin:0;vertical-align:middle}
.payment-table thead th{background:#f4f7f6;color:#34423a;font-size:13px;font-weight:700;text-transform:uppercase;letter-spacing:.03em;padding:15px 12px;border-bottom:1px solid #e3e9e5;white-space:nowrap}
.payment-table tbody td{padding:16px 12px;font-size:14px;color:#39434b;border-color:#edf0f2}
.payment-code{font-weight:600;color:#26352c;white-space:nowrap}
.payment-amount{font-weight:700;color:#198754;white-space:nowrap}
.payment-status{display:inline-block;border-radius:30px;padding:6px 11px;font-size:11px;font-weight:700;letter-spacing:.04em}
.payment-status.pending{background:#fff3cd;color:#856404}
.payment-status.valid{background:#d1e7dd;color:#0f5132}
.payment-status.invalid{background:#f8d7da;color:#842029}
.payment-upload{min-width:220px;max-width:280px}
.payment-upload .form-control{font-size:12px;border-radius:7px}
.payment-upload small{display:block;margin-top:5px;font-size:11px}
.payment-upload .btn{border-radius:7px;padding:7px 14px;font-weight:600}
.payment-empty{padding:48px 20px;text-align:center;color:#718096}
.payment-empty .empty-icon{width:58px;height:58px;display:grid;place-items:center;border-radius:50%;background:#eaf5ef;color:#198754;font-size:26px;margin:0 auto 15px}
.payment-empty h3{font-size:17px;color:#344054;font-weight:700;margin-bottom:7px}
.payment-empty p{font-size:13px;margin:0}
.payment-alert{margin:22px 24px 0;border-radius:9px}
@media(max-width:767.98px){
 .payment-hero{padding:30px 0}.payment-hero h1{font-size:25px}
 .payment-section{padding:25px 0 40px}
 .payment-card-head{padding:18px;align-items:flex-start}
 .payment-table-wrap{padding:0 12px 14px}
 .payment-table{min-width:900px}
 .payment-empty{padding:36px 15px}
}
</style>
<section class="payment-hero">
 <div class="container">
  <h1>Pembayaran DP</h1>
  <p>Kelola tagihan dan unggah bukti transfer uang muka untuk transaksi sewa Anda.</p>
 </div>
</section>
<section class="payment-section">
 <div class="container">
  <div class="payment-card">
   <div class="payment-card-head">
    <div><h2>Daftar Tagihan Pembayaran</h2><p>Pantau status pembayaran uang muka kendaraan Anda.</p></div>
   </div>
   <?php if (!empty($flash)): ?>
    <div class="alert alert-<?= $e(($flash['type'] ?? '') === 'success' ? 'success' : 'danger') ?> payment-alert"><?= $e($flash['message'] ?? '') ?></div>
   <?php endif; ?>
   <?php if (empty($pembayaran)): ?>
    <div class="payment-empty">
     <div class="empty-icon">▤</div>
     <h3>Belum ada tagihan DP</h3>
     <p>Tagihan pembayaran akan muncul di sini setelah Anda melakukan checkout kendaraan.</p>
     <a href="<?= $e(site_url('katalog')) ?>#katalog" class="btn btn-success btn-sm mt-3">Lihat Katalog Kendaraan</a>
    </div>
   <?php else: ?>
    <div class="table-responsive payment-table-wrap">
     <table class="table payment-table">
      <thead><tr><th>Kode Bayar</th><th>Kode Sewa</th><th>Nominal DP</th><th>Status</th><th>Bukti</th><th>Unggah / Kirim Ulang</th></tr></thead>
      <tbody>
      <?php foreach ($pembayaran as $b): ?>
       <tr>
        <td class="payment-code"><?= $e($b['kode_bayar']) ?></td>
        <td class="payment-code"><?= $e($b['kode_sewa']) ?></td>
        <td class="payment-amount"><?= $e($rupiah($b['nominal'])) ?></td>
        <td><span class="payment-status <?= $e($b['sttus_byr']) ?>"><?= $e(strtoupper($b['sttus_byr'])) ?></span></td>
        <td><?php if (!empty($b['ft_byr'])): ?><a class="text-success fw-bold" target="_blank" rel="noopener" href="<?= $e(base_url('uploads/pembayaran/' . rawurlencode($b['ft_byr']))) ?>">Lihat bukti</a><?php else: ?><span class="text-muted">Belum diunggah</span><?php endif; ?></td>
        <td>
         <?php if (in_array($b['sttus_byr'], ['pending','invalid'], true)): ?>
          <form class="payment-upload" method="post" enctype="multipart/form-data" action="<?= $e(site_url('pembayaran/unggah')) ?>">
           <input type="hidden" name="_csrf" value="<?= $e($_SESSION['csrf_pembayaran'] ?? '') ?>">
           <input type="hidden" name="kode_bayar" value="<?= $e($b['kode_bayar']) ?>">
           <input class="form-control form-control-sm mb-1" type="file" name="bukti" accept="image/jpeg,image/png,image/webp" required>
           <small class="text-muted">JPG, PNG, atau WEBP · Maks. 3 MB</small>
           <button class="btn btn-success btn-sm mt-2" type="submit">Kirim Bukti</button>
          </form>
         <?php else: ?><span class="text-muted">Sudah diverifikasi</span><?php endif; ?>
        </td>
       </tr>
      <?php endforeach; ?>
      </tbody>
     </table>
    </div>
   <?php endif; ?>
  </div>
 </div>
</section>
<?php require APPPATH . 'views/katalog/footer.php'; ?>
