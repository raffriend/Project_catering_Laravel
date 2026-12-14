<?php $__env->startSection('title', 'Manajemen Menu'); ?>
<?php $__env->startSection('page_title', 'Kelola Menu Makanan'); ?>

<?php $__env->startSection('content'); ?>
<div class="card border-0 shadow-sm rounded-3 p-4 mb-4">
    <div class="row g-3 align-items-center justify-content-between">
        <div class="col-md-4">
            <h5 class="fw-bold mb-1">Daftar Menu Rumah Makan & Katering</h5>
            <small class="text-muted">Kelola seluruh item menu, harga, ketersediaan & foto</small>
        </div>
        <div class="col-md-8 text-md-end">
            <a href="<?php echo e(route('admin.menus.create')); ?>" class="btn btn-primary">
                <i class="fa fa-plus-circle me-1"></i> Tambah Menu Baru
            </a>
        </div>
    </div>

    <!-- Filter Form -->
    <form method="GET" action="<?php echo e(route('admin.menus.index')); ?>" class="row g-2 mt-3 pt-3 border-top">
        <div class="col-md-4">
            <input type="text" name="search" class="form-control form-control-sm" placeholder="Cari nama menu..." value="<?php echo e(request('search')); ?>">
        </div>
        <div class="col-md-3">
            <select name="category_id" class="form-select form-select-sm">
                <option value="">Semua Kategori</option>
                <?php $__currentLoopData = $categories; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $cat): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                    <option value="<?php echo e($cat->id); ?>" <?php echo e(request('category_id') == $cat->id ? 'selected' : ''); ?>><?php echo e($cat->name); ?></option>
                <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
            </select>
        </div>
        <div class="col-md-2">
            <select name="is_popular" class="form-select form-select-sm">
                <option value="">Semua Popularitas</option>
                <option value="1" <?php echo e(request('is_popular') == '1' ? 'selected' : ''); ?>>Menu Populer</option>
            </select>
        </div>
        <div class="col-md-3 d-flex gap-2">
            <button type="submit" class="btn btn-secondary btn-sm flex-fill">
                <i class="fa fa-filter me-1"></i> Filter
            </button>
            <a href="<?php echo e(route('admin.menus.index')); ?>" class="btn btn-outline-secondary btn-sm">
                Reset
            </a>
        </div>
    </form>
</div>

<div class="card border-0 shadow-sm rounded-3 p-4">
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead class="table-light">
                <tr>
                    <th style="width: 50px;">No</th>
                    <th>Menu</th>
                    <th>Kategori</th>
                    <th>Harga</th>
                    <th class="text-center">Menu Harian</th>
                    <th class="text-center">Populer</th>
                    <th class="text-center">Status Stok</th>
                    <th class="text-center" style="width: 150px;">Aksi</th>
                </tr>
            </thead>
            <tbody>
                <?php $__empty_1 = true; $__currentLoopData = $menus; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $index => $menu): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
                    <tr>
                        <td><?php echo e($menus->firstItem() + $index); ?></td>
                        <td>
                            <div class="d-flex align-items-center">
                                <?php if($menu->image): ?>
                                    <img src="<?php echo e(asset($menu->image)); ?>" alt="<?php echo e($menu->name); ?>" class="rounded me-3" style="width: 50px; height: 50px; object-fit: cover;">
                                <?php else: ?>
                                    <div class="rounded me-3 bg-light d-flex align-items-center justify-content-center text-muted" style="width: 50px; height: 50px;">
                                        <i class="fa fa-utensils"></i>
                                    </div>
                                <?php endif; ?>
                                <div>
                                    <strong class="d-block"><?php echo e($menu->name); ?></strong>
                                    <small class="text-muted"><?php echo e(Str::limit($menu->description, 45) ?? '-'); ?></small>
                                </div>
                            </div>
                        </td>
                        <td>
                            <span class="badge bg-light text-dark border"><?php echo e($menu->category->name ?? '-'); ?></span>
                        </td>
                        <td>
                            <strong class="text-success"><?php echo e($menu->formatted_price); ?></strong>
                        </td>
                        <td class="text-center">
                            <?php if($menu->is_daily): ?>
                                <span class="badge bg-info text-dark"><i class="fa fa-check me-1"></i>Harian</span>
                            <?php else: ?>
                                <span class="text-muted small">-</span>
                            <?php endif; ?>
                        </td>
                        <td class="text-center">
                            <?php if($menu->is_popular): ?>
                                <span class="badge bg-warning text-dark"><i class="fa fa-star me-1"></i>Favorit</span>
                            <?php else: ?>
                                <span class="text-muted small">-</span>
                            <?php endif; ?>
                        </td>
                        <td class="text-center">
                            <?php if($menu->is_available): ?>
                                <span class="badge bg-success">Tersedia</span>
                            <?php else: ?>
                                <span class="badge bg-danger">Habis</span>
                            <?php endif; ?>
                        </td>
                        <td class="text-center">
                            <a href="<?php echo e(route('admin.menus.edit', $menu->id)); ?>" class="btn btn-sm btn-outline-warning me-1">
                                <i class="fa fa-edit"></i>
                            </a>
                            <form action="<?php echo e(route('admin.menus.destroy', $menu->id)); ?>" method="POST" class="d-inline" onsubmit="return confirm('Apakah Anda yakin ingin menghapus menu <?php echo e($menu->name); ?>?');">
                                <?php echo csrf_field(); ?>
                                <?php echo method_field('DELETE'); ?>
                                <button type="submit" class="btn btn-sm btn-outline-danger">
                                    <i class="fa fa-trash"></i>
                                </button>
                            </form>
                        </td>
                    </tr>
                <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?>
                    <tr>
                        <td colspan="8" class="text-center py-5 text-muted">
                            <i class="fa fa-search fa-2x mb-2 text-secondary opacity-50"></i>
                            <p class="mb-0">Tidak ada menu yang sesuai kriteria pencarian.</p>
                        </td>
                    </tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>

    <div class="mt-4">
        <?php echo e($menus->links('pagination::bootstrap-5')); ?>

    </div>
</div>
<?php $__env->stopSection(); ?>


<?php echo $__env->make('layouts.admin', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH D:\laragon\www\restaurnat_projeck\resources\views/admin/menus/index.blade.php ENDPATH**/ ?>