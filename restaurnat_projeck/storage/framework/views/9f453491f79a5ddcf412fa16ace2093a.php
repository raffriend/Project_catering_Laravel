<?php $__env->startSection('title', 'Manajemen Kategori'); ?>
<?php $__env->startSection('page_title', 'Kategori Menu'); ?>

<?php $__env->startSection('content'); ?>
<div class="card border-0 shadow-sm rounded-3 p-4">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h5 class="fw-bold mb-1">Daftar Kategori Menu</h5>
            <small class="text-muted">Kelola pengelompokan menu rumah makan & katering CV. Kedai Agung</small>
        </div>
        <a href="<?php echo e(route('admin.categories.create')); ?>" class="btn btn-primary">
            <i class="fa fa-plus-circle me-1"></i> Tambah Kategori
        </a>
    </div>

    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead class="table-light">
                <tr>
                    <th style="width: 60px;">No</th>
                    <th>Nama Kategori</th>
                    <th>Slug</th>
                    <th>Deskripsi</th>
                    <th>Total Menu</th>
                    <th>Status</th>
                    <th class="text-center" style="width: 160px;">Aksi</th>
                </tr>
            </thead>
            <tbody>
                <?php $__empty_1 = true; $__currentLoopData = $categories; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $index => $category): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
                    <tr>
                        <td><?php echo e($categories->firstItem() + $index); ?></td>
                        <td>
                            <div class="d-flex align-items-center">
                                <?php if($category->image): ?>
                                    <img src="<?php echo e(asset($category->image)); ?>" alt="<?php echo e($category->name); ?>" class="rounded me-3" style="width: 45px; height: 45px; object-fit: cover;">
                                <?php else: ?>
                                    <div class="rounded me-3 bg-light d-flex align-items-center justify-content-center text-muted" style="width: 45px; height: 45px;">
                                        <i class="fa fa-tag"></i>
                                    </div>
                                <?php endif; ?>
                                <div>
                                    <strong class="d-block"><?php echo e($category->name); ?></strong>
                                </div>
                            </div>
                        </td>
                        <td><code><?php echo e($category->slug); ?></code></td>
                        <td><small class="text-muted"><?php echo e(Str::limit($category->description, 50) ?? '-'); ?></small></td>
                        <td>
                            <span class="badge bg-secondary"><?php echo e($category->menus_count); ?> Menu</span>
                        </td>
                        <td>
                            <?php if($category->is_active): ?>
                                <span class="badge bg-success">Aktif</span>
                            <?php else: ?>
                                <span class="badge bg-secondary">Nonaktif</span>
                            <?php endif; ?>
                        </td>
                        <td class="text-center">
                            <a href="<?php echo e(route('admin.categories.edit', $category->id)); ?>" class="btn btn-sm btn-outline-warning me-1">
                                <i class="fa fa-edit"></i>
                            </a>
                            <form action="<?php echo e(route('admin.categories.destroy', $category->id)); ?>" method="POST" class="d-inline" onsubmit="return confirm('Apakah Anda yakin ingin menghapus kategori ini?');">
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
                        <td colspan="7" class="text-center py-4 text-muted">
                            Belum ada kategori. Silakan tambahkan kategori baru.
                        </td>
                    </tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>

    <div class="mt-4">
        <?php echo e($categories->links('pagination::bootstrap-5')); ?>

    </div>
</div>
<?php $__env->stopSection(); ?>


<?php echo $__env->make('layouts.admin', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH D:\laragon\www\restaurnat_projeck\resources\views/admin/categories/index.blade.php ENDPATH**/ ?>