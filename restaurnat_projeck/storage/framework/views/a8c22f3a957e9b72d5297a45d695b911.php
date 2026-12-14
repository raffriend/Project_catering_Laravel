<?php $__env->startSection('title', 'Laporan Penjualan & Katering'); ?>
<?php $__env->startSection('page_title', 'Laporan Penjualan & Katering'); ?>

<?php $__env->startSection('content'); ?>
<!-- Filter Period Card -->
<div class="card border-0 shadow-sm rounded-3 p-4 mb-4">
    <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-3">
        <div>
            <h5 class="fw-bold mb-1">Periode Laporan: <?php echo e($startDate->format('d/m/Y')); ?> – <?php echo e($endDate->format('d/m/Y')); ?></h5>
            <small class="text-muted">Pilih periode laporan harian, mingguan, bulanan, atau rentang tanggal tertentu</small>
        </div>
        <div>
            <button onclick="window.print()" class="btn btn-outline-secondary btn-sm">
                <i class="fa fa-print me-1"></i> Cetak Laporan
            </button>
        </div>
    </div>

    <!-- Quick Period Buttons -->
    <div class="d-flex flex-wrap gap-2 mb-3">
        <a href="<?php echo e(route('admin.reports.index', ['period' => 'daily'])); ?>" class="btn btn-sm <?php echo e($period === 'daily' ? 'btn-primary' : 'btn-outline-primary'); ?>">
            <i class="fa fa-calendar-day me-1"></i> Hari Ini
        </a>
        <a href="<?php echo e(route('admin.reports.index', ['period' => 'weekly'])); ?>" class="btn btn-sm <?php echo e($period === 'weekly' ? 'btn-primary' : 'btn-outline-primary'); ?>">
            <i class="fa fa-calendar-week me-1"></i> Minggu Ini
        </a>
        <a href="<?php echo e(route('admin.reports.index', ['period' => 'monthly'])); ?>" class="btn btn-sm <?php echo e($period === 'monthly' ? 'btn-primary' : 'btn-outline-primary'); ?>">
            <i class="fa fa-calendar-alt me-1"></i> Bulan Ini
        </a>
    </div>

    <!-- Custom Date Range Form -->
    <form method="GET" action="<?php echo e(route('admin.reports.index')); ?>" class="row g-2 border-top pt-3">
        <input type="hidden" name="period" value="custom">
        <div class="col-md-4">
            <div class="input-group input-group-sm">
                <span class="input-group-text">Dari Tanggal:</span>
                <input type="date" name="start_date" class="form-control" value="<?php echo e($startDate->format('Y-m-d')); ?>" required>
            </div>
        </div>
        <div class="col-md-4">
            <div class="input-group input-group-sm">
                <span class="input-group-text">Sampai:</span>
                <input type="date" name="end_date" class="form-control" value="<?php echo e($endDate->format('Y-m-d')); ?>" required>
            </div>
        </div>
        <div class="col-md-4">
            <button type="submit" class="btn btn-secondary btn-sm w-100">
                <i class="fa fa-filter me-1"></i> Terapkan Filter Tanggal
            </button>
        </div>
    </form>
</div>

<!-- Stats Summary Row -->
<div class="row g-4 mb-4">
    <div class="col-sm-6 col-xl-3">
        <div class="card stat-card bg-white p-4">
            <span class="text-muted small fw-bold text-uppercase">Total Pesanan</span>
            <h3 class="fw-bold mb-0 text-dark mt-1"><?php echo e(number_format($totalOrdersCount)); ?> Transaksi</h3>
            <small class="text-success"><?php echo e(number_format($completedOrdersCount)); ?> pesanan selesai</small>
        </div>
    </div>

    <div class="col-sm-6 col-xl-3">
        <div class="card stat-card bg-white p-4">
            <span class="text-muted small fw-bold text-uppercase">Nilai Omzet Penjualan</span>
            <h3 class="fw-bold mb-0 text-primary mt-1">Rp <?php echo e(number_format($totalSalesAmount, 0, ',', '.')); ?></h3>
            <small class="text-muted">Total nilai seluruh pesanan</small>
        </div>
    </div>

    <div class="col-sm-6 col-xl-3">
        <div class="card stat-card bg-white p-4">
            <span class="text-muted small fw-bold text-uppercase">Kas Masuk (Tervalidasi)</span>
            <h3 class="fw-bold mb-0 text-success mt-1">Rp <?php echo e(number_format($totalRevenueCollected, 0, ',', '.')); ?></h3>
            <small class="text-success"><i class="fa fa-check-circle me-1"></i>Dana real diterima</small>
        </div>
    </div>

    <div class="col-sm-6 col-xl-3">
        <div class="card stat-card bg-white p-4">
            <span class="text-muted small fw-bold text-uppercase">Piutang / Belum Lunas</span>
            <h3 class="fw-bold mb-0 text-danger mt-1">Rp <?php echo e(number_format($unpaidOrdersAmount, 0, ',', '.')); ?></h3>
            <small class="text-danger"><?php echo e($pendingPaymentsCount); ?> bukti perlu dicek</small>
        </div>
    </div>
</div>

<!-- Top Selling Menu in Period -->
<div class="row g-4 mb-4">
    <div class="col-lg-5">
        <div class="card border-0 shadow-sm rounded-3 p-4 h-100">
            <h5 class="fw-bold mb-3"><i class="fa fa-trophy text-warning me-2"></i>10 Menu Terlaris di Periode Ini</h5>
            <?php if($topSellingMenus->count() > 0): ?>
                <div class="table-responsive">
                    <table class="table table-sm table-hover align-middle mb-0">
                        <thead class="table-light">
                            <tr>
                                <th>#</th>
                                <th>Menu</th>
                                <th class="text-center">Porsi</th>
                                <th class="text-end">Total (Rp)</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php $__currentLoopData = $topSellingMenus; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $idx => $menu): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                                <tr>
                                    <td><strong><?php echo e($idx + 1); ?></strong></td>
                                    <td><?php echo e($menu->item_name); ?></td>
                                    <td class="text-center fw-bold"><?php echo e(number_format($menu->total_qty)); ?></td>
                                    <td class="text-end fw-bold text-success"><?php echo e(number_format($menu->total_sales, 0, ',', '.')); ?></td>
                                </tr>
                            <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                        </tbody>
                    </table>
                </div>
            <?php else: ?>
                <div class="text-center py-4 text-muted">
                    <p class="mb-0">Tidak ada data penjualan pada periode ini.</p>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <div class="col-lg-7">
        <div class="card border-0 shadow-sm rounded-3 p-4 h-100">
            <h5 class="fw-bold mb-3"><i class="fa fa-chart-pie text-primary me-2"></i>Komposisi Status Pesanan</h5>
            <div class="row g-3 text-center my-auto">
                <div class="col-4">
                    <div class="p-3 bg-light rounded">
                        <small class="text-muted d-block">Masuk / Baru</small>
                        <h4 class="fw-bold text-secondary mb-0"><?php echo e($orders->where('status', 'masuk')->count()); ?></h4>
                    </div>
                </div>
                <div class="col-4">
                    <div class="p-3 bg-light rounded">
                        <small class="text-muted d-block">Dikonfirmasi / Proses</small>
                        <h4 class="fw-bold text-primary mb-0"><?php echo e($orders->whereIn('status', ['dikonfirmasi', 'diproses'])->count()); ?></h4>
                    </div>
                </div>
                <div class="col-4">
                    <div class="p-3 bg-light rounded">
                        <small class="text-muted d-block">Selesai / Terkirim</small>
                        <h4 class="fw-bold text-success mb-0"><?php echo e($orders->whereIn('status', ['dikirim', 'selesai'])->count()); ?></h4>
                    </div>
                </div>
            </div>

            <hr class="my-3">

            <div class="row g-3 text-center">
                <div class="col-4">
                    <small class="text-muted d-block">Belum Bayar</small>
                    <span class="badge bg-danger fs-6"><?php echo e($orders->where('payment_status', 'belum_bayar')->count()); ?> Pesanan</span>
                </div>
                <div class="col-4">
                    <small class="text-muted d-block">Uang Muka (DP)</small>
                    <span class="badge bg-warning text-dark fs-6"><?php echo e($orders->where('payment_status', 'dp')->count()); ?> Pesanan</span>
                </div>
                <div class="col-4">
                    <small class="text-muted d-block">Lunas</small>
                    <span class="badge bg-success fs-6"><?php echo e($orders->where('payment_status', 'lunas')->count()); ?> Pesanan</span>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Detailed Orders Table in Period -->
<div class="card border-0 shadow-sm rounded-3 p-4">
    <h5 class="fw-bold mb-3"><i class="fa fa-list-alt text-primary me-2"></i>Rincian Seluruh Pesanan Periode Ini</h5>
    <div class="table-responsive">
        <table class="table table-hover table-bordered align-middle mb-0">
            <thead class="table-light">
                <tr>
                    <th>No. Pesanan</th>
                    <th>Pemesan</th>
                    <th>Tgl Kirim</th>
                    <th>Item & Porsi</th>
                    <th>Total</th>
                    <th>Status Pesanan</th>
                    <th>Pembayaran</th>
                </tr>
            </thead>
            <tbody>
                <?php $__empty_1 = true; $__currentLoopData = $orders; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $order): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
                    <tr>
                        <td>
                            <a href="<?php echo e(route('admin.orders.show', $order->id)); ?>" class="fw-bold text-decoration-none">
                                <?php echo e($order->order_number); ?>

                            </a>
                        </td>
                        <td>
                            <div><?php echo e($order->customer_name); ?></div>
                            <small class="text-muted"><?php echo e($order->customer_phone); ?></small>
                        </td>
                        <td><?php echo e($order->delivery_date->format('d/m/Y')); ?></td>
                        <td>
                            <?php $__currentLoopData = $order->items; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $it): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                                <small class="d-block">• <?php echo e($it->item_name); ?> (<?php echo e($it->quantity); ?>x)</small>
                            <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                        </td>
                        <td class="fw-bold text-dark"><?php echo e($order->formatted_total); ?></td>
                        <td><?php echo $order->status_badge; ?></td>
                        <td><?php echo $order->payment_status_badge; ?></td>
                    </tr>
                <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?>
                    <tr>
                        <td colspan="7" class="text-center py-4 text-muted">
                            Tidak ada data pesanan pada periode tanggal ini.
                        </td>
                    </tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>
<?php $__env->stopSection(); ?>


<?php echo $__env->make('layouts.admin', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH D:\laragon\www\restaurnat_projeck\resources\views/admin/reports/index.blade.php ENDPATH**/ ?>