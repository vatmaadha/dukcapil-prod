<?php
/** Sistem Informasi Pelayanan Administrasi Kependudukan (SIP-DUKCAPIL)
 *  Arsitektur 1 File PHP (HTML + CSS + JS + PDO JOIN), 8 Tabel Relasional.
 *  Navigasi multi-halaman berbasis Sidebar: Dashboard, Permohonan Layanan, Data Penduduk, Kartu Keluarga, Master Data. */
session_start();
$DB = ['host' => 'localhost', 'name' => 'project_dispendukcapil', 'user' => 'root', 'pass' => ''];
$APP = [
    'kode'    => 'SIP-DUKCAPIL',
    'instansi'=> 'Dinas Kependudukan & Pencatatan Sipil',
    'kota'    => 'Pemerintah Kota Surabaya',
    'loket'   => 'Loket Pelayanan Terpadu · Gedung Siola',
    'tahun'   => '2026'
];
$JK         = ['Laki-laki', 'Perempuan'];
$STATUS_DOK = ['Diajukan', 'Menunggu Verifikasi', 'Diproses', 'Revisi Berkas', 'Selesai', 'Ditolak'];
$STATUS_VER = ['Belum Dicek', 'Valid', 'Tidak Valid'];

try {
    $pdo = new PDO(
        "mysql:host={$DB['host']};dbname={$DB['name']};charset=utf8mb4",
        $DB['user'],
        $DB['pass'],
        [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC]
    );
} catch (PDOException $e) {
    die('<div style="font-family:sans-serif;max-width:520px;margin:40px auto;padding:20px;border:1px solid #f5c2c7;background:#f8d7da;color:#842029;border-radius:10px"><b>Koneksi Database Gagal</b><p>Pastikan database <code>project_dispendukcapil</code> sudah di-import.</p><small>' . htmlspecialchars($e->getMessage()) . '</small></div>');
}

class FieldError extends Exception {
    public $field;
    function __construct($msg, $field = '') { parent::__construct($msg); $this->field = $field; }
}
// Kolom tambahan untuk verifikasi berkas (jalankan upgrade_db.sql)
try {
    $pdo->query('SELECT status_verifikasi FROM berkas_permohonan LIMIT 1');
} catch (PDOException $e) {
    die('<div style="font-family:sans-serif;max-width:520px;margin:40px auto;padding:20px;border:1px solid #fcd34d;background:#fef3c7;border-radius:10px"><b>Database belum diperbarui</b><p>Import file <code>upgrade_db.sql</code> ke database <code>project_dispendukcapil</code> melalui phpMyAdmin, lalu muat ulang halaman.</p></div>');
}
// Relasi petugas dengan layanan sesuai jabatan (jalankan upgrade_petugas.sql)
try {
    $pdo->query('SELECT id_petugas FROM petugas_layanan LIMIT 1');
} catch (PDOException $e) {
    die('<div style="font-family:sans-serif;max-width:520px;margin:40px auto;padding:20px;border:1px solid #fcd34d;background:#fef3c7;border-radius:10px"><b>Database belum diperbarui</b><p>Import file <code>upgrade_petugas.sql</code> melalui phpMyAdmin, lalu muat ulang halaman.</p></div>');
}
if (empty($_SESSION['csrf'])) $_SESSION['csrf'] = bin2hex(random_bytes(16));

// ====== QUERY JOIN SERVER-SIDE ======
$STATUS_AKHIR = "(SELECT sp.status FROM status_permohonan sp WHERE sp.id_permohonan = pm.id_permohonan ORDER BY sp.tanggal_status DESC, sp.id_status DESC LIMIT 1)";
$Q = [
    'penduduk' => "SELECT p.id_penduduk, p.nik, p.nama AS nama_lengkap, p.tanggal_lahir, p.jenis_kelamin, p.id_kk,
                          kk.nomor_kk AS no_kk, a.id_alamat AS id_wilayah, a.nama_jalan, a.rt, a.rw,
                          a.kelurahan AS nama_desa, a.kecamatan AS nama_kecamatan
                   FROM penduduk p
                   INNER JOIN kartu_keluarga kk ON kk.id_kk = p.id_kk
                   INNER JOIN alamat a ON a.id_alamat = kk.id_alamat
                   ORDER BY kk.nomor_kk, p.tanggal_lahir, p.nama",

    'kk'       => "SELECT kk.id_kk, kk.nomor_kk AS no_kk, a.id_alamat AS id_wilayah, a.nama_jalan, a.rt, a.rw,
                          a.kelurahan AS nama_desa, a.kecamatan AS nama_kecamatan
                   FROM kartu_keluarga kk
                   INNER JOIN alamat a ON a.id_alamat = kk.id_alamat
                   ORDER BY kk.nomor_kk",

    'permohonan' => "SELECT pm.id_permohonan, pm.id_layanan, pm.id_petugas AS nip_petugas, pm.tanggal_pengajuan,
                            $STATUS_AKHIR AS status_dokumen,
                            (SELECT MAX(s2.tanggal_status) FROM status_permohonan s2 WHERE s2.id_permohonan = pm.id_permohonan AND s2.status = 'Selesai') AS tanggal_selesai,
                            (SELECT MAX(d.nomor_dokumen) FROM dokumen_kependudukan d WHERE d.id_permohonan = pm.id_permohonan) AS nomor_dokumen,
                            p.nik AS nik_pemohon, p.nama AS nama_pemohon, kk.nomor_kk AS no_kk,
                            jl.nama_layanan, pt.nama_petugas
                     FROM permohonan pm
                     INNER JOIN penduduk p ON p.id_penduduk = pm.id_penduduk
                     INNER JOIN kartu_keluarga kk ON kk.id_kk = p.id_kk
                     INNER JOIN jenis_layanan jl ON jl.id_layanan = pm.id_layanan
                     INNER JOIN petugas pt ON pt.id_petugas = pm.id_petugas
                     ORDER BY pm.tanggal_pengajuan DESC, pm.id_permohonan DESC",

    'berkas'   => "SELECT b.id_permohonan, b.id_persyaratan AS id_syarat, b.nama_file AS file_unggah, b.status_verifikasi,
                          d.nama_dokumen AS nama_syarat
                   FROM berkas_permohonan b
                   INNER JOIN dokumen_persyaratan d ON d.id_persyaratan = b.id_persyaratan
                   ORDER BY b.id_permohonan, b.id_persyaratan",

    'petugas'  => "SELECT pt.id_petugas AS nip_petugas, pt.nama_petugas, pt.jabatan,
                          COUNT(pm.id_permohonan) AS total_tangani,
                          COALESCE(SUM(CASE WHEN $STATUS_AKHIR = 'Selesai' THEN 1 ELSE 0 END), 0) AS total_selesai
                   FROM petugas pt
                   LEFT JOIN permohonan pm ON pm.id_petugas = pt.id_petugas
                   GROUP BY pt.id_petugas, pt.nama_petugas, pt.jabatan
                   ORDER BY pt.nama_petugas",

    'wilayah'  => "SELECT a.id_alamat AS id_wilayah, a.nama_jalan, a.rt, a.rw, a.kelurahan AS nama_desa, a.kecamatan AS nama_kecamatan,
                          COUNT(kk.id_kk) AS jml_kk
                   FROM alamat a
                   LEFT JOIN kartu_keluarga kk ON kk.id_alamat = a.id_alamat
                   GROUP BY a.id_alamat, a.nama_jalan, a.rt, a.rw, a.kelurahan, a.kecamatan
                   ORDER BY a.kecamatan, a.kelurahan, a.nama_jalan",

    'layanan'  => "SELECT jl.id_layanan, jl.nama_layanan, jl.deskripsi, COUNT(pm.id_permohonan) AS jml_permohonan
                   FROM jenis_layanan jl
                   LEFT JOIN permohonan pm ON pm.id_layanan = jl.id_layanan
                   GROUP BY jl.id_layanan, jl.nama_layanan, jl.deskripsi
                   ORDER BY jl.id_layanan",

    'syarat'   => "SELECT d.id_persyaratan AS id_syarat, d.nama_dokumen AS nama_syarat, COUNT(b.id_berkas) AS jml_dipakai
                   FROM dokumen_persyaratan d
                   LEFT JOIN berkas_permohonan b ON b.id_persyaratan = d.id_persyaratan
                   GROUP BY d.id_persyaratan, d.nama_dokumen
                   ORDER BY d.id_persyaratan"
];

function h($s) { return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8'); }
function q($pdo, $sql, $p = []) { $s = $pdo->prepare($sql); $s->execute($p); return $s; }
function bolehTangani($pdo, $idPetugas, $idLayanan) {
    return (bool)q($pdo, 'SELECT COUNT(*) FROM petugas_layanan WHERE id_petugas=? AND id_layanan=?', [$idPetugas, $idLayanan])->fetchColumn();
}
function ints($r, $keys) { foreach ($keys as $c) if (isset($r[$c]) && $r[$c] !== null) $r[$c] = (int)$r[$c]; return $r; }

// ====== PROSES AKSI POST ======
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $flash = ['ok', 'Data berhasil disimpan.'];
    $reopen = $formErr = $notice = null;
    $uploaded = [];
    $navBack = $_POST['nav_back'] ?? '';
    $formType = '';
    $oldData = [];

    try {
        if (!$_POST && (int)($_SERVER['CONTENT_LENGTH'] ?? 0) > 0) {
            $navBack = 'permohonan';
            throw new Exception('Ukuran total berkas terlalu besar. Perkecil file lalu coba lagi.');
        }
        if (!hash_equals($_SESSION['csrf'], $_POST['csrf'] ?? '')) {
            throw new Exception('Token keamanan tidak valid, muat ulang halaman.');
        }
        $act = $_POST['action'] ?? '';

        // CRUD PENDUDUK
        if ($act === 'pdd_create' || $act === 'pdd_update') {
            $formType = 'pdd';
            $navBack = 'penduduk';
            $oldNik = trim($_POST['old_nik'] ?? '');
            $nik    = trim($_POST['nik'] ?? '');
            $noKk   = trim($_POST['no_kk'] ?? '');
            $nama   = trim($_POST['nama_lengkap'] ?? '');
            $lahir  = $_POST['tanggal_lahir'] ?? '';
            $jk     = $_POST['jenis_kelamin'] ?? '';
            $oldData = ['mode' => $act === 'pdd_update' ? 'edit' : 'add', 'old_nik' => $oldNik, 'nik' => $nik, 'no_kk' => $noKk, 'nama_lengkap' => $nama, 'tanggal_lahir' => $lahir, 'jenis_kelamin' => $jk];

            $idKk = q($pdo, 'SELECT id_kk FROM kartu_keluarga WHERE nomor_kk=?', [$noKk])->fetchColumn();
            $tgl  = DateTime::createFromFormat('Y-m-d', $lahir);
            foreach ([
                [!preg_match('/^\d{16}$/', $nik), 'NIK wajib terdiri dari 16 digit angka.', 'nik'],
                [!$idKk, 'Nomor Kartu Keluarga tidak valid.', 'no_kk'],
                [$nama === '', 'Nama lengkap wajib diisi.', 'nama_lengkap'],
                [!$tgl || $tgl->format('Y-m-d') !== $lahir || $lahir > date('Y-m-d'), 'Tanggal lahir tidak valid.', 'tanggal_lahir'],
                [!in_array($jk, $JK, true), 'Jenis kelamin tidak valid.', 'jenis_kelamin']
            ] as [$bad, $msg, $fld]) {
                if ($bad) throw new FieldError($msg, $fld);
            }

            if ($act === 'pdd_create') {
                q($pdo, 'INSERT INTO penduduk (nik, nama, tanggal_lahir, jenis_kelamin, id_kk) VALUES (?,?,?,?,?)', [$nik, $nama, $lahir, $jk, $idKk]);
                $flash = ['ok', "Penduduk $nama ($nik) berhasil didaftarkan."];
            } else {
                q($pdo, 'UPDATE penduduk SET nik=?, nama=?, tanggal_lahir=?, jenis_kelamin=?, id_kk=? WHERE nik=?', [$nik, $nama, $lahir, $jk, $idKk, $oldNik]);
                $flash = ['ok', "Data penduduk $nama berhasil diperbarui."];
            }

        } elseif ($act === 'pdd_delete') {
            $navBack = 'penduduk';
            $idP = q($pdo, 'SELECT id_penduduk FROM penduduk WHERE nik=?', [trim($_POST['nik'] ?? '')])->fetchColumn();
            if (!$idP) throw new Exception('Data penduduk tidak ditemukan.');
            $pdo->beginTransaction();
            foreach (['berkas_permohonan', 'status_permohonan', 'dokumen_kependudukan'] as $t) {
                q($pdo, "DELETE FROM $t WHERE id_permohonan IN (SELECT id_permohonan FROM permohonan WHERE id_penduduk=?)", [$idP]);
            }
            q($pdo, 'DELETE FROM permohonan WHERE id_penduduk=?', [$idP]);
            q($pdo, 'DELETE FROM penduduk WHERE id_penduduk=?', [$idP]);
            $pdo->commit();
            $flash = ['ok', 'Data penduduk beserta permohonannya dihapus.'];

        // TAMBAH KARTU KELUARGA
        } elseif ($act === 'kk_create') {
            $formType = 'kk';
            $navBack = 'kk';
            $noKk = trim($_POST['no_kk'] ?? '');
            $idWil = (int)($_POST['id_wilayah'] ?? 0);
            $oldData = ['no_kk' => $noKk, 'id_wilayah' => $idWil];

            $wilOk = q($pdo, 'SELECT COUNT(*) FROM alamat WHERE id_alamat=?', [$idWil])->fetchColumn();
            foreach ([
                [!preg_match('/^\d{16}$/', $noKk), 'Nomor KK wajib 16 digit angka.', 'no_kk'],
                [!$wilOk, 'Alamat tidak valid.', 'id_wilayah']
            ] as [$bad, $msg, $fld]) {
                if ($bad) throw new FieldError($msg, $fld);
            }
            q($pdo, 'INSERT INTO kartu_keluarga (nomor_kk, id_alamat) VALUES (?,?)', [$noKk, $idWil]);
            $flash = ['ok', "Kartu Keluarga $noKk berhasil disimpan."];

        // PERMOHONAN LAYANAN + BERKAS SYARAT (M:N)
        } elseif ($act === 'pm_create') {
            $navBack = 'permohonan';
            $nikPemohon = trim($_POST['nik_pemohon'] ?? '');
            $idLayanan  = (int)($_POST['id_layanan'] ?? 0);
            $idPetugas  = (int)($_POST['nip_petugas'] ?? 0);
            $syaratIds  = array_values(array_unique(array_filter(array_map('intval', (array)($_POST['syarat'] ?? [])))));
            $files      = $_FILES['berkas'] ?? [];

            $idP = q($pdo, 'SELECT id_penduduk FROM penduduk WHERE nik=?', [$nikPemohon])->fetchColumn();
            if (!$idP) throw new Exception('NIK pemohon tidak terdaftar.');
            if (!q($pdo, 'SELECT COUNT(*) FROM jenis_layanan WHERE id_layanan=?', [$idLayanan])->fetchColumn()) throw new Exception('Jenis layanan tidak valid.');
            if (!q($pdo, 'SELECT COUNT(*) FROM petugas WHERE id_petugas=?', [$idPetugas])->fetchColumn()) throw new Exception('Pilih petugas penerima.');
            if (!bolehTangani($pdo, $idPetugas, $idLayanan)) throw new Exception('Jabatan petugas tidak sesuai dengan jenis layanan.');
            if (!$syaratIds) throw new Exception('Pilih minimal satu berkas persyaratan.');

            $pdo->beginTransaction();
            q($pdo, 'INSERT INTO permohonan (id_penduduk, id_layanan, id_petugas, tanggal_pengajuan) VALUES (?,?,?,?)',
              [$idP, $idLayanan, $idPetugas, date('Y-m-d')]);
            $newPmId = (int)$pdo->lastInsertId();

            q($pdo, 'INSERT INTO status_permohonan (id_permohonan, status, tanggal_status) VALUES (?,?,?)', [$newPmId, 'Menunggu Verifikasi', date('Y-m-d')]);

            foreach ($syaratIds as $sid) {
                $err = $files['error'][$sid] ?? UPLOAD_ERR_NO_FILE;
                if ($err === UPLOAD_ERR_NO_FILE) throw new Exception('Unggah file untuk semua syarat yang dicentang.');
                if ($err === UPLOAD_ERR_INI_SIZE || ($files['size'][$sid] ?? 0) > 2 * 1024 * 1024) throw new Exception('Ukuran tiap file maksimal 2 MB.');
                if ($err !== UPLOAD_ERR_OK) throw new Exception('File gagal diunggah, silakan coba lagi.');
                $tmp  = $files['tmp_name'][$sid];
                $ext  = strtolower(pathinfo($files['name'][$sid], PATHINFO_EXTENSION));
                $tipe = ['pdf' => 'application/pdf', 'jpg' => 'image/jpeg', 'jpeg' => 'image/jpeg', 'png' => 'image/png'];
                if (!isset($tipe[$ext]) || (new finfo(FILEINFO_MIME_TYPE))->file($tmp) !== $tipe[$ext]) throw new Exception('File harus berupa PDF, JPG, atau PNG yang valid.');
                $dir = __DIR__ . '/uploads';
                if (!is_dir($dir) && !mkdir($dir, 0755, true)) throw new Exception('Folder uploads tidak dapat dibuat.');
                $namaFile = "pm{$newPmId}_{$sid}_" . bin2hex(random_bytes(6)) . ".$ext";
                if (!move_uploaded_file($tmp, "$dir/$namaFile")) throw new Exception('Gagal menyimpan file ke folder uploads.');
                $uploaded[] = "$dir/$namaFile";
                q($pdo, 'INSERT INTO berkas_permohonan (id_permohonan, id_persyaratan, nama_file, status_verifikasi) VALUES (?,?,?,?)',
                  [$newPmId, $sid, $namaFile, 'Belum Dicek']);
            }
            $pdo->commit();
            $uploaded = [];
            $notice = ['wait', 'Menunggu Verifikasi', "Permohonan #$newPmId berhasil diajukan."];
            $flash = null;

        // VERIFIKASI BERKAS SYARAT
        } elseif ($act === 'berkas_verif') {
            $navBack = 'permohonan';
            $pmId = (int)($_POST['id_permohonan'] ?? 0);
            $sId  = (int)($_POST['id_syarat'] ?? 0);
            $st   = $_POST['status_verifikasi'] ?? '';
            if (!in_array($st, $STATUS_VER, true)) throw new Exception('Status verifikasi tidak valid.');

            $reopen = ['pm', $pmId];
            q($pdo, 'UPDATE berkas_permohonan SET status_verifikasi=? WHERE id_permohonan=? AND id_persyaratan=?', [$st, $pmId, $sId]);
            if ($st !== 'Valid') {
                $kini = q($pdo, 'SELECT status FROM status_permohonan WHERE id_permohonan=? ORDER BY tanggal_status DESC, id_status DESC LIMIT 1', [$pmId])->fetchColumn();
                if ($kini === 'Selesai') q($pdo, 'INSERT INTO status_permohonan (id_permohonan, status, tanggal_status) VALUES (?,?,?)', [$pmId, 'Revisi Berkas', date('Y-m-d')]);
            }
            $flash = ['ok', 'Status verifikasi berkas diperbarui.'];

        // UPDATE STATUS DOKUMEN (VALIDASI WAJIB VALID SEBELUM SELESAI)
        } elseif ($act === 'pm_status') {
            $navBack = 'permohonan';
            $pmId = (int)($_POST['id_permohonan'] ?? 0);
            $st   = $_POST['status_dokumen'] ?? '';
            $idPt = (int)($_POST['nip_petugas'] ?? 0);
            if (!in_array($st, $STATUS_DOK, true)) throw new Exception('Status dokumen tidak valid.');
            $reopen = ['pm', $pmId];
            if (!q($pdo, 'SELECT COUNT(*) FROM petugas WHERE id_petugas=?', [$idPt])->fetchColumn()) throw new Exception('Pilih petugas verifikator.');
            $pm = q($pdo, 'SELECT pm.id_layanan, a.id_alamat FROM permohonan pm INNER JOIN penduduk p ON p.id_penduduk=pm.id_penduduk INNER JOIN kartu_keluarga kk ON kk.id_kk=p.id_kk INNER JOIN alamat a ON a.id_alamat=kk.id_alamat WHERE pm.id_permohonan=?', [$pmId])->fetch();
            if (!$pm) throw new Exception('Permohonan tidak ditemukan.');
            if (!bolehTangani($pdo, $idPt, $pm['id_layanan'])) throw new Exception('Jabatan petugas tidak sesuai dengan jenis layanan.');
            $kini = q($pdo, 'SELECT status FROM status_permohonan WHERE id_permohonan=? ORDER BY tanggal_status DESC, id_status DESC LIMIT 1', [$pmId])->fetchColumn();
            if ($st === 'Selesai' && $kini !== 'Selesai') {
                $cek = q($pdo, "SELECT COUNT(*) AS total, SUM(CASE WHEN status_verifikasi='Valid' THEN 1 ELSE 0 END) AS valid_cnt FROM berkas_permohonan WHERE id_permohonan=?", [$pmId])->fetch();
                if ((int)$cek['total'] === 0 || (int)$cek['valid_cnt'] < (int)$cek['total']) throw new Exception('Verifikasi gagal: seluruh berkas syarat harus berstatus Valid sebelum status Selesai.');
            }
            $pdo->beginTransaction();
            q($pdo, 'UPDATE permohonan SET id_petugas=? WHERE id_permohonan=?', [$idPt, $pmId]);
            if ($st !== $kini) q($pdo, 'INSERT INTO status_permohonan (id_permohonan, status, tanggal_status) VALUES (?,?,?)', [$pmId, $st, date('Y-m-d')]);
            if ($st === 'Selesai' && !q($pdo, 'SELECT COUNT(*) FROM dokumen_kependudukan WHERE id_permohonan=?', [$pmId])->fetchColumn()) {
                $kode = [1 => 'KTP', 2 => 'KK', 3 => 'AKL', 4 => 'AKM', 5 => 'SKP'][(int)$pm['id_layanan']] ?? 'DOK';
                $nomor = sprintf('%s-%s-%03d', $kode, date('Ymd'), $pmId);
                q($pdo, 'INSERT INTO dokumen_kependudukan (id_permohonan, nomor_dokumen, tanggal_terbit) VALUES (?,?,?)', [$pmId, $nomor, date('Y-m-d')]);
            }
            $pdo->commit();
            $flash = ['ok', "Status permohonan #$pmId disimpan: $st."];

        // MASTER DATA QUICK ADD
        } elseif ($act === 'master_add') {
            $navBack = 'master';
            $tbl = $_POST['tbl'] ?? '';
            $v = fn($k) => trim($_POST[$k] ?? '');
            $wajib = function (array $keys) use ($v) {
                foreach ($keys as $k) if ($v($k) === '') throw new Exception('Semua isian bertanda * wajib diisi.');
                return array_map($v, $keys);
            };
            if ($tbl === 'wilayah') {
                q($pdo, 'INSERT INTO alamat (nama_jalan, rt, rw, kelurahan, kecamatan) VALUES (?,?,?,?,?)', $wajib(['nama_jalan', 'rt', 'rw', 'kelurahan', 'kecamatan']));
                $flash = ['ok', 'Alamat baru ditambahkan.'];
            } elseif ($tbl === 'layanan') {
                [$nm] = $wajib(['nama_layanan']);
                $ids = array_unique(array_map('intval', (array)($_POST['relasi'] ?? [])));
                if (!$ids) throw new Exception('Pilih minimal satu petugas untuk layanan ini.');
                $pdo->beginTransaction();
                q($pdo, 'INSERT INTO jenis_layanan (nama_layanan, deskripsi) VALUES (?,?)', [$nm, $v('deskripsi') ?: null]);
                $baru = $pdo->lastInsertId();
                foreach ($ids as $i) q($pdo, 'INSERT INTO petugas_layanan (id_petugas, id_layanan) VALUES (?,?)', [$i, $baru]);
                $pdo->commit();
                $flash = ['ok', "Jenis layanan \"$nm\" ditambahkan."];
            } elseif ($tbl === 'syarat') {
                [$nm] = $wajib(['nama_dokumen']);
                q($pdo, 'INSERT INTO dokumen_persyaratan (nama_dokumen) VALUES (?)', [$nm]);
                $flash = ['ok', "Dokumen persyaratan \"$nm\" ditambahkan."];
            } elseif ($tbl === 'petugas') {
                $isi = $wajib(['nama_petugas', 'jabatan']);
                $ids = array_unique(array_map('intval', (array)($_POST['relasi'] ?? [])));
                if (!$ids) throw new Exception('Pilih minimal satu layanan sesuai jabatan petugas.');
                $pdo->beginTransaction();
                q($pdo, 'INSERT INTO petugas (nama_petugas, jabatan) VALUES (?,?)', $isi);
                $baru = $pdo->lastInsertId();
                foreach ($ids as $i) q($pdo, 'INSERT INTO petugas_layanan (id_petugas, id_layanan) VALUES (?,?)', [$baru, $i]);
                $pdo->commit();
                $flash = ['ok', 'Petugas berhasil ditambahkan.'];
            }
        }
    } catch (PDOException $e) {
        if ($pdo->inTransaction()) $pdo->rollBack();
        if ($formType && $e->getCode() === '23000') {
            $fld = $formType === 'pdd' ? 'nik' : 'no_kk';
            $lbl = $formType === 'pdd' ? 'NIK' : 'Nomor KK';
            $formErr = ['type' => $formType, 'field' => $fld, 'msg' => "$lbl tersebut sudah terdaftar.", 'old' => $oldData];
            $flash = null;
        } else {
            $flash = ['err', 'Kesalahan database: ' . $e->getMessage()];
        }
    } catch (FieldError $e) {
        if ($pdo->inTransaction()) $pdo->rollBack();
        $formErr = ['type' => $formType, 'field' => $e->field, 'msg' => $e->getMessage(), 'old' => $oldData];
        $flash = null;
    } catch (Exception $e) {
        if ($pdo->inTransaction()) $pdo->rollBack();
        $flash = ['err', $e->getMessage()];
    }

    foreach ($uploaded as $f) if (is_file($f)) unlink($f); // bersihkan jika gagal

    // Semua input/update yang berhasil: tampilkan notifikasi di atas dan tutup form
    if ($flash && $flash[0] === 'ok' && ($act ?? '') === 'berkas_verif') {
        // Validasi berkas: form tetap terbuka, pesan berhasil tampil di dalam form
        $_SESSION['modalok'] = 'Berhasil. ' . $flash[1];
        $flash = null;
    } elseif ($flash && $flash[0] === 'ok') {
        $notice = ['ok', 'Berhasil', $flash[1]];
        $flash = $reopen = null;
    }
    if ($notice) $_SESSION['notice'] = $notice;
    if ($formErr) $_SESSION['formerr'] = $formErr; else unset($_SESSION['formerr']);
    if ($flash) $_SESSION['flash'] = $flash;
    if ($reopen) $_SESSION['reopen'] = $reopen;
    if ($navBack) $_SESSION['navback'] = $navBack;
    header('Location: ' . strtok($_SERVER['REQUEST_URI'], '?'));
    exit;
}

$flash = $_SESSION['flash'] ?? null;
$reopen = $_SESSION['reopen'] ?? null;
$formErr = $_SESSION['formerr'] ?? null;
$navBack = $_SESSION['navback'] ?? '';
$notice = $_SESSION['notice'] ?? null;
$modalOk = $_SESSION['modalok'] ?? null;
unset($_SESSION['notice'], $_SESSION['modalok']);
unset($_SESSION['flash'], $_SESSION['reopen'], $_SESSION['formerr'], $_SESSION['navback']);

// ====== EKSEKUSI QUERY JOIN ======
$byKk = $byPmPenduduk = $byPmBerkas = [];
$pendudukAll = $pdo->query($Q['penduduk'])->fetchAll();
$alamatTeks = fn($r) => "{$r['nama_jalan']}, RT {$r['rt']}/RW {$r['rw']}";
$tglIndo = fn($d) => $d ? date('d M Y', strtotime($d)) : null;
$pendudukAll = array_map(fn($p) => $p + ['alamat' => $alamatTeks($p), 'tgl_lahir' => $tglIndo($p['tanggal_lahir'])], $pendudukAll);
foreach ($pendudukAll as $p) $byKk[$p['no_kk']][] = $p;
foreach ($pdo->query($Q['berkas']) as $b) $byPmBerkas[(int)$b['id_permohonan']][] = ints($b, ['id_permohonan', 'id_syarat']);

$permohonanAll = array_map(function ($r) use ($byPmBerkas, $tglIndo) {
    $r = ints($r, ['id_permohonan', 'id_layanan']);
    $r['nip_petugas'] = (string)$r['nip_petugas'];
    $r['status_dokumen'] = $r['status_dokumen'] ?: 'Diajukan';
    $r['tgl_ajuan'] = $tglIndo($r['tanggal_pengajuan']);
    $r['tgl_selesai'] = $r['status_dokumen'] === 'Selesai' ? $tglIndo($r['tanggal_selesai']) : null;
    $r['berkas'] = array_map(function ($b) {
        $b['ada_file'] = is_file(__DIR__ . '/uploads/' . basename($b['file_unggah']));
        return $b;
    }, $byPmBerkas[$r['id_permohonan']] ?? []);
    return $r;
}, $pdo->query($Q['permohonan'])->fetchAll());

foreach ($permohonanAll as $pm) $byPmPenduduk[$pm['nik_pemohon']][] = $pm;

$pendudukData = array_map(fn($p) => ints($p, ['id_wilayah']) + ['riwayat' => $byPmPenduduk[$p['nik']] ?? []], $pendudukAll);
$kkData       = array_map(fn($k) => ints($k, ['id_wilayah']) + ['alamat' => $alamatTeks($k), 'anggota' => $byKk[$k['no_kk']] ?? [], 'jml_anggota' => count($byKk[$k['no_kk']] ?? [])], $pdo->query($Q['kk'])->fetchAll());
$relasi = [];
foreach ($pdo->query('SELECT id_petugas, id_layanan FROM petugas_layanan') as $r) $relasi[$r['id_petugas']][] = (int)$r['id_layanan'];
$petugasData  = array_map(fn($pt) => ['nip_petugas' => (string)$pt['nip_petugas'], 'layanan' => $relasi[$pt['nip_petugas']] ?? []] + ints($pt, ['total_tangani', 'total_selesai']), $pdo->query($Q['petugas'])->fetchAll());
$wilayahData  = array_map(fn($w) => ints($w, ['id_wilayah', 'jml_kk']), $pdo->query($Q['wilayah'])->fetchAll());
$layananData  = array_map(fn($l) => ints($l, ['id_layanan', 'jml_permohonan']), $pdo->query($Q['layanan'])->fetchAll());
$syaratData   = array_map(fn($s) => ints($s, ['id_syarat', 'jml_dipakai']), $pdo->query($Q['syarat'])->fetchAll());

$json = fn($v) => json_encode($v, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_UNICODE);
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= h($APP['kode']) ?> · <?= h($APP['instansi']) ?></title>
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
<style>
:root{
  --bg:#f4f6f5;--card:#ffffff;--soft:#f8faf9;--ink:#111827;--mut:#6b7280;--line:#e5e7eb;
  --side:#0f2922;--side-hover:#173d33;--side-act:#059669;
  --pri:#047857;--pri-d:#065f46;--pri-t:#d1fae5;
  --acc:#d97706;--acc-t:#fef3c7;
  --ok:#15803d;--ok-t:#dcfce7;--warn:#b45309;--warn-t:#fef3c7;--err:#b91c1c;--err-t:#fee2e2;
  --r:12px;--rs:8px;--side-w:255px
}
*{box-sizing:border-box}[hidden]{display:none!important}
body{margin:0;font:14px/1.5 "Inter",system-ui,-apple-system,sans-serif;color:var(--ink);background:var(--bg);display:flex;min-height:100vh}
h1,h2,h3,h4,p{margin:0}small{color:var(--mut)}
label{display:block;margin-bottom:4px;font-size:12.5px;font-weight:600;color:#374151}
input,select,textarea{width:100%;padding:8px 11px;font:inherit;color:var(--ink);background:#fff;border:1px solid #d1d5db;border-radius:var(--rs)}
input:focus,select:focus,textarea:focus{outline:none;border-color:var(--pri);box-shadow:0 0 0 3px rgba(4,120,87,.14)}
button{padding:8px 14px;font:inherit;font-weight:600;color:var(--ink);background:#fff;border:1px solid #d1d5db;border-radius:var(--rs);cursor:pointer;transition:.15s}
button:hover{background:#f3f4f6}
.btn-pri{color:#fff;background:var(--pri);border-color:var(--pri)}.btn-pri:hover{background:var(--pri-d)}
.btn-t{color:var(--pri-d);background:var(--pri-t);border-color:transparent}.btn-t:hover{background:#a7f3d0}
.btn-sm{padding:5px 10px;font-size:12.5px}
.link-del{padding:5px 9px;font-size:12.5px;color:var(--err);background:none;border:0}.link-del:hover{background:var(--err-t)}

/* SIDEBAR NAVIGATION */
.sidebar{width:var(--side-w);background:var(--side);color:#ecfdf5;display:flex;flex-direction:column;position:fixed;inset:0 auto 0 0;z-index:40}
.brand{padding:20px 18px;border-bottom:1px solid rgba(255,255,255,.1);display:flex;align-items:center;gap:12px}
.brand-logo{width:38px;height:38px;border-radius:10px;background:var(--side-act);display:grid;place-items:center;font-weight:800;font-size:16px;color:#fff;flex:none}
.brand b{display:block;font-size:15px;letter-spacing:.3px}.brand small{color:#a7f3d0;font-size:11.5px;display:block}
.nav-grp{padding:14px 12px;flex:1;display:flex;flex-direction:column;gap:4px}
.nav-lbl{font-size:11px;text-transform:uppercase;letter-spacing:.8px;color:#6ee7b7;padding:8px 10px 4px;font-weight:700}
.nav-btn{display:flex;align-items:center;justify-content:space-between;width:100%;padding:10px 12px;text-align:left;color:#d1fae5;background:transparent;border:0;border-radius:9px;font-weight:500}
.nav-btn:hover{background:var(--side-hover);color:#fff}
.nav-btn.on{background:var(--side-act);color:#fff;font-weight:700;box-shadow:0 4px 12px rgba(0,0,0,.2)}
.nav-btn .cnt{padding:1px 8px;font-size:11.5px;border-radius:99px;background:rgba(0,0,0,.25);color:#fff}
.nav-btn.on .cnt{background:rgba(255,255,255,.25)}
.side-foot{padding:14px 18px;border-top:1px solid rgba(255,255,255,.1);font-size:12px;color:#a7f3d0}

/* MAIN WORKSPACE */
.workspace{margin-left:var(--side-w);flex:1;display:flex;flex-direction:column;min-width:0}
.topbar{position:sticky;top:0;z-index:30;background:rgba(255,255,255,.92);backdrop-filter:blur(8px);border-bottom:1px solid var(--line);padding:14px 28px;display:flex;align-items:center;justify-content:space-between;gap:12px}
.topbar h1{font-size:19px;font-weight:800;color:var(--ink)}.topbar small{display:block;font-size:12.5px}
.content{padding:24px 28px 40px;max-width:1280px;width:100%}
.view{display:none}.view.on{display:block;animation:fadeIn .18s ease}
@keyframes fadeIn{from{opacity:0;transform:translateY(4px)}to{opacity:1;transform:none}}

/* CARDS & GRIDS */
.kpi-grid{display:grid;grid-template-columns:repeat(auto-fit,minmax(200px,1fr));gap:16px;margin-bottom:22px}
.kpi{background:var(--card);border:1px solid var(--line);border-radius:var(--r);padding:18px;position:relative;overflow:hidden}
.kpi::before{content:"";position:absolute;left:0;top:0;bottom:0;width:4px;background:var(--pri)}
.kpi.acc::before{background:var(--acc)}.kpi.ok::before{background:var(--ok)}
.kpi small{font-size:12.5px;font-weight:600;color:var(--mut)}.kpi b{display:block;font-size:28px;font-weight:800;margin:4px 0 2px;letter-spacing:-.5px}
.dash-cols{display:grid;grid-template-columns:1.4fr 1fr;gap:18px}
.panel{background:var(--card);border:1px solid var(--line);border-radius:var(--r);overflow:hidden;margin-bottom:18px}
.ph{padding:14px 18px;border-bottom:1px solid var(--line);display:flex;align-items:center;justify-content:space-between;gap:10px}
.ph h3{font-size:15px;font-weight:700}
.toolbar{display:flex;flex-wrap:wrap;align-items:center;gap:10px;padding:14px 18px;background:var(--soft);border-bottom:1px solid var(--line)}
.toolbar .sp{flex:1}.toolbar input,.toolbar select{width:auto;min-width:185px}
.tw{overflow-x:auto}table{width:100%;border-collapse:collapse}
th,td{padding:11px 16px;text-align:left;border-bottom:1px solid var(--line);white-space:nowrap}
th{font-size:12px;text-transform:uppercase;letter-spacing:.4px;color:var(--mut);background:#fafafa;font-weight:700}
tbody tr:hover{background:#f9fafb}tbody tr:last-child td{border-bottom:0}
.num{text-align:center}.sub{display:block;font-size:12px;color:var(--mut);font-weight:400}
.badge{display:inline-block;padding:3px 10px;font-size:11.5px;font-weight:700;border-radius:99px}
.b-ok{color:var(--ok);background:var(--ok-t)}.b-warn{color:var(--warn);background:var(--warn-t)}.b-err{color:var(--err);background:var(--err-t)}.b-pri{color:var(--pri-d);background:var(--pri-t)}.b-acc{color:#92400e;background:var(--acc-t)}
.who{display:flex;align-items:center;gap:10px}.av{width:34px;height:34px;border-radius:9px;display:grid;place-items:center;color:#fff;font-weight:700;font-size:12.5px;flex:none}
.empty{padding:36px;text-align:center;color:var(--mut)}

/* KK CARDS */
.kk-grid{display:grid;grid-template-columns:repeat(auto-fill,minmax(320px,1fr));gap:16px;padding:18px}
.kk-box{border:1px solid var(--line);border-radius:var(--r);background:#fff;display:flex;flex-direction:column;overflow:hidden}
.kk-top{padding:14px 16px;background:#ecfdf5;border-bottom:1px solid #a7f3d0;display:flex;justify-content:space-between;align-items:flex-start}
.kk-top h4{font-size:15.5px;color:var(--pri-d);font-family:monospace;letter-spacing:.5px}
.kk-mid{padding:14px 16px;flex:1;display:flex;flex-direction:column;gap:8px;font-size:13px}
.kk-members{margin:4px 0 0;padding:0;list-style:none;border-top:1px dashed var(--line);padding-top:8px;display:grid;gap:4px}
.kk-members li{display:flex;justify-content:space-between;font-size:12.5px}
.kk-bot{padding:11px 16px;background:var(--soft);border-top:1px solid var(--line);display:flex;justify-content:space-between;align-items:center}

/* MASTER GRID */
.master-grid{display:grid;grid-template-columns:repeat(auto-fit,minmax(340px,1fr));gap:18px}

/* MODAL & ALERTS */
.ov{position:fixed;inset:0;z-index:60;display:none;align-items:flex-start;justify-content:center;padding:28px 14px;overflow:auto;background:rgba(17,24,39,.6)}
.ov.show{display:flex}
.modal{width:100%;max-width:780px;background:#fff;border-radius:14px;box-shadow:0 25px 50px -12px rgba(0,0,0,.35);overflow:hidden}
.mh{padding:16px 20px;border-bottom:1px solid var(--line);display:flex;justify-content:space-between;align-items:center}
.mh h2{font-size:16.5px}.mb{padding:18px 20px}.mf{padding:13px 20px;background:var(--soft);border-top:1px solid var(--line);display:flex;justify-content:flex-end;gap:8px;align-items:center}
.mf .sp{flex:1}.x{border:0;background:none;font-size:18px;color:var(--mut);padding:4px 8px}
.grid{display:grid;grid-template-columns:1fr 1fr;gap:14px}.grid .full{grid-column:1/-1}
.field .fe{display:none;margin-top:4px;font-size:12px;font-weight:600;color:var(--err)}
.field.invalid input,.field.invalid select,.field.invalid textarea{border-color:var(--err);background:#fef2f2}
.field.invalid .fe{display:block}
.alert{display:flex;gap:10px;padding:11px 14px;border-radius:9px;margin-bottom:14px;font-size:13px;background:var(--err-t);color:#7f1d1d;border-left:4px solid var(--err)}
.alert-warn{background:var(--warn-t);color:#78350f;border-left-color:var(--warn)}
.id-box{display:grid;grid-template-columns:auto 1fr auto 1fr;gap:6px 14px;background:var(--soft);padding:12px 14px;border-radius:9px;border:1px solid var(--line);margin-bottom:14px;font-size:13px}
.id-box span{color:var(--mut)}
.syarat-list{display:grid;gap:8px;max-height:36vh;overflow:auto}
.opt{border:1px solid var(--line);border-radius:9px;padding:10px 12px;display:flex;flex-direction:column;gap:7px}
.opt.sel{border-color:var(--pri);background:#ecfdf5}
.opt-top{display:flex;align-items:center;gap:9px;cursor:pointer;margin:0}.opt-top input{width:auto;accent-color:var(--pri)}
.toast{position:fixed;bottom:20px;right:20px;z-index:100;display:flex;align-items:center;gap:10px;padding:12px 16px;background:#111827;color:#fff;border-radius:10px;box-shadow:0 10px 25px rgba(0,0,0,.25);opacity:0;pointer-events:none;transform:translateY(12px);transition:.2s}
.toast.show{opacity:1;pointer-events:auto;transform:none}.toast.ok{border-left:4px solid #10b981}.toast.err{border-left:4px solid #ef4444}
.doc-print{display:none}
@media(max-width:860px){
  body{flex-direction:column}.sidebar{position:static;width:100%}.nav-grp{flex-direction:row;flex-wrap:wrap}.nav-lbl,.side-foot{display:none}
  .workspace{margin-left:0}.dash-cols{grid-template-columns:1fr}.grid{grid-template-columns:1fr}.id-box{grid-template-columns:auto 1fr}
}
/* ====== PENYEGARAN TAMPILAN ====== */
:root{--bg:#f1f5f4;--line:#e4ebe8;--r:16px;--rs:10px;--side-w:268px;--shadow:0 1px 2px rgba(16,40,32,.05),0 8px 24px rgba(16,40,32,.06)}
body{-webkit-font-smoothing:antialiased}
.sidebar{background:linear-gradient(180deg,#0f2f26,#091c17);overflow-y:auto}
.brand{padding:22px 20px}
.brand-logo{width:44px;height:44px;border-radius:13px;background:linear-gradient(135deg,#34d399,#047857)}
.nav-grp{padding:14px}
.nav-btn{padding:11px 14px;border-radius:11px}
.nav-btn.on{background:linear-gradient(90deg,#059669,#047857)}
.topbar{padding:16px 32px}.topbar h1{font-size:21px;letter-spacing:-.3px}.topbar small{color:var(--mut)}
.content{padding:28px 32px 48px;max-width:1400px;margin:0 auto}
button{border-radius:var(--rs)}
button:active{transform:translateY(1px)}
button:focus-visible{outline:3px solid rgba(4,120,87,.35);outline-offset:2px}
.btn-pri{box-shadow:0 4px 12px rgba(4,120,87,.22)}
.btn-pri:hover{background:var(--pri-d)}
.btn-t:hover{background:#a7f3d0}
.nav-btn:hover{background:rgba(255,255,255,.08)}
.nav-btn.on:hover{background:#059669}
.link-del:hover{background:var(--err-t)}
.kpi,.panel,.kk-box{box-shadow:var(--shadow);border-color:var(--line)}
.kpi{padding:22px;transition:.2s}.kpi:hover{transform:translateY(-3px)}
.kpi::before{height:4px;width:auto;right:0;bottom:auto;background:linear-gradient(90deg,#047857,#34d399)}
.kpi.acc::before{background:linear-gradient(90deg,#d97706,#fbbf24)}
.kpi b{font-size:34px}
.kpi-grid,.dash-cols,.master-grid{gap:20px}
.dash-cols{grid-template-columns:minmax(0,1.7fr) minmax(0,1fr);align-items:start}
.ph{padding:16px 20px}.toolbar{padding:16px 20px;background:#fff}
.toolbar input[type=search]{min-width:280px}
th{background:#f6f9f8;padding-top:12px;padding-bottom:12px}
th,td{padding-left:18px;padding-right:18px}
tbody tr:hover{background:#f3faf7}
.badge{padding:4px 11px}
.av{border-radius:50%}
.kk-grid{grid-template-columns:repeat(auto-fill,minmax(min(320px,100%),1fr));gap:20px;padding:20px}
.kk-box{transition:.2s}.kk-box:hover{transform:translateY(-3px)}
.kk-top{background:linear-gradient(135deg,#ecfdf5,#d1fae5)}
.master-grid{grid-template-columns:repeat(auto-fit,minmax(min(420px,100%),1fr));align-items:start}
.master-grid .tw{max-height:360px;overflow:auto}
.ov{backdrop-filter:blur(4px)}
.modal{border-radius:18px;animation:fadeIn .2s ease}
.mh{padding:18px 22px}.mb{padding:22px}
@media(max-width:1100px){.dash-cols{grid-template-columns:minmax(0,1fr)}}
@media(max-width:860px){
 .topbar{position:static;flex-direction:column;align-items:flex-start;padding:16px}
 .content{padding:16px}.nav-grp{flex-wrap:nowrap;overflow-x:auto}
 .nav-btn{width:auto;white-space:nowrap;gap:8px;flex:none}
 .toolbar input,.toolbar select,.toolbar input[type=search]{width:100%;min-width:0}
 .master-grid{grid-template-columns:minmax(0,1fr)}
}
/* ====== TANPA GESER KE SAMPING ====== */
html,body{max-width:100%;overflow-x:hidden}
.tw{overflow-x:visible}
table{table-layout:auto}
th,td{white-space:normal;overflow-wrap:anywhere;padding:10px 8px;font-size:13px;vertical-align:top}
th{overflow-wrap:normal}
td button,td .badge{white-space:normal;overflow-wrap:normal}
td div{flex-wrap:wrap}
.content{max-width:none;padding-left:20px;padding-right:20px}
.master-grid .tw{max-height:none;overflow:visible}
@media screen and (max-width:1000px){
 .tw table,.tw tbody,.tw tr,.tw td{display:block;width:100%}
 .tw thead{display:none}
 .tw tr{padding:10px 0;border-bottom:2px solid var(--line)}
 .tw td{border:0;padding:5px 16px;text-align:left}
 .tw td[data-label]::before{content:attr(data-label);display:block;font-size:11px;font-weight:700;text-transform:uppercase;color:var(--mut)}
}
@media screen and (max-width:860px){.nav-grp{flex-wrap:wrap;overflow:visible}.nav-btn{white-space:normal}}
.mtabs{display:flex;flex-wrap:wrap;gap:10px;margin-bottom:18px}
.mtabs button{padding:10px 18px;background:#fff;border:1px solid var(--line);color:var(--mut);font-weight:600}
.mtabs button.on{background:var(--pri);border-color:var(--pri);color:#fff}
.master-grid{grid-template-columns:minmax(0,1fr)!important}
.master-grid>.panel:not(.on){display:none}
/* ====== GAYA PROFESIONAL & JARAK SERAGAM ====== */
:root{--r:12px;--rs:8px;--shadow:0 1px 3px rgba(15,23,42,.07);--bg:#f5f7f9;--line:#e3e8ee}
body{font-family:"Segoe UI",system-ui,-apple-system,Roboto,Arial,sans-serif;line-height:1.55}
.sidebar{background:#0f2a24}
.nav-btn.on{background:#047857}
.topbar{padding:18px 28px;gap:16px;border-bottom:1px solid var(--line);box-shadow:none}
.topbar h1{font-size:20px;font-weight:650}
.content{padding:24px 28px 40px}
.kpi-grid,.dash-cols,.kk-grid{gap:16px}
.kpi-grid,.dash-cols{margin-bottom:24px}
.dash-cols .panel{margin-bottom:0}
.panel{margin-bottom:24px;box-shadow:var(--shadow)}
.kpi{padding:20px;box-shadow:var(--shadow)}
.kpi::before{height:3px;background:#047857}
.kpi.acc::before{background:#d97706}
.kpi b{font-size:28px;font-weight:700;font-variant-numeric:tabular-nums}
.kpi:hover,.kk-box:hover{transform:none}
.ph{padding:16px 20px;gap:12px;flex-wrap:wrap;border-bottom:1px solid var(--line)}
.ph h3{font-size:15px;font-weight:650;margin:0}
.toolbar{padding:16px 20px;gap:12px}
input,select,textarea{border-radius:8px}
.toolbar input,.toolbar select,.toolbar button{min-height:40px}
button{font-weight:600}
.btn-pri{box-shadow:none}
th,td{padding:13px 10px;vertical-align:middle;line-height:1.45}
th:first-child,td:first-child{padding-left:20px}
th:last-child,td:last-child{padding-right:20px}
th{font-size:11px;font-weight:700;text-transform:uppercase;letter-spacing:.4px;color:#5b6676;background:#f8fafc}
tbody tr:last-child td{border-bottom:0}
td button{margin:2px}
.badge{font-size:11.5px;font-weight:600;display:inline-block}
.mtabs{gap:4px;margin-bottom:20px;border-bottom:1px solid var(--line)}
.mtabs button{background:none;border:0;border-bottom:3px solid transparent;border-radius:0;padding:11px 16px}
.mtabs button.on{background:none;color:var(--pri);border-bottom-color:var(--pri)}
.kk-grid{padding:20px}
.mh{padding:18px 24px}.mb{padding:24px}
@media screen and (max-width:1000px){
 .tw tr{display:grid;grid-template-columns:repeat(auto-fit,minmax(150px,1fr));gap:12px;padding:16px 20px;border-bottom:1px solid var(--line)}
 .tw td,.tw td:first-child,.tw td:last-child{padding:0;width:auto}
 .tw td[colspan]{grid-column:1/-1}
}
@media screen and (max-width:860px){.topbar,.content{padding:16px}}
.notice{display:flex;justify-content:space-between;align-items:center;gap:16px;padding:14px 20px;margin-bottom:20px;background:#fef3c7;border:1px solid #fcd34d;border-radius:10px;color:#92400e}
.notice b{display:block;font-size:15px}.notice button{background:none;border:0;color:inherit}
.notice.ok{background:#dcfce7;border-color:#86efac;color:#166534}
.x{width:auto!important;height:auto!important;padding:6px 12px!important;font-size:13px!important}
/* ukuran form tetap saat memilih opsi */
@media screen{
.ov{overflow-y:scroll}
.modal{width:100%;min-width:0;flex:0 1 780px;animation:none}
.modal .grid{grid-template-columns:repeat(2,minmax(0,1fr))}
.modal .grid>*{min-width:0}.modal .grid>.full{grid-column:1/-1}
.modal select,.modal input{width:100%;min-width:0;max-width:100%;height:40px;text-overflow:ellipsis}
.modal input[type=checkbox]{width:auto;height:auto}
.modal input[type=file]{height:auto}
.modal table{table-layout:fixed}
.modal .badge{white-space:nowrap}
}
@media screen and (min-width:1001px){
.modal table th:nth-child(1){width:60px}
.modal table th:nth-child(3){width:140px}
.modal table th:nth-child(4){width:190px}
}
@media screen and (max-width:600px){.modal .grid{grid-template-columns:minmax(0,1fr)}}
.slot-ok{min-height:52px;margin-bottom:10px}
.slot-ok .notice{margin:0;min-height:52px;padding:10px 16px}
.slot-valid{display:grid;margin-bottom:14px}
.slot-valid>*{grid-area:1/1;margin:0!important}
@media print{
  body>*:not(#ov){display:none!important}#ov{position:static;display:block!important;background:none;padding:0}
  .modal{box-shadow:none;max-width:none!important}.no-print{display:none!important}.doc-print{display:block;text-align:center;border-bottom:2px solid #000;padding-bottom:10px;margin-bottom:14px}
}
</style>
</head>
<body>

<!-- SIDEBAR NAVIGASI -->
<aside class="sidebar">
  <div class="brand">
    <div class="brand-logo">DK</div>
    <div>
      <b><?= h($APP['kode']) ?></b>
      <small><?= h($APP['kota']) ?></small>
    </div>
  </div>
  <nav class="nav-grp" id="sideNav">
    <div class="nav-lbl">Menu Utama</div>
    <button type="button" class="nav-btn on" data-view="dashboard"><span>Dashboard</span></button>
    <button type="button" class="nav-btn" data-view="permohonan"><span>Permohonan Layanan</span><span class="cnt" id="cntPm">0</span></button>
    <div class="nav-lbl">Basis Data Kependudukan</div>
    <button type="button" class="nav-btn" data-view="penduduk"><span>Data Penduduk</span><span class="cnt" id="cntPdd">0</span></button>
    <button type="button" class="nav-btn" data-view="kk"><span>Kartu Keluarga</span><span class="cnt" id="cntKk">0</span></button>
    <div class="nav-lbl">Referensi Sistem</div>
    <button type="button" class="nav-btn" data-view="master"><span>Master & Petugas</span><span class="cnt" id="cntMst">0</span></button>
  </nav>
  <div class="side-foot">
    <b><?= h($APP['instansi']) ?></b><br>
    <?= h($APP['loket']) ?>
  </div>
</aside>

<!-- AREA KERJA KANAN -->
<div class="workspace">
  <header class="topbar">
    <div>
      <h1 id="pageTitle">Dashboard Ringkasan Pelayanan</h1>
      <small id="pageSub"><?= h($APP['instansi']) ?> · <?= h($APP['kota']) ?></small>
    </div>
    <div style="display:flex;gap:8px;flex-wrap:wrap">
      <button class="btn-t" onclick="openFormPdd()">+ Penduduk</button>
      <button class="btn-pri" onclick="openNewPm()">+ Permohonan Baru</button>
    </div>
  </header>

  <main class="content">
    <?php if ($notice): ?>
    <div class="notice <?= h($notice[0]) ?>" id="notice" role="status"><div><b><?= h($notice[1]) ?></b><span><?= h($notice[2]) ?></span></div><button type="button" onclick="this.parentElement.remove()" aria-label="Tutup">Tutup</button></div>
    <?php endif; ?>
    <!-- HALAMAN 1: DASHBOARD -->
    <section class="view on" id="view-dashboard">
      <div class="kpi-grid" id="kpiGrid"></div>
      <div class="dash-cols">
        <div class="panel">
          <div class="ph">
            <h3>Antrean Permohonan Terbaru</h3>
            <button class="btn-sm btn-t" onclick="goView('permohonan')">Kelola Semua →</button>
          </div>
          <div class="tw">
            <table>
              <thead><tr><th>ID</th><th>Pemohon</th><th>Layanan</th><th>Status</th><th>Aksi</th></tr></thead>
              <tbody id="dashPmBody"></tbody>
            </table>
          </div>
        </div>
        <div class="panel">
          <div class="ph">
            <h3>Statistik Per Jenis Layanan</h3>
            <button class="btn-sm" onclick="goView('master')">Master Data</button>
          </div>
          <div id="dashLayList" style="padding:16px;display:grid;gap:12px"></div>
        </div>
      </div>
    </section>

    <!-- HALAMAN 2: PERMOHONAN LAYANAN -->
    <section class="view" id="view-permohonan">
      <div class="panel">
        <div class="toolbar">
          <input type="search" id="qPm" placeholder="Cari ID, NIK, atau nama pemohon...">
          <select id="fLay"><option value="">Semua Jenis Layanan</option></select>
          <select id="fStDok"><option value="">Semua Status Dokumen</option></select>
          <span class="sp"></span>
          <button class="btn-pri" onclick="openNewPm()">+ Ajukan Permohonan</button>
        </div>
        <div class="tw">
          <table>
            <thead><tr><th class="num">ID</th><th>Pemohon</th><th>Jenis Layanan</th><th>Waktu Ajuan</th><th>Berkas Syarat</th><th>Status Dokumen</th><th>Petugas</th><th>Aksi</th></tr></thead>
            <tbody id="tbodyPm"></tbody>
          </table>
        </div>
        <div class="empty" id="emptyPm" hidden>Tidak ada permohonan yang sesuai filter.</div>
      </div>
    </section>

    <!-- HALAMAN 3: DATA PENDUDUK -->
    <section class="view" id="view-penduduk">
      <div class="panel">
        <div class="toolbar">
          <input type="search" id="qPdd" placeholder="Cari NIK, No. KK, atau nama...">
          <select id="fWilPdd"><option value="">Semua Wilayah Kecamatan/Desa</option></select>
          <select id="fHub"><option value="">Semua Jenis Kelamin</option></select>
          <span class="sp"></span>
          <button class="btn-pri" onclick="openFormPdd()">+ Tambah Penduduk</button>
        </div>
        <div class="tw">
          <table>
            <thead><tr><th>Nama & NIK</th><th>Nomor KK</th><th>Tanggal Lahir</th><th>Jenis Kelamin</th><th>Wilayah Domisili</th><th class="num">Layanan</th><th>Aksi</th></tr></thead>
            <tbody id="tbodyPdd"></tbody>
          </table>
        </div>
        <div class="empty" id="emptyPdd" hidden>Tidak ada data penduduk yang cocok.</div>
      </div>
    </section>

    <!-- HALAMAN 4: KARTU KELUARGA -->
    <section class="view" id="view-kk">
      <div class="panel">
        <div class="toolbar">
          <input type="search" id="qKk" placeholder="Cari No. KK, nama anggota, alamat...">
          <select id="fWilKk"><option value="">Semua Wilayah</option></select>
          <span class="sp"></span>
          <button class="btn-pri" onclick="openFormKk()">+ Tambah Kartu Keluarga</button>
        </div>
        <div class="kk-grid" id="kkGrid"></div>
        <div class="empty" id="emptyKk" hidden>Tidak ada Kartu Keluarga yang cocok.</div>
      </div>
    </section>

    <!-- HALAMAN 5: MASTER DATA & PETUGAS -->
    <section class="view" id="view-master">
      <div class="mtabs">
        <button type="button" data-mtab="0">Petugas</button>
        <button type="button" data-mtab="1">Alamat</button>
        <button type="button" data-mtab="2">Jenis Layanan</button>
        <button type="button" data-mtab="3">Berkas Syarat</button>
      </div>
      <div class="master-grid">
        <!-- Master Petugas -->
        <div class="panel">
          <div class="ph"><h3>Data Petugas Verifikator</h3><button class="btn-sm btn-pri" onclick="openMasterModal('petugas')">+ Petugas</button></div>
          <div class="tw"><table><thead><tr><th>Nama Petugas</th><th>Jabatan</th><th>Layanan Ditangani</th><th class="num">Tugas</th></tr></thead><tbody id="tbodyPtg"></tbody></table></div>
        </div>
        <!-- Master Wilayah -->
        <div class="panel">
          <div class="ph"><h3>Master Alamat</h3><button class="btn-sm btn-pri" onclick="openMasterModal('wilayah')">+ Alamat</button></div>
          <div class="tw"><table><thead><tr><th>Jalan, RT/RW</th><th>Kelurahan, Kecamatan</th><th class="num">Jumlah KK</th></tr></thead><tbody id="tbodyWil"></tbody></table></div>
        </div>
        <!-- Master Jenis Layanan -->
        <div class="panel">
          <div class="ph"><h3>Master Jenis Layanan</h3><button class="btn-sm btn-pri" onclick="openMasterModal('layanan')">+ Layanan</button></div>
          <div class="tw"><table><thead><tr><th>ID</th><th>Nama Layanan</th><th class="num">Permohonan</th></tr></thead><tbody id="tbodyLay"></tbody></table></div>
        </div>
        <!-- Master Berkas Syarat -->
        <div class="panel">
          <div class="ph"><h3>Master Berkas Persyaratan</h3><button class="btn-sm btn-pri" onclick="openMasterModal('syarat')">+ Syarat</button></div>
          <div class="tw"><table><thead><tr><th>ID</th><th>Nama Dokumen Syarat</th><th class="num">Dipakai</th></tr></thead><tbody id="tbodySyr"></tbody></table></div>
        </div>
      </div>
    </section>
  </main>
</div>

<div class="ov" id="ov"><div class="modal" id="mb"></div></div>
<div class="toast" id="toast"><span id="toastMsg"></span></div>

<script>
const PENDUDUK   = <?= $json($pendudukData) ?>;
const KK         = <?= $json($kkData) ?>;
const PERMOHONAN = <?= $json($permohonanAll) ?>;
const PETUGAS    = <?= $json($petugasData) ?>;
const WILAYAH    = <?= $json($wilayahData) ?>;
const LAYANAN    = <?= $json($layananData) ?>;
const SYARAT     = <?= $json($syaratData) ?>;
const JK         = <?= $json($JK) ?>;
const STATUS_DOK = <?= $json($STATUS_DOK) ?>;
const STATUS_VER = <?= $json($STATUS_VER) ?>;
const APP        = <?= $json($APP) ?>;
const CSRF       = <?= $json($_SESSION['csrf']) ?>;
const REOPEN     = <?= $json($reopen) ?>;
const MODALOK    = <?= $json($modalOk) ?>;
const FLASH      = <?= $json($flash) ?>;
const FORMERR    = <?= $json($formErr) ?>;
const NAVBACK    = <?= $json($navBack) ?>;

const $ = id => document.getElementById(id);
const esc = s => String(s ?? '').replace(/[&<>"']/g, c => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c]));
const hue = s => [...String(s)].reduce((a, c) => (a * 31 + c.charCodeAt(0)) % 360, 17);
const av = (nama, seed) => {
  const ini = String(nama || '?').split(' ').slice(0, 2).map(w => w[0]).join('').toUpperCase();
  return `<span class="av" style="background:hsl(${hue(seed)} 52% 34%)">${esc(ini)}</span>`;
};
const post = d => {
  const f = Object.assign(document.createElement('form'), {method: 'post'});
  Object.entries({csrf: CSRF, ...d}).forEach(([k, v]) => f.insertAdjacentHTML('beforeend', `<input type="hidden" name="${k}" value="${esc(v)}">`));
  document.body.append(f);
  if (d.action === 'berkas_verif') { try { sessionStorage.setItem('ovY', $('ov').scrollTop); } catch (e) {} }
  else closeM();
  f.submit();
};

let SIAP = false; // true setelah halaman selesai dimuat
const PAGE_META = {
  dashboard:  ['Dashboard Ringkasan Pelayanan', 'Ikhtisar statistik kependudukan, permohonan layanan, dan antrean verifikasi'],
  permohonan: ['Permohonan & Verifikasi Berkas', 'Kelola pengajuan layanan, pemeriksaan syarat M:N, dan persetujuan cetak'],
  penduduk:   ['Database Penduduk', 'Manajemen biodata individu dan relasi anggota Kartu Keluarga'],
  kk:         ['Data Kartu Keluarga (KK)', 'Pengelolaan kepala keluarga, alamat domisili, dan anggota keluarga (1:N)'],
  master:     ['Master Data & Petugas', 'Referensi wilayah administratif, jenis layanan, berkas syarat, dan verifikator']
};

function hilangkanNotif() {
  $('notice')?.remove();
  $('toast').classList.remove('show');
}

function goView(v) {
  if (!PAGE_META[v]) v = 'dashboard';
  const aktif = document.querySelector('.view.on');
  if (SIAP && aktif && aktif.id !== 'view-' + v) hilangkanNotif();
  document.querySelectorAll('.nav-btn').forEach(b => b.classList.toggle('on', b.dataset.view === v));
  document.querySelectorAll('.view').forEach(p => p.classList.toggle('on', p.id === 'view-' + v));
  $('pageTitle').textContent = PAGE_META[v][0];
  $('pageSub').textContent = PAGE_META[v][1];
  history.replaceState(null, '', '#' + v);
}
document.querySelectorAll('.nav-btn').forEach(b => b.onclick = () => goView(b.dataset.view));

let KEEP = false, toastT;
const openM = (html, keep, w) => { $('mb').innerHTML = html; $('mb').style.maxWidth = w || ''; KEEP = !!keep; $('ov').classList.add('show'); };
const closeM = () => $('ov').classList.remove('show');
const mh = t => `<div class="mh"><h2>${t}</h2><button type="button" class="x" onclick="closeM()">Tutup</button></div>`;
$('ov').addEventListener('mousedown', e => { if (e.target.id === 'ov' && !KEEP) closeM(); });
document.addEventListener('keydown', e => { if (e.key === 'Escape') closeM(); });

function showToast(type, msg) {
  $('toast').className = 'toast show ' + (type === 'ok' ? 'ok' : 'err');
  $('toastMsg').textContent = msg;
  clearTimeout(toastT); toastT = setTimeout(() => $('toast').classList.remove('show'), 5000);
}

const badgeDok = st => st === 'Selesai' ? 'b-ok' : (st === 'Ditolak' ? 'b-err' : 'b-warn');
const badgeVer = st => st === 'Valid' ? 'b-ok' : (st === 'Tidak Valid' ? 'b-err' : 'b-warn');

// ====== RENDER DASHBOARD ======
function renderDashboard() {
  const selesai = PERMOHONAN.filter(x => x.status_dokumen === 'Selesai').length;
  const antre   = PERMOHONAN.filter(x => ['Diajukan', 'Menunggu Verifikasi', 'Revisi Berkas'].includes(x.status_dokumen)).length;
  $('kpiGrid').innerHTML = [
    ['Permohonan Masuk', PERMOHONAN.length, `${selesai} selesai`, ''],
    ['Perlu Verifikasi', antre, 'Menunggu pemeriksaan berkas', 'acc'],
    ['Total Penduduk', PENDUDUK.length, `Tercatat pada ${KK.length} Kartu Keluarga`, 'ok'],
    ['Petugas Aktif', PETUGAS.length, `${WILAYAH.length} alamat terdaftar`, '']
  ].map(k => `<div class="kpi ${k[3]}"><small>${k[0]}</small><b>${k[1]}</b><small>${k[2]}</small></div>`).join('');

  $('cntPm').textContent  = PERMOHONAN.length;
  $('cntPdd').textContent = PENDUDUK.length;
  $('cntKk').textContent  = KK.length;
  $('cntMst').textContent = PETUGAS.length + WILAYAH.length + LAYANAN.length + SYARAT.length;

  $('dashPmBody').innerHTML = PERMOHONAN.slice(0, 6).map(x => `
    <tr>
      <td><b>#${x.id_permohonan}</b></td>
      <td><b>${esc(x.nama_pemohon)}</b><span class="sub">${esc(x.nik_pemohon)}</span></td>
      <td>${esc(x.nama_layanan)}</td>
      <td><span class="badge ${badgeDok(x.status_dokumen)}">${esc(x.status_dokumen)}</span></td>
      <td><button class="btn-sm btn-pri" onclick="openPmDetail(${x.id_permohonan})">Periksa</button></td>
    </tr>`).join('') || '<tr><td colspan="5" class="empty">Belum ada permohonan.</td></tr>';

  const maxPm = Math.max(1, ...LAYANAN.map(l => l.jml_permohonan));
  $('dashLayList').innerHTML = LAYANAN.map(l => `
    <div>
      <div style="display:flex;justify-content:space-between;font-size:13px;margin-bottom:4px">
        <b>${esc(l.nama_layanan)}</b><span>${l.jml_permohonan} berkas</span>
      </div>
      <div style="height:8px;background:#e5e7eb;border-radius:99px;overflow:hidden">
        <div style="height:100%;width:${Math.round(l.jml_permohonan / maxPm * 100)}%;background:var(--pri)"></div>
      </div>
    </div>`).join('');
}

// ====== RENDER PERMOHONAN ======
function renderPm() {
  const q = $('qPm').value.toLowerCase(), lay = +$('fLay').value, st = $('fStDok').value;
  const list = PERMOHONAN.filter(x =>
    (!lay || x.id_layanan === lay) &&
    (!st || x.status_dokumen === st) &&
    (!q || `${x.id_permohonan} ${x.nik_pemohon} ${x.nama_pemohon} ${x.nama_layanan}`.toLowerCase().includes(q))
  );
  $('tbodyPm').innerHTML = list.map(x => {
    const tot = x.berkas.length, val = x.berkas.filter(b => b.status_verifikasi === 'Valid').length;
    return `<tr>
      <td class="num"><b>#${x.id_permohonan}</b></td>
      <td><div class="who">${av(x.nama_pemohon, x.nik_pemohon)}<div><b>${esc(x.nama_pemohon)}</b><span class="sub">NIK: ${esc(x.nik_pemohon)}</span></div></div></td>
      <td><b>${esc(x.nama_layanan)}</b><span class="sub">KK: ${esc(x.no_kk)}</span></td>
      <td>${esc(x.tgl_ajuan)}${x.tgl_selesai ? `<span class="sub">Selesai: ${esc(x.tgl_selesai)}</span>` : ''}</td>
      <td><span class="badge ${val === tot && tot > 0 ? 'b-ok' : 'b-pri'}">${val}/${tot} Valid</span></td>
      <td><span class="badge ${badgeDok(x.status_dokumen)}">${esc(x.status_dokumen)}</span></td>
      <td>${x.nama_petugas ? esc(x.nama_petugas) : '<span class="sub">Belum ditentukan</span>'}</td>
      <td><button class="btn-sm btn-pri" onclick="openPmDetail(${x.id_permohonan})">Verifikasi</button></td>
    </tr>`;
  }).join('');
  $('emptyPm').hidden = !!list.length;
}

const opsiPetugas = (idLayanan, terpilih = '') => {
  const cocok = PETUGAS.filter(pt => pt.layanan.includes(+idLayanan));
  return `<option value="">${cocok.length ? '-- Pilih Petugas --' : '-- Belum ada petugas untuk layanan ini --'}</option>` +
    cocok.map(pt => `<option value="${esc(pt.nip_petugas)}" ${pt.nip_petugas === terpilih || (!terpilih && cocok.length === 1) ? 'selected' : ''}>${esc(pt.nama_petugas)} - ${esc(pt.jabatan)}</option>`).join('');
};

function openPmDetail(id) {
  const pm = PERMOHONAN.find(x => x.id_permohonan === id);
  if (!pm) return;
  const allValid = pm.berkas.length > 0 && pm.berkas.every(b => b.status_verifikasi === 'Valid');

  const rowsBerkas = pm.berkas.map((b, i) => `
    <tr>
      <td class="num">${i + 1}</td>
      <td><b>${esc(b.nama_syarat)}</b><span class="sub">File: ${b.ada_file ? `<a href="uploads/${encodeURIComponent(b.file_unggah)}" target="_blank" rel="noopener">Lihat berkas</a>` : esc(b.file_unggah)}</span></td>
      <td><span class="badge ${badgeVer(b.status_verifikasi)}">${esc(b.status_verifikasi)}</span></td>
      <td class="no-print">
        <select onchange="post({action:'berkas_verif',id_permohonan:${pm.id_permohonan},id_syarat:${b.id_syarat},status_verifikasi:this.value})">
          ${STATUS_VER.map(s => `<option value="${s}" ${s === b.status_verifikasi ? 'selected' : ''}>${s}</option>`).join('')}
        </select>
      </td>
    </tr>`).join('');

  const optDok = STATUS_DOK.map(s => {
    const lock = s === 'Selesai' && !allValid && pm.status_dokumen !== 'Selesai';
    return `<option value="${s}" ${s === pm.status_dokumen ? 'selected' : ''} ${lock ? 'disabled' : ''}>${s}${lock ? ' (Terkunci: wajib semua berkas Valid)' : ''}</option>`;
  }).join('');

  openM(`
    <div class="mh no-print"><h2>Lembar Verifikasi Permohonan #${pm.id_permohonan}</h2><button type="button" class="x" onclick="closeM()">Tutup</button></div>
    <div class="mb">
      <div class="doc-print">
        <small>${esc(APP.kota.toUpperCase())}</small>
        <h3>${esc(APP.instansi.toUpperCase())}</h3>
        <small>Tanda Terima Pelayanan Administrasi Kependudukan</small>
      </div>
      <div class="id-box">
        <span>No. Registrasi</span><b>#${pm.id_permohonan}</b>
        <span>Jenis Layanan</span><b>${esc(pm.nama_layanan)}</b>
        <span>NIK Pemohon</span><b>${esc(pm.nik_pemohon)}</b>
        <span>Nomor KK</span><b>${esc(pm.no_kk)}</b>
        <span>Nama Pemohon</span><b>${esc(pm.nama_pemohon)}</b>
        <span>Waktu Ajuan</span><b>${esc(pm.tgl_ajuan)}</b>
        <span>Status Dokumen</span><b>${esc(pm.status_dokumen)}</b>
        <span>Waktu Selesai</span><b>${esc(pm.tgl_selesai || '–')}</b>
        <span>Nomor Dokumen</span><b>${esc(pm.nomor_dokumen || '–')}</b>
      </div>

      <div class="slot-ok no-print" id="slotOk"></div>
      <div class="slot-valid no-print">
        <div class="alert alert-warn no-print" style="visibility:${allValid ? 'hidden' : 'visible'}"><div><b>Validasi Sebelum Cetak:</b> Semua berkas syarat wajib diverifikasi <b>Valid</b> terlebih dahulu sebelum status diubah ke <i>Selesai</i>.</div></div>
        <div class="notice ok" style="visibility:${allValid ? 'visible' : 'hidden'}"><div>Semua berkas syarat sudah <b style="display:inline">Valid</b>. Status dokumen dapat diubah ke Selesai.</div></div>
      </div>

      <h4 style="margin-bottom:8px">Daftar Berkas Persyaratan (Tabel Penghubung M:N)</h4>
      <div class="tw" style="border:1px solid var(--line);border-radius:9px;margin-bottom:16px">
        <table>
          <thead><tr><th class="num">No</th><th>Syarat & Berkas Unggahan</th><th>Status</th><th class="no-print">Aksi Verifikasi</th></tr></thead>
          <tbody>${rowsBerkas || '<tr><td colspan="4" class="empty">Tidak ada berkas.</td></tr>'}</tbody>
        </table>
      </div>

      <form method="post" class="no-print" style="background:var(--soft);padding:14px;border-radius:10px;border:1px solid var(--line)">
        <input type="hidden" name="csrf" value="${CSRF}">
        <input type="hidden" name="action" value="pm_status">
        <input type="hidden" name="id_permohonan" value="${pm.id_permohonan}">
        <div class="grid">
          <div>
            <label>Petugas Verifikator</label>
            <select name="nip_petugas" required>${opsiPetugas(pm.id_layanan, pm.nip_petugas)}</select>
          </div>
          <div>
            <label>Status Dokumen Permohonan</label>
            <select name="status_dokumen">${optDok}</select>
          </div>
        </div>
        <div style="margin-top:12px;text-align:right">
          <button class="btn-pri">Simpan Keputusan</button>
        </div>
      </form>
    </div>
    <div class="mf no-print">
      <button onclick="window.print()">Cetak Bukti</button>
      <button class="btn-pri" onclick="closeM()">Tutup</button>
    </div>
  `);
}

function openNewPm(preNik = '') {
  if (!PENDUDUK.length) { showToast('err', 'Tambahkan data penduduk terlebih dahulu.'); return; }
  openM(`
    <form method="post" enctype="multipart/form-data" onsubmit="return checkNewPm(this)">
      ${mh('Ajukan Permohonan Layanan Baru')}
      <div class="mb">
        <input type="hidden" name="csrf" value="${CSRF}">
        <input type="hidden" name="action" value="pm_create">
        <div class="alert" id="pmErr" hidden><span id="pmErrMsg"></span></div>
        <div class="grid" style="margin-bottom:14px">
          <div class="full">
            <label>Penduduk Pemohon *</label>
            <select name="nik_pemohon">
              ${PENDUDUK.map(p => `<option value="${esc(p.nik)}" ${p.nik === preNik ? 'selected' : ''}>${esc(p.nama_lengkap)} (NIK: ${esc(p.nik)})</option>`).join('')}
            </select>
          </div>
          <div>
            <label>Jenis Layanan *</label>
            <select name="id_layanan" onchange="$('pmPetugas').innerHTML = opsiPetugas(this.value)">${LAYANAN.map(l => `<option value="${l.id_layanan}">${esc(l.nama_layanan)}</option>`).join('')}</select>
          </div>
          <div>
            <label>Petugas Penerima *</label>
            <select name="nip_petugas" id="pmPetugas" required>${opsiPetugas(LAYANAN[0]?.id_layanan)}</select>
          </div>
        </div>
        <label>Centang Berkas Persyaratan & Unggah File (PDF/JPG/PNG, maks. 2 MB) *</label>
        <div class="syarat-list">
          ${SYARAT.map(s => `
            <div class="opt" id="optS_${s.id_syarat}">
              <label class="opt-top">
                <input type="checkbox" name="syarat[]" value="${s.id_syarat}" onchange="togS(${s.id_syarat}, this.checked)">
                <b>${esc(s.nama_syarat)}</b>
              </label>
              <input type="file" name="berkas[${s.id_syarat}]" id="inpS_${s.id_syarat}" accept=".pdf,.jpg,.jpeg,.png" disabled>
            </div>`).join('')}
        </div>
      </div>
      <div class="mf"><button type="button" onclick="closeM()">Batal</button><button class="btn-pri">Ajukan Permohonan</button></div>
    </form>
  `, true, '640px');
}
function togS(id, on) {
  $('optS_' + id).classList.toggle('sel', on);
  const inp = $('inpS_' + id); inp.disabled = !on; if (on) inp.focus(); else inp.value = '';
}
function checkNewPm(form) {
  const gagal = (msg, el) => { $('pmErrMsg').textContent = msg; $('pmErr').hidden = false; if (el) el.focus(); return false; };
  const ch = [...form.querySelectorAll('input[name="syarat[]"]:checked')];
  if (!ch.length) return gagal('Pilih minimal 1 berkas persyaratan.');
  let total = 0;
  for (const c of ch) {
    const inp = $('inpS_' + c.value), f = inp.files[0];
    if (!f) return gagal('Unggah file pada setiap syarat yang dicentang.', inp);
    if (!/\.(pdf|jpe?g|png)$/i.test(f.name)) return gagal('File harus PDF, JPG, atau PNG.', inp);
    if (f.size > 2 * 1024 * 1024) return gagal('Ukuran tiap file maksimal 2 MB.', inp);
    total += f.size;
  }
  if (total > 7.5 * 1024 * 1024) return gagal('Total ukuran semua file maksimal 7,5 MB.');
  const btn = form.querySelector('.mf .btn-pri'); btn.disabled = true; btn.textContent = 'Mengirim...';
  return true;
}

// ====== RENDER PENDUDUK ======
function renderPdd() {
  const q = $('qPdd').value.toLowerCase(), wil = +$('fWilPdd').value, jk = $('fHub').value;
  const list = PENDUDUK.filter(p =>
    (!wil || p.id_wilayah === wil) &&
    (!jk || p.jenis_kelamin === jk) &&
    (!q || `${p.nik} ${p.no_kk} ${p.nama_lengkap}`.toLowerCase().includes(q))
  );
  $('tbodyPdd').innerHTML = list.map(p => `
    <tr>
      <td><div class="who">${av(p.nama_lengkap, p.nik)}<div><b>${esc(p.nama_lengkap)}</b><span class="sub">NIK: ${esc(p.nik)}</span></div></div></td>
      <td><code>${esc(p.no_kk)}</code></td>
      <td>${esc(p.tgl_lahir)}</td>
      <td><span class="badge b-ok">${esc(p.jenis_kelamin)}</span></td>
      <td><b>Kec. ${esc(p.nama_kecamatan)}</b><span class="sub">Desa/Kel. ${esc(p.nama_desa)}</span></td>
      <td class="num"><b>${p.riwayat.length}</b></td>
      <td>
        <button class="btn-sm btn-pri" onclick="openPddDetail('${esc(p.nik)}')">Detail</button>
        <button class="btn-sm btn-t" onclick="openNewPm('${esc(p.nik)}')">+ Layanan</button>
      </td>
    </tr>`).join('');
  $('emptyPdd').hidden = !!list.length;
}

function openPddDetail(nik) {
  const p = PENDUDUK.find(x => x.nik === nik);
  if (!p) return;
  openM(mh('Biodata Penduduk') + `
    <div class="mb">
      <div class="id-box">
        <span>NIK</span><b>${esc(p.nik)}</b>
        <span>Nomor KK</span><b>${esc(p.no_kk)}</b>
        <span>Nama Lengkap</span><b>${esc(p.nama_lengkap)}</b>
        <span>Jenis Kelamin</span><b>${esc(p.jenis_kelamin)}</b>
        <span>Tanggal Lahir</span><b>${esc(p.tgl_lahir)}</b>
        <span>Wilayah</span><b>Kec. ${esc(p.nama_kecamatan)}, ${esc(p.nama_desa)}</b>
        <span>Alamat</span><b>${esc(p.alamat)}</b>
      </div>
      <h4 style="margin-bottom:8px">Riwayat Permohonan Layanan (${p.riwayat.length})</h4>
      ${p.riwayat.length ? `<div class="tw" style="border:1px solid var(--line);border-radius:9px"><table>
        <thead><tr><th>ID</th><th>Layanan</th><th>Waktu</th><th>Status</th><th></th></tr></thead>
        <tbody>${p.riwayat.map(r => `<tr><td>#${r.id_permohonan}</td><td>${esc(r.nama_layanan)}</td><td>${esc(r.tgl_ajuan)}</td><td><span class="badge ${badgeDok(r.status_dokumen)}">${esc(r.status_dokumen)}</span></td><td><button class="btn-sm" onclick="openPmDetail(${r.id_permohonan})">Buka</button></td></tr>`).join('')}</tbody>
      </table></div>` : '<p style="color:var(--mut)">Belum ada riwayat permohonan layanan.</p>'}
    </div>
    <div class="mf">
      <button onclick="openFormPdd('${esc(p.nik)}')">Edit Data</button>
      <button class="link-del" onclick="if(confirm('Hapus penduduk ini?')) post({action:'pdd_delete',nik:'${esc(p.nik)}'})">Hapus</button>
      <span class="sp"></span>
      <button class="btn-pri" onclick="closeM()">Tutup</button>
    </div>
  `);
}

function openFormPdd(nik = '', old = null) {
  const p = nik ? PENDUDUK.find(x => x.nik === nik) : null;
  const isEdit = old ? old.mode === 'edit' : !!p;
  const o = old || (p ? {old_nik: p.nik, nik: p.nik, no_kk: p.no_kk, nama_lengkap: p.nama_lengkap, tanggal_lahir: p.tanggal_lahir, jenis_kelamin: p.jenis_kelamin} : {old_nik: '', nik: '', no_kk: KK[0]?.no_kk || '', nama_lengkap: '', tanggal_lahir: '', jenis_kelamin: JK[0]});
  openM(`
    <form method="post">
      ${mh(isEdit ? 'Edit Data Penduduk' : 'Tambah Penduduk Baru')}
      <div class="mb">
        <input type="hidden" name="csrf" value="${CSRF}">
        <input type="hidden" name="action" value="${isEdit ? 'pdd_update' : 'pdd_create'}">
        <input type="hidden" name="old_nik" value="${esc(o.old_nik || o.nik)}">
        <div class="alert" id="fPddErr" hidden><span id="fPddErrMsg"></span></div>
        <div class="grid">
          <div class="field"><label>NIK (16 Digit) *</label><input name="nik" id="f_nik" maxlength="16" value="${esc(o.nik)}" required><small class="fe"></small></div>
          <div class="field"><label>Nomor Kartu Keluarga *</label><select name="no_kk" id="f_no_kk">${KK.map(k => `<option value="${esc(k.no_kk)}" ${k.no_kk === o.no_kk ? 'selected' : ''}>${esc(k.no_kk)} (${esc(k.anggota[0]?.nama_lengkap || 'KK Baru')})</option>`).join('')}</select><small class="fe"></small></div>
          <div class="field full"><label>Nama Lengkap *</label><input name="nama_lengkap" id="f_nama_lengkap" value="${esc(o.nama_lengkap)}" required><small class="fe"></small></div>
          <div class="field"><label>Tanggal Lahir *</label><input type="date" name="tanggal_lahir" id="f_tanggal_lahir" value="${esc(o.tanggal_lahir)}" required><small class="fe"></small></div>
          <div class="field"><label>Jenis Kelamin *</label><select name="jenis_kelamin" id="f_jenis_kelamin">${JK.map(j => `<option value="${j}" ${j === o.jenis_kelamin ? 'selected' : ''}>${j}</option>`).join('')}</select><small class="fe"></small></div>
        </div>
      </div>
      <div class="mf"><button type="button" onclick="closeM()">Batal</button><button class="btn-pri">Simpan</button></div>
    </form>
  `, true, '540px');
}

// ====== RENDER KARTU KELUARGA ======
function renderKk() {
  const q = $('qKk').value.toLowerCase(), wil = +$('fWilKk').value;
  const list = KK.filter(k =>
    (!wil || k.id_wilayah === wil) &&
    (!q || `${k.no_kk} ${k.anggota.map(a => a.nama_lengkap).join(' ')} ${k.alamat} ${k.nama_desa} ${k.nama_kecamatan}`.toLowerCase().includes(q))
  );
  $('kkGrid').innerHTML = list.map(k => `
    <article class="kk-box">
      <div class="kk-top">
        <div><small>NOMOR KARTU KELUARGA</small><h4>${esc(k.no_kk)}</h4></div>
        <span class="badge b-pri">${k.jml_anggota} Jiwa</span>
      </div>
      <div class="kk-mid">
        <div style="color:var(--mut)">${esc(k.alamat)}<br>Desa/Kel. ${esc(k.nama_desa)}, Kec. ${esc(k.nama_kecamatan)}</div>
        <ul class="kk-members">
          ${k.anggota.map(a => `<li><span>${esc(a.nama_lengkap)}</span><small>${esc(a.jenis_kelamin)}</small></li>`).join('') || '<li><small>Belum ada anggota keluarga</small></li>'}
        </ul>
      </div>
      <div class="kk-bot">
        <button class="btn-sm btn-t" onclick="openFormPdd('', {mode:'add',old_nik:'',nik:'',no_kk:'${esc(k.no_kk)}',nama_lengkap:'',tanggal_lahir:'',jenis_kelamin:'Laki-laki'})">+ Anggota</button>
        <button class="btn-sm btn-pri" onclick="openKkDetail('${esc(k.no_kk)}')">Detail KK</button>
      </div>
    </article>`).join('');
  $('emptyKk').hidden = !!list.length;
}

function openKkDetail(noKk) {
  const k = KK.find(x => x.no_kk === noKk);
  if (!k) return;
  openM(mh(`Detail Kartu Keluarga — ${esc(k.no_kk)}`) + `
    <div class="mb">
      <div class="id-box">
        <span>Nomor KK</span><b>${esc(k.no_kk)}</b>
        <span>Wilayah</span><b>Kec. ${esc(k.nama_kecamatan)}, ${esc(k.nama_desa)}</b>
        <span>Alamat</span><b>${esc(k.alamat)}</b>
      </div>
      <div class="tw" style="border:1px solid var(--line);border-radius:9px">
        <table>
          <thead><tr><th class="num">No</th><th>NIK</th><th>Nama Anggota Keluarga</th><th>Jenis Kelamin</th><th></th></tr></thead>
          <tbody>${k.anggota.map((a, i) => `<tr><td class="num">${i + 1}</td><td>${esc(a.nik)}</td><td><b>${esc(a.nama_lengkap)}</b></td><td><span class="badge b-ok">${esc(a.jenis_kelamin)}</span></td><td><button class="btn-sm" onclick="openPddDetail('${esc(a.nik)}')">Profil</button></td></tr>`).join('') || '<tr><td colspan="5" class="empty">Belum ada anggota.</td></tr>'}</tbody>
        </table>
      </div>
    </div>
    <div class="mf"><button class="btn-pri" onclick="closeM()">Tutup</button></div>
  `);
}

function openFormKk(old = null) {
  const o = old || {no_kk: '', id_wilayah: WILAYAH[0]?.id_wilayah || ''};
  openM(`
    <form method="post">
      ${mh('Tambah Kartu Keluarga Baru')}
      <div class="mb">
        <input type="hidden" name="csrf" value="${CSRF}">
        <input type="hidden" name="action" value="kk_create">
        <div class="alert" id="fKkErr" hidden><span id="fKkErrMsg"></span></div>
        <div class="grid">
          <div class="field"><label>Nomor KK (16 Digit) *</label><input name="no_kk" id="f_no_kk" maxlength="16" value="${esc(o.no_kk)}" required><small class="fe"></small></div>
          <div class="field"><label>Alamat *</label><select name="id_wilayah" id="f_id_wilayah">${WILAYAH.map(w => `<option value="${w.id_wilayah}" ${w.id_wilayah == o.id_wilayah ? 'selected' : ''}>${esc(w.nama_jalan)}, ${esc(w.nama_desa)}, ${esc(w.nama_kecamatan)}</option>`).join('')}</select><small class="fe"></small></div>
          <div class="full"><small>Alamat belum ada? Tambahkan dulu di Master &amp; Petugas, tab Alamat.</small></div>
        </div>
      </div>
      <div class="mf"><button type="button" onclick="closeM()">Batal</button><button class="btn-pri">Simpan KK</button></div>
    </form>
  `, true, '540px');
}

// ====== RENDER MASTER DATA ======
function renderMaster() {
  $('tbodyPtg').innerHTML = PETUGAS.map(pt => `<tr><td><b>${esc(pt.nama_petugas)}</b></td><td>${esc(pt.jabatan)}</td><td>${esc(LAYANAN.filter(l => pt.layanan.includes(l.id_layanan)).map(l => l.nama_layanan).join(', ') || '-')}</td><td class="num"><span class="badge b-pri">${pt.total_tangani} (${pt.total_selesai} selesai)</span></td></tr>`).join('');
  $('tbodyWil').innerHTML = WILAYAH.map(w => `<tr><td><b>${esc(w.nama_jalan)}</b><span class="sub">RT ${esc(w.rt)} / RW ${esc(w.rw)}</span></td><td>${esc(w.nama_desa)}, ${esc(w.nama_kecamatan)}</td><td class="num"><span class="badge b-ok">${w.jml_kk} KK</span></td></tr>`).join('');
  $('tbodyLay').innerHTML = LAYANAN.map(l => `<tr><td>#${l.id_layanan}</td><td><b>${esc(l.nama_layanan)}</b><span class="sub">${esc(l.deskripsi || '')}</span></td><td class="num"><span class="badge b-pri">${l.jml_permohonan}</span></td></tr>`).join('');
  $('tbodySyr').innerHTML = SYARAT.map(s => `<tr><td>#${s.id_syarat}</td><td><b>${esc(s.nama_syarat)}</b></td><td class="num"><span class="badge b-acc">${s.jml_dipakai}x</span></td></tr>`).join('');
}

function openMasterModal(tbl) {
  const cfg = {
    petugas: ['Tambah Petugas Verifikator', '<div class="field"><label>Nama dan Gelar Petugas *</label><input name="nama_petugas" maxlength="100" required></div><div class="field"><label>Jabatan *</label><input name="jabatan" maxlength="50" required></div>'],
    wilayah: ['Tambah Alamat', '<div class="field full"><label>Nama Jalan dan Nomor *</label><input name="nama_jalan" maxlength="100" required></div><div class="field"><label>RT *</label><input name="rt" maxlength="5" required></div><div class="field"><label>RW *</label><input name="rw" maxlength="5" required></div><div class="field"><label>Kelurahan *</label><input name="kelurahan" maxlength="50" required></div><div class="field"><label>Kecamatan *</label><input name="kecamatan" maxlength="50" required></div>'],
    layanan: ['Tambah Jenis Layanan', '<div class="field full"><label>Nama Layanan *</label><input name="nama_layanan" maxlength="100" required></div><div class="field full"><label>Deskripsi</label><input name="deskripsi" maxlength="255"></div>'],
    syarat:  ['Tambah Dokumen Persyaratan', '<div class="field full"><label>Nama Dokumen Persyaratan *</label><input name="nama_dokumen" maxlength="100" required></div>']
  }[tbl];
  const pilih = tbl === 'petugas' ? ['Layanan yang ditangani sesuai jabatan *', LAYANAN.map(l => [l.id_layanan, l.nama_layanan])]
    : tbl === 'layanan' ? ['Petugas yang menangani *', PETUGAS.map(pt => [pt.nip_petugas, `${pt.nama_petugas} - ${pt.jabatan}`])] : null;
  if (pilih) cfg[1] += `<div class="full"><label>${pilih[0]}</label>${pilih[1].map(([id, nm]) => `<label style="display:flex;gap:8px;align-items:center;font-weight:400"><input type="checkbox" name="relasi[]" value="${esc(id)}"> ${esc(nm)}</label>`).join('')}</div>`;
  openM(`
    <form method="post">
      ${mh(cfg[0])}
      <div class="mb">
        <input type="hidden" name="csrf" value="${CSRF}">
        <input type="hidden" name="action" value="master_add">
        <input type="hidden" name="tbl" value="${tbl}">
        <div class="grid">${cfg[1]}</div>
      </div>
      <div class="mf"><button type="button" onclick="closeM()">Batal</button><button class="btn-pri">Simpan Master</button></div>
    </form>
  `, true, '480px');
}

// ====== INIT FILTERS & STATE ======
$('fLay').innerHTML    += LAYANAN.map(l => `<option value="${l.id_layanan}">${esc(l.nama_layanan)}</option>`).join('');
$('fStDok').innerHTML  += STATUS_DOK.map(s => `<option value="${s}">${s}</option>`).join('');
$('fHub').innerHTML    += JK.map(h => `<option value="${h}">${h}</option>`).join('');
const optWil = WILAYAH.map(w => `<option value="${w.id_wilayah}">${esc(w.nama_desa)}, ${esc(w.nama_kecamatan)} - ${esc(w.nama_jalan)}</option>`).join('');
$('fWilPdd').innerHTML += optWil;
$('fWilKk').innerHTML  += optWil;

['qPm', 'fLay', 'fStDok'].forEach(id => $(id).addEventListener('input', renderPm));
['qPdd', 'fWilPdd', 'fHub'].forEach(id => $(id).addEventListener('input', renderPdd));
['qKk', 'fWilKk'].forEach(id => $(id).addEventListener('input', renderKk));

renderDashboard(); renderPm(); renderPdd(); renderKk(); renderMaster();

const initHash = location.hash.slice(1);
if (NAVBACK) goView(NAVBACK);
else if (PAGE_META[initHash]) goView(initHash);
SIAP = true;
document.querySelectorAll('[data-mtab]').forEach(b => b.addEventListener('click', hilangkanNotif));
// Tutup form begitu data dikirim
document.addEventListener('submit', e => { if (!e.defaultPrevented && e.target.closest('#ov')) setTimeout(closeM, 0); });

if (REOPEN && REOPEN[0] === 'pm') openPmDetail(REOPEN[1]);
if (MODALOK && $('slotOk')) $('slotOk').innerHTML = `<div class="notice ok" role="status"><b>${esc(MODALOK)}</b></div>`;
// kembalikan posisi gulir form setelah validasi berkas
try { const y = sessionStorage.getItem('ovY'); if (y && MODALOK) $('ov').scrollTop = +y; sessionStorage.removeItem('ovY'); } catch (e) {}
if (FLASH) showToast(FLASH[0], FLASH[1]);
if (FORMERR) {
  if (FORMERR.type === 'pdd') {
    openFormPdd('', FORMERR.old);
    const w = $('f_' + FORMERR.field)?.closest('.field');
    if (w) { w.classList.add('invalid'); w.querySelector('.fe').textContent = FORMERR.msg; }
    $('fPddErrMsg').textContent = FORMERR.msg; $('fPddErr').hidden = false;
  } else if (FORMERR.type === 'kk') {
    openFormKk(FORMERR.old);
    const w = $('f_' + FORMERR.field)?.closest('.field');
    if (w) { w.classList.add('invalid'); w.querySelector('.fe').textContent = FORMERR.msg; }
    $('fKkErrMsg').textContent = FORMERR.msg; $('fKkErr').hidden = false;
  }
}
</script>
<script>
(function(){
  function label(){
    document.querySelectorAll('.tw table, table').forEach(function(t){
      if(!t.parentElement.classList.contains('tw')) return;
      var h=[].map.call(t.querySelectorAll('thead th'),function(x){return x.textContent.trim();});
      t.querySelectorAll('tbody tr').forEach(function(r){
        [].forEach.call(r.children,function(c,i){ if(c.colSpan===1 && h[i]) c.setAttribute('data-label',h[i]); });
      });
    });
  }
  label();
  new MutationObserver(label).observe(document.body,{childList:true,subtree:true});
})();
</script>
<script>
(function(){
  var b=document.querySelectorAll('[data-mtab]'), p=document.querySelectorAll('.master-grid>.panel');
  function show(n){
    b.forEach(function(x,i){x.classList.toggle('on',i===n);});
    p.forEach(function(x,i){x.classList.toggle('on',i===n);});
    try{sessionStorage.setItem('mtab',n);}catch(e){}
  }
  b.forEach(function(x,i){x.addEventListener('click',function(){show(i);});});
  var n=0; try{n=+sessionStorage.getItem('mtab')||0;}catch(e){}
  show(n);
})();
</script>
</body>
</html>