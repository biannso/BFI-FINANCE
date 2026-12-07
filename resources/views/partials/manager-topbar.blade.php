<header class="topbar">
    <button class="mobile-menu" type="button" aria-label="Buka menu" aria-expanded="false" aria-controls="manager-sidebar">☰</button>
    <div class="topbar-context"><span class="context-mark">⌂</span><span>{{ auth()->user()->company_name ?: 'Cabang operasional' }}</span></div>
    <div class="topbar-actions">
        <a class="access-link" href="{{ route('manager.accounts.index') }}"><span>♙</span>Hak Akses</a>
        <div class="user-profile"><span class="avatar">{{ strtoupper(substr(auth()->user()->name, 0, 1)) }}</span><span class="user-copy"><strong>{{ auth()->user()->name }}</strong><small>Operational Manager</small></span></div>
        <form method="POST" action="{{ route('logout') }}">@csrf<button class="logout-button" type="submit">Keluar</button></form>
    </div>
</header>
<script>
    const managerMenuButton = document.querySelector('.mobile-menu');
    const managerSidebar = document.getElementById('manager-sidebar');
    managerMenuButton?.addEventListener('click', () => {
        const isOpen = managerSidebar.classList.toggle('sidebar-open');
        managerMenuButton.setAttribute('aria-expanded', String(isOpen));
    });
</script>
