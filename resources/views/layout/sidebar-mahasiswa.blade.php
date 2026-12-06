 <li class="nav-item">
    <a href="{{ route('mahasiswa.beranda') }}" class="nav-link {{ request()->routeIs('mahasiswa.beranda', 'mahasiswa.ajukan') ? 'active' : '' }}">
        <i class="nav-icon bi bi-house"></i>
        <p>Beranda</p>
    </a>
</li>

<li class="nav-item">
    <a href="{{ route('mahasiswa.status-lab') }}" class="nav-link {{ request()->routeIs('mahasiswa.status-lab') ? 'active' : '' }}">
        <i class="nav-icon bi bi-hdd-stack"></i>
        <p>Status Lab</p>
    </a>
</li>

<li class="nav-item">
    <a href="{{ route('mahasiswa.riwayat') }}" class="nav-link {{ request()->routeIs('mahasiswa.riwayat') ? 'active' : '' }}">
        <i class="nav-icon bi bi-clock-history"></i>
        <p>Riwayat</p>
    </a>
</li>

<li class="nav-item">
    <a href="{{ route('mahasiswa.notifikasi') }}" class="nav-link {{ request()->routeIs('mahasiswa.notifikasi') ? 'active' : '' }}">
        <i class="nav-icon bi bi-bell"></i>
        <p>Notifikasi</p>
    </a>
</li>

<li class="nav-item">
    <a href="{{ route('mahasiswa.akun') }}" class="nav-link {{ request()->routeIs('mahasiswa.akun') ? 'active' : '' }}">
        <i class="nav-icon bi bi-person"></i>
        <p>Akun</p>
    </a>
</li>