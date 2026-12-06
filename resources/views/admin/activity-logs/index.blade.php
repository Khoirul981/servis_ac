@extends('layouts.app', ['title' => 'Log Aktivitas - Herlink'])

@section('content')
<div class="space-y-4">

    <!-- 1. Kartu Header Halaman Log Aktivitas -->
    <div class="bg-white rounded-2xl border border-[#D6D3C9] border-t-4 border-t-[#164236] p-4 sm:p-5 shadow-xs space-y-1.5">
        <div class="flex items-center justify-between gap-2">
            <span class="text-xs font-bold uppercase tracking-wider text-[#164236]">Audit Trail Sistem</span>
            <span class="px-2.5 py-1 rounded-lg bg-[#EBF2EE] text-[#164236] border border-[#164236]/20 text-xs font-bold whitespace-nowrap shrink-0">
                {{ number_format($logs->total(), 0, ',', '.') }} Aktivitas
            </span>
        </div>
        <h1 class="text-xl sm:text-2xl font-bold text-[#111827] leading-snug">Log Aktivitas Operasional &amp; Data Master</h1>
        <p class="text-xs sm:text-sm text-[#374151]">
            Riwayat perubahan pesanan, pelunasan, dan data master.
        </p>
    </div>

    <!-- 2. Kartu Pencarian & Filter Kategori -->
    <div class="bg-white rounded-2xl border border-[#D6D3C9] p-3.5 sm:p-4 shadow-xs space-y-3">
        <!-- Strip Tab Kategori (1 baris swipeable di HP, rapi di desktop) -->
        <nav aria-label="Filter kategori log"
             class="tab-scroller flex flex-nowrap overflow-x-auto pb-1.5 sm:pb-0 sm:flex-wrap sm:overflow-visible items-center gap-1.5">
            <a href="{{ route('admin.activity-logs.index', array_filter(['search' => $search !== '' ? $search : null])) }}"
               @if($category === 'all') aria-current="page" @endif
               class="shrink-0 whitespace-nowrap min-h-[38px] px-3 py-1.5 rounded-xl text-xs font-bold inline-flex items-center gap-1.5 text-decoration-none transition-colors {{ $category === 'all' ? 'bg-[#164236] text-white shadow-xs' : 'bg-[#F6F5F0] hover:bg-[#EBF2EE] text-[#374151] border border-[#D6D3C9]' }}">
                <span>Semua</span>
                <span class="px-1.5 py-0.5 rounded-full text-[11px] font-bold leading-none {{ $category === 'all' ? 'bg-white text-[#164236]' : 'bg-white text-[#374151] border border-[#D6D3C9]' }}">
                    {{ $categoryCounts['all'] ?? 0 }}
                </span>
            </a>

            @foreach(\App\Models\ActivityLog::CATEGORIES as $catKey => $catLabel)
                <a href="{{ route('admin.activity-logs.index', array_filter(['category' => $catKey, 'search' => $search !== '' ? $search : null])) }}"
                   @if($category === $catKey) aria-current="page" @endif
                   class="shrink-0 whitespace-nowrap min-h-[38px] px-3 py-1.5 rounded-xl text-xs font-bold inline-flex items-center gap-1.5 text-decoration-none transition-colors {{ $category === $catKey ? 'bg-[#164236] text-white shadow-xs' : 'bg-[#F6F5F0] hover:bg-[#EBF2EE] text-[#374151] border border-[#D6D3C9]' }}">
                    <span>{{ $catLabel }}</span>
                    <span class="px-1.5 py-0.5 rounded-full text-[11px] font-bold leading-none {{ $category === $catKey ? 'bg-white text-[#164236]' : 'bg-white text-[#374151] border border-[#D6D3C9]' }}">
                        {{ $categoryCounts[$catKey] ?? 0 }}
                    </span>
                </a>
            @endforeach
        </nav>

        <!-- Form Pencarian -->
        <form method="GET" action="{{ route('admin.activity-logs.index') }}" class="flex flex-col sm:flex-row gap-2 pt-2.5 border-t border-[#E7E5DC]">
            @if($category !== 'all')
                <input type="hidden" name="category" value="{{ $category }}">
            @endif
            <div class="relative flex-1 min-w-0">
                <svg class="w-4 h-4 text-[#6B7280] pointer-events-none absolute left-3.5 top-1/2 -translate-y-1/2" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="m21 21-5.197-5.197m0 0A7.5 7.5 0 1 0 5.196 5.196a7.5 7.5 0 0 0 10.607 10.607Z" />
                </svg>
                <input type="text"
                       name="search"
                       value="{{ $search }}"
                       placeholder="Cari nomor pesanan, masjid, petugas, atau aksi..."
                       class="w-full min-h-[44px] pl-10 pr-3.5 py-2 rounded-xl border border-[#A8A29E] text-sm text-[#111827] placeholder-[#6B7280] bg-white outline-none focus:border-[#164236]">
            </div>
            <div class="flex items-center gap-2 shrink-0">
                <button type="submit"
                        class="flex-1 sm:flex-none min-h-[44px] px-5 py-2 rounded-xl bg-[#164236] hover:bg-[#103128] text-white text-sm font-bold cursor-pointer transition-colors whitespace-nowrap">
                    Cari Log
                </button>
                @if($search !== '' || $category !== 'all')
                    <a href="{{ route('admin.activity-logs.index') }}"
                       class="flex-1 sm:flex-none min-h-[44px] px-4 py-2 rounded-xl border border-[#A8A29E] bg-white hover:bg-[#F6F5F0] text-[#111827] text-sm font-bold inline-flex items-center justify-center text-decoration-none whitespace-nowrap">
                        Reset
                    </a>
                @endif
            </div>
        </form>

        @if($search !== '')
            <p class="text-xs sm:text-sm text-[#374151]">
                Menampilkan <strong class="text-[#111827]">{{ $logs->total() }}</strong> log untuk kata kunci <strong class="text-[#111827]">"{{ $search }}"</strong>.
            </p>
        @endif
    </div>

    <!-- 3. Daftar Kartu Log Aktivitas -->
    <div class="space-y-2.5">
        @forelse($logs as $log)
            <article class="bg-white rounded-2xl border border-[#D6D3C9] p-4 shadow-xs space-y-2.5">
                <div class="space-y-1.5">
                    <div class="flex items-center justify-between gap-2">
                        <span class="text-xs font-bold px-2.5 py-0.5 rounded-md border {{ $log->categoryBadgeClass() }}">
                            {{ $log->categoryLabel() }}
                        </span>
                        <time class="text-xs text-[#6B7280] font-medium whitespace-nowrap">
                            {{ $log->created_at?->translatedFormat('d M Y, H:i') }} WIB
                        </time>
                    </div>

                    <div class="flex flex-wrap items-center gap-1.5">
                        @if($log->order_number)
                            @if($log->order !== null)
                                <a href="{{ route('admin.dashboard', ['tab' => $log->order->adminDashboardTab(), 'search' => $log->order_number]) }}"
                                   class="font-mono text-xs font-bold px-2 py-0.5 rounded-md bg-[#EBF2EE] hover:bg-[#164236] text-[#164236] hover:text-white border border-[#164236]/25 text-decoration-none transition-colors">
                                    {{ $log->order_number }}
                                </a>
                            @else
                                <span class="font-mono text-xs font-bold px-2 py-0.5 rounded-md bg-[#F3F4F6] text-[#6B7280] border border-[#D6D3C9]">
                                    {{ $log->order_number }} (Dihapus)
                                </span>
                            @endif
                        @endif
                        <span class="text-xs sm:text-sm font-bold text-[#111827]">{{ $log->subject_label }}</span>
                    </div>
                </div>

                <div class="space-y-1">
                    <h2 class="text-sm sm:text-base font-bold text-[#111827] leading-snug">{{ $log->title }}</h2>
                    @if($log->description)
                        <p class="text-xs sm:text-sm text-[#374151] leading-relaxed">{{ $log->description }}</p>
                    @endif
                </div>

                @if(is_array($log->meta) && (!empty($log->meta['before']) || !empty($log->meta['after']) || !empty($log->meta['impact'])))
                    <div class="p-2.5 rounded-xl bg-[#FEF7E6]/80 border border-[#C68B2C]/45 space-y-1 text-xs">
                        @if(!empty($log->meta['before']) || !empty($log->meta['after']))
                            <div class="flex flex-col sm:flex-row sm:items-center gap-1 sm:gap-2">
                                @if(!empty($log->meta['before']))
                                    <span class="line-through text-[#991B1B] font-semibold">{{ $log->meta['before'] }}</span>
                                @endif
                                @if(!empty($log->meta['before']) && !empty($log->meta['after']))
                                    <span class="hidden sm:inline text-[#925E12] font-bold">&rarr;</span>
                                @endif
                                @if(!empty($log->meta['after']))
                                    <span class="text-[#164236] font-bold">{{ $log->meta['after'] }}</span>
                                @endif
                            </div>
                        @endif
                        @if(!empty($log->meta['impact']))
                            <div class="text-[#925E12] font-semibold">{{ $log->meta['impact'] }}</div>
                        @endif
                    </div>
                @endif

                <div class="pt-2 border-t border-[#E7E5DC] flex flex-wrap items-center justify-between gap-2 text-xs text-[#6B7280]">
                    <div class="flex items-center gap-1.5">
                        <span>Oleh:</span>
                        <strong class="text-[#111827]">{{ $log->actor_name }}</strong>
                    </div>
                    <span class="px-2 py-0.5 rounded-md bg-[#F6F5F0] border border-[#D6D3C9] text-[#374151] font-semibold">
                        {{ $log->roleLabel() }}
                    </span>
                </div>
            </article>
        @empty
            <div class="bg-white rounded-2xl border border-[#D6D3C9] p-10 text-center text-[#374151] text-sm sm:text-base font-medium space-y-3">
                <p>Belum ada catatan aktivitas yang cocok dengan filter ini.</p>
                @if($search !== '' || $category !== 'all')
                    <a href="{{ route('admin.activity-logs.index') }}"
                       class="inline-flex items-center justify-center min-h-[40px] px-4 py-2 rounded-xl border border-[#A8A29E] bg-white hover:bg-[#F6F5F0] text-[#111827] font-semibold text-sm text-decoration-none">
                        Tampilkan Semua Log
                    </a>
                @endif
            </div>
        @endforelse
    </div>

    <div>
        {{ $logs->links() }}
    </div>

</div>
@endsection
