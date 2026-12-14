<?php $__env->startSection('title', 'Manajemen Pembayaran'); ?>
<?php $__env->startSection('page_title', 'Kelola Pembayaran Pesanan'); ?>

<?php $__env->startSection('content'); ?>
<div class="card border-0 shadow-sm rounded-3 p-4 mb-4">
    <div class="d-flex justify-content-between align-items-center mb-3">
        <div>
            <h5 class="fw-bold mb-1">Daftar Transaksi Pembayaran</h5>
            <small class="text-muted">Konfirmasi bukti transfer / QRIS dari pelanggan dan pantau pembayaran lunas / tertunda</small>
        </div>
        <?php if($pendingCount > 0): ?>
            <span class="badge bg-danger fs-6 px-3 py-2">
                <i class="fa fa-bell me-1"></i> <?php echo e($pendingCount); ?> Pembayaran Menunggu Konfirmasi
            </span>
        <?php endif; ?>
    </div>

    <!-- Filter Form -->
    <form method="GET" action="<?php echo e(route('admin.payments.index')); ?>" class="row g-2 border-top pt-3">
        <div class="col-md-3">
            <select name="status" class="form-select form-select-sm">
                <option value="">Semua Status Verifikasi</option>
                <option value="menunggu_konfirmasi" <?php echo e(request('status') == 'menunggu_konfirmasi' ? 'selected' : ''); ?>>Menunggu Konfirmasi</option>
                <option value="diterima" <?php echo e(request('status') == 'diterima' ? 'selected' : ''); ?>>Diterima (Sah)</option>
                <option value="ditolak" <?php echo e(request('status') == 'ditolak' ? 'selected' : ''); ?>>Ditolak</option>
            </select>
        </div>
        <div class="col-md-3">
            <select name="payment_method" class="form-select form-select-sm">
                <option value="">Semua Metode Pembayaran</option>
                <option value="transfer" <?php echo e(request('payment_method') == 'transfer' ? 'selected' : ''); ?>>Transfer Bank</option>
                <option value="qris" <?php echo e(request('payment_method') == 'qris' ? 'selected' : ''); ?>>QRIS</option>
                <option value="cash" <?php echo e(request('payment_method') == 'cash' ? 'selected' : ''); ?>>Cash / Tunai</option>
            </select>
        </div>
        <div class="col-md-3 d-flex gap-1">
            <input type="date" name="date_from" class="form-control form-control-sm" value="<?php echo e(request('date_from')); ?>" title="Dari Tanggal">
            <input type="date" name="date_to" class="form-control form-control-sm" value="<?php echo e(request('date_to')); ?>" title="Sampai Tanggal">
        </div>
        <div class="col-md-3 d-flex gap-2">
            <button type="submit" class="btn btn-secondary btn-sm flex-fill">
                <i class="fa fa-filter me-1"></i> Filter
            </button>
            <a href="<?php echo e(route('admin.payments.index')); ?>" class="btn btn-outline-secondary btn-sm">Reset</a>
        </div>
    </form>
</div>

<div class="card border-0 shadow-sm rounded-3 p-4">
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead class="table-light">
                <tr>
                    <th>No. Pembayaran</th>
                    <th>No. Pesanan</th>
                    <th>Nominal</th>
                    <th>Metode & Tipe</th>
                    <th>Tanggal Bayar</th>
                    <th>Bukti</th>
                    <th>Status</th>
                    <th class="text-center" style="width: 140px;">Aksi</th>
                </tr>
            </thead>
            <tbody>
                <?php $__empty_1 = true; $__currentLoopData = $payments; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $pay): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
                    <tr>
                        <td>
                            <strong class="text-primary"><?php echo e($pay->payment_number); ?></strong>
                        </td>
                        <td>
                            <a href="<?php echo e(route('admin.orders.show', $pay->order_id)); ?>" class="fw-bold text-decoration-none">
                                <?php echo e($pay->order->order_number ?? '-'); ?>

                            </a>
                            <small class="d-block text-muted"><?php echo e($pay->order->customer_name ?? '-'); ?></small>
                        </td>
                        <td>
                            <strong class="text-success fs-6"><?php echo e($pay->formatted_amount); ?></strong>
                        </td>
                        <td>
                            <span class="badge bg-secondary text-uppercase"><?php echo e($pay->payment_method); ?></span>
                            <span class="badge bg-light text-dark border text-uppercase"><?php echo e($pay->payment_type); ?></span>
                        </td>
                        <td>
                            <?php echo e($pay->payment_date->format('d/m/Y H:i')); ?>

                        </td>
                        <td>
                            <?php if($pay->proof_image): ?>
                                <a href="<?php echo e(asset($pay->proof_image)); ?>" target="_blank" class="btn btn-sm btn-outline-primary py-0 px-2">
                                    <i class="fa fa-image me-1"></i> Lihat Foto
                                </a>
                            <?php else: ?>
                                <span class="text-muted small">-</span>
                            <?php endif; ?>
                        </td>
                        <td><?php echo $pay->status_badge; ?></td>
                        <td class="text-center">
                            <a href="<?php echo e(route('admin.payments.show', $pay->id)); ?>" class="btn btn-sm btn-primary">
                                <i class="fa fa-check-circle me-1"></i> Verifikasi
                            </a>
                        </td>
                    </tr>
                <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?>
                    <tr>
                        <td colspan="8" class="text-center py-5 text-muted">
                            <i class="fa fa-file-invoice-dollar fa-3x mb-2 text-secondary opacity-50"></i>
                            <p class="mb-0">Tidak ada data transaksi pembayaran yang sesuai filter.</p>
                        </td>
                    </tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>

    <div class="mt-4">
        <?php echo e($payments->links('pagination::bootstrap-5')); ?>

    </div>
</div>
<?php $__env->stopSection(); ?>


<?php echo $__env->make('layouts.admin', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH D:\laragon\www\restaurnat_projeck\resources\views/admin/payments/index.blade.php ENDPATH**/ ?>