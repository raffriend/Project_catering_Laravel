@php
    $variant = $variant ?? 'admin';
    $isPublic = $variant === 'public';
@endphp

<div class="dropdown notification-bell-wrapper {{ $isPublic ? 'nav-item d-flex align-items-center me-2' : 'me-3' }}">
    <button
        class="btn btn-sm position-relative {{ $isPublic ? 'notification-bell-btn border-0 text-white px-2 py-2' : 'btn-light border rounded-circle d-flex align-items-center justify-content-center' }}"
        style="{{ $isPublic ? '' : 'width: 40px; height: 40px;' }}"
        type="button"
        id="notificationBellDropdown"
        data-bs-toggle="dropdown"
        data-bs-display="static"
        data-bs-auto-close="outside"
        aria-expanded="false"
        aria-label="Notifikasi"
    >
        <i class="fa fa-bell {{ $isPublic ? 'fs-5' : 'text-dark' }}"></i>
        @if(($bellUnreadCount ?? 0) > 0)
            <span class="position-absolute top-0 start-100 translate-middle badge rounded-pill bg-danger" id="notificationUnreadBadge" style="font-size: 0.65rem;">
                {{ $bellUnreadCount > 99 ? '99+' : $bellUnreadCount }}
                <span class="visually-hidden">notifikasi belum dibaca</span>
            </span>
        @endif
    </button>

    <div class="dropdown-menu dropdown-menu-end shadow-lg border-0 p-0 notification-dropdown-menu" aria-labelledby="notificationBellDropdown" style="width: 315px; max-width: 92vw; z-index: 1060;">
        <div class="d-flex justify-content-between align-items-center px-3 py-2 bg-dark text-white rounded-top">
            <div class="fw-bold small">
                <i class="fa fa-bell text-warning me-1"></i> Notifikasi
                @if(($bellUnreadCount ?? 0) > 0)
                    <span class="badge bg-danger ms-1">{{ $bellUnreadCount }} Baru</span>
                @endif
            </div>
            @if(($bellUnreadCount ?? 0) > 0)
                <form action="{{ route('notifications.read-all') }}" method="POST" class="m-0">
                    @csrf
                    <button type="submit" class="btn btn-link btn-sm text-warning text-decoration-none p-0" style="font-size: 0.78rem;">
                        Tandai semua dibaca
                    </button>
                </form>
            @endif
        </div>

        <div class="notification-list-scroll" style="max-height: 360px; overflow-y: auto; overscroll-behavior: contain;">
            @forelse($bellNotifications as $notif)
                @php
                    $data = $notif->data ?? [];
                    $isUnread = is_null($notif->read_at);
                    $level = $data['level'] ?? 'info';
                    $icon = $data['icon'] ?? 'fa-bell';
                @endphp
                <div class="px-3 py-2 border-bottom {{ $isUnread ? 'bg-light' : 'bg-white' }}">
                    <div class="d-flex align-items-start gap-2">
                        <div class="rounded-circle p-2 bg-{{ $level }} bg-opacity-10 text-{{ $level }} flex-shrink-0" style="width: 34px; height: 34px; display:flex; align-items:center; justify-content:center;">
                            <i class="fa {{ $icon }} small"></i>
                        </div>
                        <div class="flex-grow-1 min-w-0">
                            <div class="d-flex justify-content-between align-items-start gap-1">
                                <a href="{{ route('notifications.open', $notif->id) }}" class="text-decoration-none text-dark fw-bold small d-block">
                                    {{ $data['title'] ?? 'Notifikasi' }}
                                </a>
                                @if($isUnread)
                                    <span class="badge bg-primary rounded-pill flex-shrink-0" style="font-size: 0.6rem;">Baru</span>
                                @endif
                            </div>
                            <a href="{{ route('notifications.open', $notif->id) }}" class="text-decoration-none text-muted d-block" style="font-size: 0.8rem; line-height: 1.35;">
                                {{ \Illuminate\Support\Str::limit($data['description'] ?? '', 110) }}
                            </a>
                            <div class="d-flex justify-content-between align-items-center mt-1">
                                <small class="text-muted" style="font-size: 0.72rem;">
                                    <i class="fa fa-clock me-1"></i>{{ $notif->created_at->timezone('Asia/Jakarta')->diffForHumans() }}
                                </small>
                                @if($isUnread)
                                    <form action="{{ route('notifications.read', $notif->id) }}" method="POST" class="m-0">
                                        @csrf
                                        <button type="submit" class="btn btn-link btn-sm text-primary text-decoration-none p-0" style="font-size: 0.72rem;">
                                            Tandai sudah dibaca
                                        </button>
                                    </form>
                                @else
                                    <small class="text-muted" style="font-size: 0.72rem;"><i class="fa fa-check me-1"></i>Dibaca</small>
                                @endif
                            </div>
                        </div>
                    </div>
                </div>
            @empty
                <div class="text-center py-4 px-3 text-muted">
                    <i class="fa fa-bell-slash fa-2x mb-2 opacity-50"></i>
                    <p class="mb-0 small">Belum ada notifikasi.</p>
                </div>
            @endforelse
        </div>

        <div class="p-2 text-center bg-light rounded-bottom border-top">
            <a href="{{ route('notifications.index') }}" class="btn btn-sm btn-outline-primary w-100 fw-bold">
                Lihat Semua Notifikasi
            </a>
        </div>
    </div>
</div>
