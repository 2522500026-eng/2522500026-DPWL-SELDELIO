<?php
require_once APPPATH . 'models/Pembayaran_model.php';

class Pembayaran_controller extends Controller
{
    private Pembayaran_model $model;

    public function __construct()
    {
        require_once APPPATH . 'helpers/auth_helper.php';
        require_once APPPATH . 'helpers/flash_helper.php';
        $this->model = new Pembayaran_model();
        if (empty($_SESSION['csrf_pembayaran'])) {
            $_SESSION['csrf_pembayaran'] = bin2hex(random_bytes(32));
        }
    }

    private function csrf(): void
    {
        $token = (string)($_POST['_csrf'] ?? '');
        $stored = (string)($_SESSION['csrf_pembayaran'] ?? '');
        if ($stored === '' || !hash_equals($stored, $token)) {
            http_response_code(403);
            exit('Permintaan tidak valid. Muat ulang halaman dan coba kembali.');
        }
    }

    private function tenant(): string
    {
        $user = trim((string)($_SESSION['penyewa_user_plg'] ?? ''));
        if ($user === '') {
            $_SESSION['flash_penyewa_nav'] = 'Silakan login untuk melihat pembayaran.';
            header('Location: ' . site_url('auth/login-penyewa'));
            exit;
        }
        return $user;
    }

    public function index(): void
    {
        $user = $this->tenant();
        if ($_SERVER['REQUEST_METHOD'] !== 'GET') { http_response_code(405); exit('Method Not Allowed'); }
        $this->view('pembayaran/penyewa', [
            'pembayaran' => $this->model->getPembayaranPenyewa($user),
            'flash' => get_flash_message()
        ]);
    }

    public function unggah(): void
    {
        $user = $this->tenant();
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') { http_response_code(405); header('Allow: POST'); exit('Method Not Allowed'); }
        $this->csrf();
        $kode = trim((string)($_POST['kode_bayar'] ?? ''));
        if ($kode === '' || !preg_match('/^[A-Za-z0-9\/_-]{4,40}$/', $kode)) {
            set_flash_message('danger', 'Kode pembayaran tidak valid.');
            header('Location: ' . site_url('pembayaran')); exit;
        }
        $row = $this->model->findForTenant($kode, $user);
        if (!$row || !in_array($row['sttus_byr'], ['pending', 'invalid'], true)) {
            set_flash_message('danger', 'Pembayaran tidak ditemukan atau sudah diverifikasi.');
            header('Location: ' . site_url('pembayaran')); exit;
        }
        if (!isset($_FILES['bukti']) || $_FILES['bukti']['error'] !== UPLOAD_ERR_OK) {
            set_flash_message('danger', 'Pilih file bukti pembayaran terlebih dahulu.');
            header('Location: ' . site_url('pembayaran')); exit;
        }
        $file = $_FILES['bukti'];
        if ($file['size'] > 3 * 1024 * 1024) {
            set_flash_message('danger', 'Ukuran bukti maksimal 3 MB.');
            header('Location: ' . site_url('pembayaran')); exit;
        }
        $tmp = $file['tmp_name'];
        $mime = (new finfo(FILEINFO_MIME_TYPE))->file($tmp);
        $allowed = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'];
        if (!isset($allowed[$mime]) || @getimagesize($tmp) === false) {
            set_flash_message('danger', 'Bukti harus berupa gambar JPG, PNG, atau WEBP yang valid.');
            header('Location: ' . site_url('pembayaran')); exit;
        }
        $folder = dirname(__DIR__, 2) . '/uploads/pembayaran';
        if (!is_dir($folder) && !mkdir($folder, 0755, true) && !is_dir($folder)) {
            set_flash_message('danger', 'Folder penyimpanan bukti tidak tersedia.');
            header('Location: ' . site_url('pembayaran')); exit;
        }
        $nama = 'bukti_' . bin2hex(random_bytes(16)) . '.' . $allowed[$mime];
        if (!move_uploaded_file($tmp, $folder . '/' . $nama)) {
            set_flash_message('danger', 'Bukti pembayaran gagal diunggah.');
            header('Location: ' . site_url('pembayaran')); exit;
        }
        try {
            $this->model->simpanBukti($kode, $user, $nama);
            set_flash_message('success', 'Bukti pembayaran berhasil dikirim dan menunggu verifikasi admin.');
        } catch (Throwable $e) {
            @unlink($folder . '/' . $nama);
            error_log('Unggah bukti pembayaran: ' . $e->getMessage());
            set_flash_message('danger', 'Bukti pembayaran gagal disimpan. Silakan coba kembali.');
        }
        header('Location: ' . site_url('pembayaran')); exit;
    }

    public function admin(): void
    {
        require_admin_login();
        if ($_SERVER['REQUEST_METHOD'] !== 'GET') { http_response_code(405); exit('Method Not Allowed'); }
        $this->view('admin/verifikasi_pembayaran', [
            'username' => $_SESSION['admin_username'],
            'pembayaran' => $this->model->getPembayaranAdmin(),
            'flash' => get_flash_message()
        ]);
    }

    public function verifikasi(): void
    {
        require_admin_login();
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') { http_response_code(405); header('Allow: POST'); exit('Method Not Allowed'); }
        $this->csrf();
        $kode = trim((string)($_POST['kode_bayar'] ?? ''));
        $status = (string)($_POST['status'] ?? '');
        try {
            $this->model->verifikasi($kode, $status);
            set_flash_message('success', $status === 'valid' ? 'Pembayaran dinyatakan valid dan transaksi disetujui.' : 'Pembayaran ditolak. Penyewa dapat mengirim ulang bukti.');
        } catch (Throwable $e) {
            error_log('Verifikasi pembayaran: ' . $e->getMessage());
            set_flash_message('danger', $e->getMessage());
        }
        header('Location: ' . site_url('admin/verifikasi-pembayaran')); exit;
    }
}
