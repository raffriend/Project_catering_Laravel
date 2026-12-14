<?php $__env->startSection('title', 'Menu Harian'); ?>
<?php $__env->startSection('page_title', 'Kelola Menu Harian (Ampera)'); ?>

<?php $__env->startSection('content'); ?>
<div class="row g-4">
    <!-- Form Tambah Menu Harian -->
    <div class="col-lg-4">
        <div class="card border-0 shadow-sm rounded-3 p-4">
            <h5 class="fw-bold mb-3"><i class="fa fa-plus-circle text-primary me-2"></i>Jadwalkan Menu Harian</h5>
            <form action="<?php echo e(route('admin.daily-menus.store')); ?>" method="POST">
                <?php echo csrf_field(); ?>
                <div class="mb-3">
                    <label class="form-label fw-bold">Pilih Menu Makanan <span class="text-danger">*</span></label>
                    <select name="menu_id" class="form-select <?php $__errorArgs = ['menu_id'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?> is-invalid <?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>" required>
                        <option value="">-- Pilih Menu --</option>
                        <?php $__currentLoopData = $menus; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $m): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                            <option value="<?php echo e($m->id); ?>"><?php echo e($m->name); ?> (<?php echo e($m->formatted_price); ?>)</option>
                        <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                    </select>
                    <?php $__errorArgs = ['menu_id'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?>
                        <div class="invalid-feedback"><?php echo e($message); ?></div>
                    <?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>
                </div>

                <div class="mb-3">
                    <label class="form-label fw-bold">Hari Tayang / Jadwal <span class="text-danger">*</span></label>
                    <select name="day_of_week" class="form-select <?php $__errorArgs = ['day_of_week'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?> is-invalid <?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>" required>
                        <option value="Setiap Hari">Setiap Hari</option>
                        <option value="Senin">Senin</option>
                        <option value="Selasa">Selasa</option>
                        <option value="Rabu">Rabu</option>
                        <option value="Kamis">Kamis</option>
                        <option value="Jumat">Jumat</option>
                        <option value="Sabtu">Sabtu</option>
                        <option value="Minggu">Minggu</option>
                    </select>
                </div>

                <div class="mb-3">
                    <label class="form-label fw-bold">Catatan Waktu Saji</label>
                    <input type="text" name="notes" class="form-control" placeholder="Contoh: Mulai siap pukul 08.00">
                </div>

                <div class="form-check form-switch mb-4">
                    <input class="form-check-input" type="checkbox" name="is_active" id="is_active" value="1" checked>
                    <label class="form-check-label fw-bold" for="is_active">Aktifkan Menu Harian</label>
                </div>

                <button type="submit" class="btn btn-primary w-100 py-2">
                    <i class="fa fa-calendar-check me-1"></i> Tambahkan ke Menu Harian
                </button>
            </form>
        </div>
    </div>

    <!-- Table Daftar Menu Harian -->
    <div class="col-lg-8">
        <div class="card border-0 shadow-sm rounded-3 p-4">
            <h5 class="fw-bold mb-3"><i class="fa fa-calendar-day text-primary me-2"></i>Daftar Jadwal Menu Harian</h5>
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th>Menu</th>
                            <th>Kategori</th>
                            <th>Hari</th>
                            <th>Harga</th>
                            <th>Status</th>
                            <th class="text-center" style="width: 80px;">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php $__empty_1 = true; $__currentLoopData = $dailyMenus; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $daily): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
                            <tr>
                                <td>
                                    <div class="d-flex align-items-center">
                                        <img src="<?php echo e(asset($daily->menu->image ?? 'img/menu-1.jpg')); ?>" alt="" class="rounded me-2" style="width: 40px; height: 40px; object-fit: cover;">
                                        <strong><?php echo e($daily->menu->name ?? '-'); ?></strong>
                                    </div>
                                </td>
                                <td><span class="badge bg-light text-dark border"><?php echo e($daily->menu->category->name ?? '-'); ?></span></td>
                                <td><span class="badge bg-primary"><?php echo e($daily->day_of_week); ?></span></td>
                                <td><strong class="text-success"><?php echo e($daily->menu->formatted_price ?? '-'); ?></strong></td>
                                <td>
                                    <?php if($daily->is_active): ?>
                                        <span class="badge bg-success">Aktif</span>
                                    <?php else: ?>
                                        <span class="badge bg-secondary">Nonaktif</span>
                                    <?php endif; ?>
                                </td>
                                <td class="text-center">
                                    <form action="<?php echo e(route('admin.daily-menus.destroy', $daily->id)); ?>" method="POST" onsubmit="return confirm('Hapus menu harian ini?');">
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
                                <td colspan="6" class="text-center py-4 text-muted">
                                    Belum ada menu yang dijadwalkan sebagai menu harian.
                                </td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>

            <div class="mt-4">
                <?php echo e($dailyMenus->links('pagination::bootstrap-5')); ?>

            </div>
        </div>
    </div>
</div>
<?php $__env->stopSection(); ?>


<?php echo $__env->make('layouts.admin', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH D:\laragon\www\restaurnat_projeck\resources\views/admin/daily-menus/index.blade.php ENDPATH**/ ?>