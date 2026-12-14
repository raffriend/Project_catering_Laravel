<?php $__env->startSection('title', 'Manajemen Pelanggan'); ?>
<?php $__env->startSection('page_title', 'Kelola Pelanggan'); ?>

<?php $__env->startSection('content'); ?>
<div class="card border-0 shadow-sm rounded-3 p-4 mb-4">
    <div class="d-flex justify-content-between align-items-center mb-3">
        <div>
            <h5 class="fw-bold mb-1">Daftar Pelanggan CV. Kedai Agung</h5>
            <small class="text-muted">Kelola data kontak pelanggan, instansi rekanan, dan pelanggan katering tetap</small>
        </div>
        <a href="<?php echo e(route('admin.customers.create')); ?>" class="btn btn-primary">
            <i class="fa fa-user-plus me-1"></i> Tambah Pelanggan
        </a>
    </div>

    <!-- Filter -->
    <form method="GET" action="<?php echo e(route('admin.customers.index')); ?>" class="row g-2 border-top pt-3">
        <div class="col-md-5">
            <input type="text" name="search" class="form-control form-control-sm" placeholder="Cari nama / nomor HP / email pelanggan..." value="<?php echo e(request('search')); ?>">
        </div>
        <div class="col-md-3">
            <select name="customer_type" class="form-select form-select-sm">
                <option value="">Semua Tipe Pelanggan</option>
                <option value="individual" <?php echo e(request('customer_type') == 'individual' ? 'selected' : ''); ?>>Perorangan / Pribadi</option>
                <option value="institution" <?php echo e(request('customer_type') == 'institution' ? 'selected' : ''); ?>>Instansi / Perusahaan</option>
                <option value="catering_langganan" <?php echo e(request('customer_type') == 'catering_langganan' ? 'selected' : ''); ?>>Langganan Katering Rutin</option>
            </select>
        </div>
        <div class="col-md-2">
            <div class="form-check form-switch pt-1">
                <input class="form-check-input" type="checkbox" name="is_regular" id="is_regular" value="1" <?php echo e(request('is_regular') ? 'checked' : ''); ?> onchange="this.form.submit()">
                <label class="form-check-label small fw-bold" for="is_regular">Pelanggan Tetap</label>
            </div>
        </div>
        <div class="col-md-2 d-flex gap-2">
            <button type="submit" class="btn btn-secondary btn-sm flex-fill">
                <i class="fa fa-filter me-1"></i> Filter
            </button>
            <a href="<?php echo e(route('admin.customers.index')); ?>" class="btn btn-outline-secondary btn-sm">Reset</a>
        </div>
    </form>
</div>

<div class="card border-0 shadow-sm rounded-3 p-4">
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead class="table-light">
                <tr>
                    <th style="width: 50px;">No</th>
                    <th>Nama Pelanggan</th>
                    <th>Kontak</th>
                    <th>Alamat</th>
                    <th>Tipe Pelanggan</th>
                    <th class="text-center">Total Pesanan</th>
                    <th class="text-center" style="width: 150px;">Aksi</th>
                </tr>
            </thead>
            <tbody>
                <?php $__empty_1 = true; $__currentLoopData = $customers; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $index => $customer): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
                    <tr>
                        <td><?php echo e($customers->firstItem() + $index); ?></td>
                        <td>
                            <strong class="d-block"><?php echo e($customer->name); ?></strong>
                            <?php if($customer->is_regular): ?>
                                <span class="badge bg-warning text-dark"><i class="fa fa-star me-1"></i>Langganan Tetap</span>
                            <?php endif; ?>
                        </td>
                        <td>
                            <div><i class="fa fa-phone text-muted me-1"></i><?php echo e($customer->phone); ?></div>
                            <?php if($customer->email): ?>
                                <small class="text-muted"><i class="fa fa-envelope text-muted me-1"></i><?php echo e($customer->email); ?></small>
                            <?php endif; ?>
                        </td>
                        <td><small class="text-muted"><?php echo e(Str::limit($customer->address, 45)); ?></small></td>
                        <td>
                            <?php if($customer->customer_type === 'institution'): ?>
                                <span class="badge bg-primary">Instansi / Kantor</span>
                            <?php elseif($customer->customer_type === 'catering_langganan'): ?>
                                <span class="badge bg-success">Langganan Katering</span>
                            <?php else: ?>
                                <span class="badge bg-secondary">Perorangan</span>
                            <?php endif; ?>
                        </td>
                        <td class="text-center">
                            <span class="badge bg-light text-dark border"><?php echo e($customer->orders_count); ?> Pesanan</span>
                        </td>
                        <td class="text-center">
                            <a href="<?php echo e(route('admin.customers.show', $customer->id)); ?>" class="btn btn-sm btn-outline-primary me-1" title="Riwayat & Detail">
                                <i class="fa fa-eye"></i>
                            </a>
                            <a href="<?php echo e(route('admin.customers.edit', $customer->id)); ?>" class="btn btn-sm btn-outline-warning me-1" title="Edit">
                                <i class="fa fa-edit"></i>
                            </a>
                            <form action="<?php echo e(route('admin.customers.destroy', $customer->id)); ?>" method="POST" class="d-inline" onsubmit="return confirm('Hapus data pelanggan <?php echo e($customer->name); ?>?');">
                                <?php echo csrf_field(); ?>
                                <?php echo method_field('DELETE'); ?>
                                <button type="submit" class="btn btn-sm btn-outline-danger" title="Hapus">
                                    <i class="fa fa-trash"></i>
                                </button>
                            </form>
                        </td>
                    </tr>
                <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?>
                    <tr>
                        <td colspan="7" class="text-center py-5 text-muted">
                            <i class="fa fa-users fa-3x mb-2 text-secondary opacity-50"></i>
                            <p class="mb-0">Belum ada data pelanggan yang cocok dengan pencarian.</p>
                        </td>
                    </tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>

    <div class="mt-4">
        <?php echo e($customers->links('pagination::bootstrap-5')); ?>

    </div>
</div>
<?php $__env->stopSection(); ?>


<?php echo $__env->make('layouts.admin', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH D:\laragon\www\restaurnat_projeck\resources\views/admin/customers/index.blade.php ENDPATH**/ ?>