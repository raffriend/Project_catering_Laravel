<?php $__env->startSection('title', 'Daftar Pesanan'); ?>
<?php $__env->startSection('page_title', 'Kelola Pesanan (Katering & Ampera)'); ?>

<?php $__env->startSection('content'); ?>
<div class="card border-0 shadow-sm rounded-3 p-4 mb-4">
    <div class="d-flex justify-content-between align-items-center mb-3">
        <div>
            <h5 class="fw-bold mb-1">Daftar Seluruh Pesanan & Transaksi</h5>
            <small class="text-muted">Pantau status pesanan, ubah pesanan jika ada koreksi, jadwal pengiriman, dan pembayaran</small>
        </div>
        <div>
            <a href="<?php echo e(route('admin.ampera.index')); ?>" class="btn btn-success btn-sm">
                <i class="fa fa-cash-register me-1"></i> Transaksi Kasir Ampera
            </a>
        </div>
    </div>

    <!-- Filter Bar -->
    <form method="GET" action="<?php echo e(route('admin.orders.index')); ?>" class="row g-2 border-top pt-3">
        <div class="col-md-3">
            <input type="text" name="search" class="form-control form-control-sm" placeholder="No. Pesanan / Nama / No. HP" value="<?php echo e(request('search')); ?>">
        </div>
        <div class="col-md-2">
            <select name="order_type" class="form-select form-select-sm">
                <option value="">Semua Tipe Pesanan</option>
                <option value="catering" <?php echo e(request('order_type') == 'catering' ? 'selected' : ''); ?>>📦 Katering</option>
                <option value="ampera" <?php echo e(request('order_type') == 'ampera' ? 'selected' : ''); ?>>🍽️ Ampera (Kasir)</option>
            </select>
        </div>
        <div class="col-md-2">
            <select name="status" class="form-select form-select-sm">
                <option value="">Semua Status Pesanan</option>
                <option value="masuk" <?php echo e(request('status') == 'masuk' ? 'selected' : ''); ?>>Masuk</option>
                <option value="dikonfirmasi" <?php echo e(request('status') == 'dikonfirmasi' ? 'selected' : ''); ?>>Dikonfirmasi</option>
                <option value="diproses" <?php echo e(request('status') == 'diproses' ? 'selected' : ''); ?>>Diproses</option>
                <option value="dikirim" <?php echo e(request('status') == 'dikirim' ? 'selected' : ''); ?>>Dikirim</option>
                <option value="selesai" <?php echo e(request('status') == 'selesai' ? 'selected' : ''); ?>>Selesai</option>
                <option value="dibatalkan" <?php echo e(request('status') == 'dibatalkan' ? 'selected' : ''); ?>>Dibatalkan</option>
            </select>
        </div>
        <div class="col-md-2">
            <select name="payment_status" class="form-select form-select-sm">
                <option value="">Semua Status Bayar</option>
                <option value="belum_bayar" <?php echo e(request('payment_status') == 'belum_bayar' ? 'selected' : ''); ?>>Belum Bayar</option>
                <option value="dp" <?php echo e(request('payment_status') == 'dp' ? 'selected' : ''); ?>>DP</option>
                <option value="lunas" <?php echo e(request('payment_status') == 'lunas' ? 'selected' : ''); ?>>Lunas</option>
            </select>
        </div>
        <div class="col-md-3 d-flex gap-2">
            <button type="submit" class="btn btn-secondary btn-sm flex-fill">
                <i class="fa fa-filter me-1"></i> Filter
            </button>
            <a href="<?php echo e(route('admin.orders.index')); ?>" class="btn btn-outline-secondary btn-sm">Reset</a>
        </div>
    </form>
</div>

<div class="card border-0 shadow-sm rounded-3 p-4">
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead class="table-light">
                <tr>
                    <th>No. Pesanan</th>
                    <th>Tipe</th>
                    <th>Pemesan</th>
                    <th>Jadwal Kirim / Waktu</th>
                    <th>Total Belanja</th>
                    <th>Status Pesanan</th>
                    <th>Pembayaran</th>
                    <th class="text-center" style="width: 170px;">Aksi</th>
                </tr>
            </thead>
            <tbody>
                <?php $__empty_1 = true; $__currentLoopData = $orders; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $order): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
                    <tr>
                        <td>
                            <strong class="text-primary"><?php echo e($order->order_number); ?></strong>
                            <small class="d-block text-muted"><?php echo e($order->created_at->format('d/m/Y H:i')); ?></small>
                        </td>
                        <td>
                            <?php echo $order->order_type_badge; ?>

                        </td>
                        <td>
                            <strong><?php echo e($order->customer_name); ?></strong>
                            <?php if($order->customer_phone && $order->customer_phone !== '-'): ?>
                                <small class="d-block text-muted"><i class="fa fa-phone me-1"></i><?php echo e($order->customer_phone); ?></small>
                            <?php endif; ?>
                        </td>
                        <td>
                            <?php if($order->delivery_date): ?>
                                <strong><?php echo e($order->delivery_date->format('d/m/Y')); ?></strong>
                                <small class="d-block text-muted"><?php echo e(date('H:i', strtotime($order->delivery_time))); ?> WIB</small>
                            <?php else: ?>
                                <span class="text-muted small">Langsung di Kasir</span>
                            <?php endif; ?>
                        </td>
                        <td>
                            <strong class="text-dark"><?php echo e($order->formatted_total); ?></strong>
                            <?php if($order->bonus_info): ?>
                                <small class="d-block text-success"><i class="fa fa-gift me-1"></i><?php echo e($order->bonus_info); ?></small>
                            <?php endif; ?>
                        </td>
                        <td><?php echo $order->status_badge; ?></td>
                        <td><?php echo $order->payment_status_badge; ?></td>
                        <td class="text-center">
                            <div class="btn-group btn-group-sm">
                                <a href="<?php echo e(route('admin.orders.show', $order->id)); ?>" class="btn btn-outline-primary" title="Detail Pesanan">
                                    <i class="fa fa-eye"></i>
                                </a>
                                <a href="<?php echo e(route('admin.orders.edit', $order->id)); ?>" class="btn btn-outline-warning text-dark" title="Ubah / Koreksi Pesanan">
                                    <i class="fa fa-edit"></i>
                                </a>
                                <a href="<?php echo e(route('admin.orders.invoice', $order->id)); ?>" target="_blank" class="btn btn-outline-secondary" title="Cetak Invoice">
                                    <i class="fa fa-print"></i>
                                </a>
                            </div>
                        </td>
                    </tr>
                <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?>
                    <tr>
                        <td colspan="8" class="text-center py-5 text-muted">
                            <i class="fa fa-inbox fa-3x mb-2 text-secondary"></i>
                            <p class="mb-0">Tidak ada data pesanan yang sesuai filter.</p>
                        </td>
                    </tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>

    <div class="mt-4">
        <?php echo e($orders->links()); ?>

    </div>
</div>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('layouts.admin', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH D:\laragon\www\restaurnat_projeck\resources\views/admin/orders/index.blade.php ENDPATH**/ ?>