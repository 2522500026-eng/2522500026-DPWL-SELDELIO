<?php
class Pembayaran_model
{
    private mysqli $db;

    public function __construct()
    {
        global $db;
        $this->db = $db;
    }

    public function getPembayaranPenyewa(string $userPlg): array
    {
        $sql = "SELECT b.kode_bayar, b.tgl_wkt_byr, b.ft_byr, b.mtode_byr,
                       b.jns_byr, b.nominal, b.sttus_byr, b.tgl_wkt_ver,
                       b.kode_sewa, s.status_sewa
                FROM t_bayar b
                INNER JOIN t_sewa s ON s.kode_sewa = b.kode_sewa
                WHERE s.user_plg = ? AND b.jns_byr = 'dp'
                ORDER BY b.tgl_wkt_byr DESC";
        $stmt = $this->db->prepare($sql);
        if (!$stmt) throw new RuntimeException('Data pembayaran gagal disiapkan.');
        $stmt->bind_param('s', $userPlg);
        if (!$stmt->execute()) { $stmt->close(); throw new RuntimeException('Data pembayaran gagal dibaca.'); }
        $rows = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
        $stmt->close();
        return $rows;
    }

    public function getPembayaranAdmin(): array
    {
        $sql = "SELECT b.kode_bayar, b.tgl_wkt_byr, b.ft_byr, b.mtode_byr,
                       b.jns_byr, b.nominal, b.sttus_byr, b.tgl_wkt_ver,
                       b.kode_sewa, s.status_sewa, s.user_plg, p.nm_lngkp, p.no_hp
                FROM t_bayar b
                INNER JOIN t_sewa s ON s.kode_sewa = b.kode_sewa
                LEFT JOIN t_penyewa p ON p.user_plg = s.user_plg
                WHERE b.jns_byr = 'dp'
                ORDER BY FIELD(b.sttus_byr, 'pending', 'invalid', 'valid'),
                         b.tgl_wkt_byr DESC";
        $result = $this->db->query($sql);
        if (!$result) throw new RuntimeException('Daftar verifikasi pembayaran gagal dibaca.');
        $rows = $result->fetch_all(MYSQLI_ASSOC);
        $result->free();
        return $rows;
    }

    public function findForTenant(string $kodeBayar, string $userPlg): ?array
    {
        $sql = "SELECT b.kode_bayar, b.ft_byr, b.sttus_byr, b.kode_sewa
                FROM t_bayar b
                INNER JOIN t_sewa s ON s.kode_sewa = b.kode_sewa
                WHERE b.kode_bayar = ? AND s.user_plg = ? AND b.jns_byr = 'dp'
                LIMIT 1";
        $stmt = $this->db->prepare($sql);
        if (!$stmt) throw new RuntimeException('Pembayaran gagal diperiksa.');
        $stmt->bind_param('ss', $kodeBayar, $userPlg);
        if (!$stmt->execute()) { $stmt->close(); throw new RuntimeException('Pembayaran gagal diperiksa.'); }
        $row = $stmt->get_result()->fetch_assoc() ?: null;
        $stmt->close();
        return $row;
    }

    public function simpanBukti(string $kodeBayar, string $userPlg, string $namaFile): bool
    {
        $this->db->begin_transaction();
        try {
            $sql = "SELECT b.sttus_byr, b.kode_sewa
                    FROM t_bayar b
                    INNER JOIN t_sewa s ON s.kode_sewa = b.kode_sewa
                    WHERE b.kode_bayar = ? AND s.user_plg = ? AND b.jns_byr = 'dp'
                    LIMIT 1 FOR UPDATE";
            $stmt = $this->db->prepare($sql);
            if (!$stmt) throw new RuntimeException('Pemeriksaan pembayaran gagal disiapkan.');
            $stmt->bind_param('ss', $kodeBayar, $userPlg);
            if (!$stmt->execute()) { $stmt->close(); throw new RuntimeException('Pemeriksaan pembayaran gagal dijalankan.'); }
            $row = $stmt->get_result()->fetch_assoc();
            $stmt->close();
            if (!$row || !in_array($row['sttus_byr'], ['pending', 'invalid'], true)) {
                throw new RuntimeException('Pembayaran tidak ditemukan atau sudah diverifikasi.');
            }
            $sql = "UPDATE t_bayar SET ft_byr = ?, tgl_wkt_byr = NOW(), sttus_byr = 'pending',
                    tgl_wkt_ver = NULL WHERE kode_bayar = ?";
            $stmt = $this->db->prepare($sql);
            if (!$stmt) throw new RuntimeException('Penyimpanan bukti gagal disiapkan.');
            $stmt->bind_param('ss', $namaFile, $kodeBayar);
            if (!$stmt->execute()) { $stmt->close(); throw new RuntimeException('Penyimpanan bukti gagal.'); }
            $ok = $stmt->affected_rows >= 0;
            $stmt->close();
            $this->db->commit();
            return $ok;
        } catch (Throwable $e) {
            $this->db->rollback();
            throw $e;
        }
    }

    public function verifikasi(string $kodeBayar, string $status): bool
    {
        if (!in_array($status, ['valid', 'invalid'], true)) {
            throw new InvalidArgumentException('Status verifikasi tidak valid.');
        }
        $this->db->begin_transaction();
        try {
            $sql = "SELECT b.sttus_byr, b.ft_byr, b.kode_sewa
                    FROM t_bayar b
                    WHERE b.kode_bayar = ? AND b.jns_byr = 'dp'
                    LIMIT 1 FOR UPDATE";
            $stmt = $this->db->prepare($sql);
            if (!$stmt) throw new RuntimeException('Pemeriksaan pembayaran gagal disiapkan.');
            $stmt->bind_param('s', $kodeBayar);
            if (!$stmt->execute()) { $stmt->close(); throw new RuntimeException('Pemeriksaan pembayaran gagal dijalankan.'); }
            $row = $stmt->get_result()->fetch_assoc();
            $stmt->close();
            if (!$row || empty($row['ft_byr']) || $row['sttus_byr'] !== 'pending') {
                throw new RuntimeException('Pembayaran tidak memiliki bukti atau sudah diproses.');
            }
            $stmt = $this->db->prepare("UPDATE t_bayar SET sttus_byr = ?, tgl_wkt_ver = NOW() WHERE kode_bayar = ? AND sttus_byr = 'pending'");
            if (!$stmt) throw new RuntimeException('Pembaruan status pembayaran gagal disiapkan.');
            $stmt->bind_param('ss', $status, $kodeBayar);
            if (!$stmt->execute()) { $stmt->close(); throw new RuntimeException('Pembaruan status pembayaran gagal.'); }
            if ($stmt->affected_rows !== 1) { $stmt->close(); throw new RuntimeException('Status pembayaran sudah berubah.'); }
            $stmt->close();

            // Transaksi disetujui hanya jika DP valid. Jika ditolak, transaksi tetap diajukan
            // agar penyewa dapat mengirim ulang bukti pembayaran yang benar.
            if ($status === 'valid') {
                $stmt = $this->db->prepare("UPDATE t_sewa SET status_sewa = 'disetujui' WHERE kode_sewa = ? AND status_sewa = 'diajukan'");
                if (!$stmt) throw new RuntimeException('Pembaruan status sewa gagal disiapkan.');
                $stmt->bind_param('s', $row['kode_sewa']);
                if (!$stmt->execute()) { $stmt->close(); throw new RuntimeException('Pembaruan status sewa gagal.'); }
                $stmt->close();
            }
            $this->db->commit();
            return true;
        } catch (Throwable $e) {
            $this->db->rollback();
            throw $e;
        }
    }
}
