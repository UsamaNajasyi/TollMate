<aside class="admin-sidebar">
    <div class="admin-sidebar-head">
        <span class="eyebrow">RUANG ADMIN</span>
        <h2>Kelola data</h2>
        <p>Semua yang menggerakkan kalkulator TollMate.</p>
    </div>
    <nav class="admin-nav" aria-label="Kelola data">
        <a href="{{ route('admin.overview') }}" @class(['active' => request()->routeIs('admin.overview')])>Ringkasan dataset</a>
        @foreach($resources as $slug => $item)
            <a href="{{ route('admin.index', $slug) }}" @class(['active' => ($resource ?? null) === $slug])>{{ $item['title'] }}</a>
        @endforeach
    </nav>
    <div class="admin-sidebar-foot">
        <a href="{{ route('home') }}">← Kembali ke situs</a>
    </div>
</aside>
