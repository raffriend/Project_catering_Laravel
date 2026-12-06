@extends(Auth::user()->isCustomer() ? 'layouts.public' : 'layouts.admin')

@section('title', 'Daftar Notifikasi')
@section('page_title', 'Pusat Notifikasi')

@section('hero')
@if(Auth::user()->isCustomer())
<div class="container-xxl py-5 bg-dark hero-header mb-5">
    <div class="container text-center my-5 pt-5 pb-4">
        <h1 class="display-3 text-white mb-3 animated slideInDown">Notifikasi Saya</h1>
        <nav aria-label="breadcrumb">
            <ol class="breadcrumb justify-content-center text-uppercase">
                <li class="breadcrumb-item"><a href="{{ route('home') }}">Beranda</a></li>
                <li class="breadcrumb-item"><a href="{{ route('customer.dashboard') }}">Dashboard</a></li>
                <li class="breadcrumb-item text-white active" aria-current="page">Notifikasi</li>
            </ol>
        </nav>
    </div>
</div>
@endif
@endsection

@section('content')
<div class="{{ Auth::user()->isCustomer() ? 'container-xxl py-5' : '' }}">
    <div class="{{ Auth::user()->isCustomer() ? 'container' : '' }}">
        <div class="card border-0 shadow-sm rounded-3 p-4">
            <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-4 border-bottom pb-3">
                <div>
                    <h5 class="fw-bold mb-1"><i class="fa fa-bell text-primary me-2"></i>Semua Notifikasi</h5>
                    <small class="text-muted">Anda memiliki <strong>{{ $unreadCount }}</strong> notifikasi yang belum dibaca.</small>
                </div>
                <div class="d-flex align-items-center gap-2 flex-wrap">
                    <div class="btn-group btn-group-sm" role="group">
                        <a href="{{ route('notifications.index', ['filter' => 'all']) }}" class="btn {{ $filter !== 'unread' ? 'btn-primary' : 'btn-outline-primary' }}">Semua</a>
                        <a href="{{ route('notifications.index', ['filter' => 'unread']) }}" class="btn {{ $filter === 'unread' ? 'btn-primary' : 'btn-outline-primary' }}">Belum Dibaca ({{ $unreadCount }})</a>
                    </div>
                    @if($unreadCount > 0)
                        <form action="{{ route('notifications.read-all') }}" method="POST" class="m-0">
                            @csrf
                            <button type="submit" class="btn btn-sm btn-outline-success">
                                <i class="fa fa-check-double me-1"></i> Tandai Semua Sudah Dibaca
                            </button>
                        </form>
                    @endif
                </div>
            </div>

            @forelse($notifications as $notif)
                @php
                    $data = $notif->data ?? [];
                    $isUnread = is_null($notif->read_at);
                    $level = $data['level'] ?? 'info';
                    $icon = $data['icon'] ?? 'fa-bell';
                @endphp
                <div class="p-3 rounded-3 border mb-3 {{ $isUnread ? 'border-primary bg-light' : 'bg-white' }}">
                    <div class="d-flex justify-content-between align-items-start gap-3 flex-wrap">
                        <div class="d-flex align-items-start gap-3 flex-grow-1">
                            <div class="rounded-circle p-3 bg-{{ $level }} bg-opacity-10 text-{{ $level }} flex-shrink-0" style="width: 46px; height: 46px; display:flex; align-items:center; justify-content:center;">
                                <i class="fa {{ $icon }}"></i>
                            </div>
                            <div>
                                <div class="d-flex align-items-center gap-2 mb-1 flex-wrap">
                                    <h6 class="fw-bold mb-0">{{ $data['title'] ?? 'Notifikasi' }}</h6>
                                    @if($isUnread)
                                        <span class="badge bg-primary">Belum Dibaca</span>
                                    @else
                                        <span class="badge bg-light text-muted border">Sudah Dibaca</span>
                                    @endif
                                    @if(!empty($data['order_number']))
                                        <span class="badge bg-dark">{{ $data['order_number'] }}</span>
                                    @endif
                                </div>
                                <p class="text-muted mb-1 small">{{ $data['description'] ?? '' }}</p>
                                <small class="text-muted">
                                    <i class="fa fa-clock me-1"></i>{{ $notif->created_at->timezone('Asia/Jakarta')->format('d M Y, H:i') }} WIB
                                    ({{ $notif->created_at->timezone('Asia/Jakarta')->diffForHumans() }})
                                </small>
                            </div>
                        </div>

                        <div class="d-flex gap-2 align-items-center flex-shrink-0">
                            @if(!empty($data['url']))
                                <a href="{{ route('notifications.open', $notif->id) }}" class="btn btn-sm btn-primary">
                                    <i class="fa fa-external-link-alt me-1"></i> Buka
                                </a>
                            @endif
                            @if($isUnread)
                                <form action="{{ route('notifications.read', $notif->id) }}" method="POST" class="m-0">
                                    @csrf
                                    <button type="submit" class="btn btn-sm btn-outline-secondary">
                                        <i class="fa fa-check me-1"></i> Tandai Sudah Dibaca
                                    </button>
                                </form>
                            @endif
                        </div>
                    </div>
                </div>
            @empty
                <div class="text-center py-5 text-muted">
                    <i class="fa fa-bell-slash fa-3x mb-3 opacity-50"></i>
                    <h6>Tidak ada notifikasi{{ $filter === 'unread' ? ' yang belum dibaca' : '' }}.</h6>
                </div>
            @endforelse

            <div class="mt-3">
                {{ $notifications->links() }}
            </div>
        </div>
    </div>
</div>
@endsection
