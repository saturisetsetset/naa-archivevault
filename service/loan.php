<?php
/**
 * SERVICE — peminjaman + detail_peminjaman: listing, create (transaction), delete.
 */

/* =========================================================
   Loans (peminjaman + detail_peminjaman)
   ========================================================= */

/** Loans grouped per transaction, each with its items (five-table JOIN). */
function fetchLoans($limit = 50) {
    $pdo = getDbConnection();
    $limit = max(1, (int) $limit);
    $ids = $pdo->query('SELECT id_peminjaman FROM peminjaman ORDER BY tanggal_pinjam DESC, id_peminjaman DESC LIMIT ' . $limit)->fetchAll(PDO::FETCH_COLUMN);
    if (!$ids) return [];

    $in = implode(',', array_fill(0, count($ids), '?'));
    $stmt = $pdo->prepare(
        'SELECT p.id_peminjaman, p.tanggal_pinjam, a.nama, a.email,
                k.nomor_inventaris, k.judul_koleksi, kt.nama_kategori, kt.tarif_denda
         FROM peminjaman p
         JOIN anggota a           ON p.id_anggota = a.id_anggota
         JOIN detail_peminjaman d ON p.id_peminjaman = d.id_peminjaman
         JOIN koleksi_arsip k     ON d.id_koleksi = k.id_koleksi
         JOIN kategori kt         ON k.id_kategori = kt.id_kategori
         WHERE p.id_peminjaman IN (' . $in . ')
         ORDER BY p.tanggal_pinjam DESC, p.id_peminjaman DESC, k.nomor_inventaris'
    );
    $stmt->execute($ids);

    $loans = [];
    foreach ($stmt->fetchAll() as $r) {
        $id = $r['id_peminjaman'];
        if (!isset($loans[$id])) {
            $loans[$id] = ['id' => $id, 'tanggal' => $r['tanggal_pinjam'], 'nama' => $r['nama'], 'email' => $r['email'], 'items' => []];
        }
        $loans[$id]['items'][] = $r;
    }
    return array_values($loans);
}

function countLoans() {
    return (int) getDbConnection()->query('SELECT COUNT(*) FROM peminjaman')->fetchColumn();
}

/** Short list for the loan form selects. */
function fetchMemberOptions() {
    return getDbConnection()->query('SELECT id_anggota, nama, email FROM anggota ORDER BY nama')->fetchAll();
}
function fetchArchiveOptions() {
    return getDbConnection()->query('SELECT nomor_inventaris, judul_koleksi FROM koleksi_arsip ORDER BY nomor_inventaris')->fetchAll();
}

/** Create a loan with >= 1 items in one transaction. Returns ['id'|null, 'error'|null]. */
function createLoan($memberId, array $archiveIds, $date) {
    $pdo = getDbConnection();
    $archiveIds = array_values(array_unique(array_filter(array_map('strval', $archiveIds))));
    if ($archiveIds === []) return ['id' => null, 'error' => 'Choose at least one archive for the loan.'];

    $dt = DateTimeImmutable::createFromFormat('!Y-m-d', (string) $date);
    if (!$dt || $dt->format('Y-m-d') !== $date) return ['id' => null, 'error' => 'Please enter a valid loan date.'];

    try {
        $pdo->beginTransaction();
        $chk = $pdo->prepare('SELECT COUNT(*) FROM anggota WHERE id_anggota = ?');
        $chk->execute([(int) $memberId]);
        if ((int) $chk->fetchColumn() === 0) throw new RuntimeException('Please choose a member.');

        $pdo->prepare('INSERT INTO peminjaman (tanggal_pinjam, id_anggota) VALUES (?, ?)')->execute([$date, (int) $memberId]);
        $loanId = (int) $pdo->lastInsertId();

        $ins = $pdo->prepare('INSERT INTO detail_peminjaman (id_peminjaman, id_koleksi)
                              SELECT ?, id_koleksi FROM koleksi_arsip WHERE nomor_inventaris = ?');
        foreach ($archiveIds as $aid) {
            $ins->execute([$loanId, $aid]);
            if ($ins->rowCount() !== 1) throw new RuntimeException('Archive ' . $aid . ' was not found.');
        }
        $pdo->commit();
        return ['id' => $loanId, 'error' => null];
    } catch (RuntimeException $ex) {
        if ($pdo->inTransaction()) $pdo->rollBack();
        return ['id' => null, 'error' => $ex->getMessage()];
    } catch (PDOException $ex) {
        if ($pdo->inTransaction()) $pdo->rollBack();
        return ['id' => null, 'error' => 'The loan could not be saved. Please try again.'];
    }
}

function deleteLoan($loanId) {
    $stmt = getDbConnection()->prepare('DELETE FROM peminjaman WHERE id_peminjaman = ?');
    $stmt->execute([(int) $loanId]);
}

