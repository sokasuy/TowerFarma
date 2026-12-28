{{-- Menimpa bawaan paket, yang berisi link demo (Followers, Sales, Friends). --}}
<li class="nav-item dropdown">
    <a href="#" class="nav-link dropdown-toggle" data-bs-toggle="dropdown" role="button" aria-expanded="false">
        <i class="bi bi-person-circle me-1"></i>
        <span class="d-none d-md-inline">{{ auth()->user()->name }}</span>
    </a>
    <ul class="dropdown-menu dropdown-menu-end">
        <li><span class="dropdown-item-text small text-body-secondary">{{ auth()->user()->email }}</span></li>
        <li><hr class="dropdown-divider"></li>
        <li><a href="{{ route('profile.edit') }}" class="dropdown-item"><i class="bi bi-gear me-2"></i>Profil</a></li>
        <li>
            <form action="{{ route('logout') }}" method="post">
                @csrf
                <button type="submit" class="dropdown-item text-danger" data-test="logout-button">
                    <i class="bi bi-box-arrow-right me-2"></i>Keluar
                </button>
            </form>
        </li>
    </ul>
</li>
