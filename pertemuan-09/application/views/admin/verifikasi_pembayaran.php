<?php
require APPPATH . 'views/templates/header.php';
require APPPATH . 'views/templates/sidebar.php';
$e = static fn($v) => htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8');
$rupiah = static fn($v) => 'Rp ' . number_format((float)$v, 0, ',', '.');
?>
<div class="content-wrapper">
<section class="content-header"><h1>Verifikasi Pembayaran <small>Periksa bukti pembayaran DP penyewa</small></h1>
<ol class="breadcrumb"><li><a href="<?= $e(site_url('admin')) ?>">Dashboard</a></li><li class="active">Verifikasi Pembayaran</li></ol></section>
<section class="content">
<?php if (!empty($flash)): ?><div class="alert alert-<?= $e(($flash['type'] ?? '') === 'success' ? 'success' : 'danger') ?> alert-dismissible"><button type="button" class="close" data-dismiss="alert">&times;</button><?= $e($flash['message'] ?? '') ?></div><?php endif; ?>
<div class="box"><div class="box-header with-border"><h3 class="box-title">Daftar Pembayaran DP</h3></div><div class="box-body table-responsive">
<table class="table table-bordered table-striped js-data-table"><thead><tr><th>No</th><th>Kode Bayar</th><th>Kode Sewa</th><th>Penyewa</th><th>Nominal</th><th>Bukti</th><th>Status</th><th>Aksi</th></tr></thead><tbody>
<?php foreach ($pembayaran as $i => $b): ?><tr>
<td><?= (int)$i+1 ?></td><td><?= $e($b['kode_bayar']) ?></td><td><?= $e($b['kode_sewa']) ?></td>
<td><?= $e($b['nm_lngkp'] ?: $b['user_plg']) ?><br><small><?= $e($b['user_plg']) ?></small></td>
<td><?= $e($rupiah($b['nominal'])) ?></td>
<td><?php if (!empty($b['ft_byr'])): ?><a target="_blank" rel="noopener" href="<?= $e(base_url('uploads/pembayaran/' . rawurlencode($b['ft_byr']))) ?>"><img src="<?= $e(base_url('uploads/pembayaran/' . rawurlencode($b['ft_byr']))) ?>" alt="Bukti pembayaran" style="max-width:110px;max-height:85px;object-fit:contain"></a><?php else: ?><span class="text-muted">Belum ada bukti</span><?php endif; ?></td>
<td><span class="label label-<?= $e($b['sttus_byr'] === 'valid' ? 'success' : ($b['sttus_byr'] === 'invalid' ? 'danger' : 'warning')) ?>"><?= $e(strtoupper($b['sttus_byr'])) ?></span></td>
<td style="min-width:150px"><?php if ($b['sttus_byr'] === 'pending' && !empty($b['ft_byr'])): ?>
<form method="post" action="<?= $e(site_url('admin/verifikasi-pembayaran/proses')) ?>" style="display:inline-block">
<input type="hidden" name="_csrf" value="<?= $e($_SESSION['csrf_pembayaran'] ?? '') ?>"><input type="hidden" name="kode_bayar" value="<?= $e($b['kode_bayar']) ?>"><input type="hidden" name="status" value="valid"><button class="btn btn-success btn-xs" onclick="return confirm('Terima pembayaran ini?')">Terima</button></form>
<form method="post" action="<?= $e(site_url('admin/verifikasi-pembayaran/proses')) ?>" style="display:inline-block">
<input type="hidden" name="_csrf" value="<?= $e($_SESSION['csrf_pembayaran'] ?? '') ?>"><input type="hidden" name="kode_bayar" value="<?= $e($b['kode_bayar']) ?>"><input type="hidden" name="status" value="invalid"><button class="btn btn-danger btn-xs" onclick="return confirm('Tolak bukti pembayaran ini?')">Tolak</button></form>
<?php else: ?><span class="text-muted">-</span><?php endif; ?></td>
</tr><?php endforeach; ?></tbody></table></div></div>
</section></div>
<?php require APPPATH . 'views/templates/footer.php'; ?>
