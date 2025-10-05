<?php
require_once '../layout/_top.php';
require_once '../helper/connection.php';

// ================================================================================================
// DATA FETCHING
// ================================================================================================

$result = mysqli_query($connection, "
    SELECT k.*, u.name as created_by_name,
           COUNT(kp.id) as total_payments,
           COUNT(CASE WHEN kp.status = 'approved' THEN 1 END) as approved_payments,
           COUNT(CASE WHEN kp.status = 'pending' THEN 1 END) as pending_payments,
           COUNT(CASE WHEN kp.status = 'rejected' THEN 1 END) as rejected_payments,
           CASE 
               WHEN COUNT(kp.id) = 0 THEN 'no_payment'
               WHEN COUNT(CASE WHEN kp.status = 'approved' THEN 1 END) > 0 THEN 'has_approved'
               WHEN COUNT(CASE WHEN kp.status = 'pending' THEN 1 END) > 0 THEN 'has_pending'
               ELSE 'no_approved'
           END as payment_status
    FROM kas k 
    LEFT JOIN users u ON k.dibuat_oleh = u.id
    LEFT JOIN kas_pembayaran kp ON k.id = kp.kas_id
    GROUP BY k.id
    ORDER BY k.created_at DESC
");
?>

<!-- // ================================================================================================
// BODY
// ================================================================================================ -->

<section class="section">
  
  <div class="section-header d-flex justify-content-between">
    <h1>List Kas</h1>
    <a href="./create.php" class="btn btn-primary">Tambah Kas</a>
  </div>
  <div class="row">
    <div class="col-12">
      <div class="card">
        <div class="card-body">
          <div class="table-responsive">
            <table class="table table-hover table-striped w-100" id="table-1">
              <thead>
                <tr>
                  <th>Status</th>
                  <th>ID</th>
                  <th>Nama Kas</th>
                  <th>Jumlah</th>
                  <th>Untuk Bulan</th>
                  <th>Dibuat Oleh</th>
                  <th>Tanggal Dibuat</th>
                  <th>Info Pembayaran</th>
                  <th style="width: 150px">Aksi</th>
                </tr>
              </thead>
              <tbody>
                <?php
                while ($data = mysqli_fetch_array($result)) :
                ?>
                  <tr>
                    <td class="text-center">
                      <?php
                      switch($data['payment_status']) {
                        case 'has_approved':
                          echo '<i class="fas fa-check-circle text-success" title="Ada pembayaran yang disetujui"></i>';
                          break;
                        case 'has_pending':
                          echo '<i class="fas fa-clock text-warning" title="Ada pembayaran pending"></i>';
                          break;
                        case 'no_approved':
                          echo '<i class="fas fa-times-circle text-danger" title="Pembayaran ditolak"></i>';
                          break;
                        case 'no_payment':
                        default:
                          echo '<i class="fas fa-circle text-muted" title="Belum ada pembayaran"></i>';
                          break;
                      }
                      ?>
                    </td>
                    <td><?= $data['id'] ?></td>
                    <td><?= htmlspecialchars($data['nama']) ?></td>
                    <td>Rp <?= number_format($data['jumlah'], 2, ',', '.') ?></td>
                    <td><?= htmlspecialchars($data['untuk_bulan']) ?></td>
                    <td><?= htmlspecialchars($data['created_by_name']) ?></td>
                    <td><?= date('d/m/Y H:i', strtotime($data['created_at'])) ?></td>
                    <td>
                      <small class="text-muted">
                        <?php if ($data['total_payments'] > 0): ?>
                          <span class="badge badge-success"><?= $data['approved_payments'] ?> Approved</span>
                          <?php if ($data['pending_payments'] > 0): ?>
                            <span class="badge badge-warning"><?= $data['pending_payments'] ?> Pending</span>
                          <?php endif; ?>
                          <?php if ($data['rejected_payments'] > 0): ?>
                            <span class="badge badge-danger"><?= $data['rejected_payments'] ?> Rejected</span>
                          <?php endif; ?>
                        <?php else: ?>
                          <span class="badge badge-dark">Belum ada pembayaran</span>
                        <?php endif; ?>
                      </small>
                    </td>
                    <td>
                      <a class="btn btn-sm btn-danger mb-md-0 mb-1" href="delete.php?id=<?= $data['id'] ?>" onclick="return confirm('Apakah Anda yakin ingin menghapus data ini?')">
                        <i class="fas fa-trash fa-fw"></i>
                      </a>
                      <a class="btn btn-sm btn-info" href="edit.php?id=<?= $data['id'] ?>">
                        <i class="fas fa-edit fa-fw"></i>
                      </a>
                      <a class="btn btn-sm btn-success" href="view.php?id=<?= $data['id'] ?>">
                        <i class="fas fa-eye fa-fw"></i>
                      </a>
                    </td>
                  </tr>
                <?php
                endwhile;
                ?>
              </tbody>
            </table>
          </div>
        </div>
      </div>
    </div>
</section>

<?php
// ================================================================================================
// PAGE SPECIFIC JS
// ================================================================================================

require_once '../layout/_bottom.php';
?>

<?php
if (isset($_SESSION['info'])) :
  if ($_SESSION['info']['status'] == 'success') {
?>
    <script>
      iziToast.success({
        title: 'Sukses',
        message: `<?= $_SESSION['info']['message'] ?>`,
        position: 'topCenter',
        timeout: 5000
      });
    </script>
  <?php
  } else {
  ?>
    <script>
      iziToast.error({
        title: 'Gagal',
        message: `<?= $_SESSION['info']['message'] ?>`,
        timeout: 5000,
        position: 'topCenter'
      });
    </script>
<?php
  }

  unset($_SESSION['info']);
  $_SESSION['info'] = null;
endif;
?>

<style>
/* Custom styles for payment status icons */
.fas.fa-check-circle {
  font-size: 1.2em;
}
.fas.fa-clock {
  font-size: 1.2em;
}
.fas.fa-times-circle {
  font-size: 1.2em;
}
.fas.fa-circle {
  font-size: 1.2em;
}
</style>

<script src="../assets/js/page/modules-datatables.js"></script>