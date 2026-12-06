@php
    $showItems = $showItems ?? true;
    $showPrices = $showPrices ?? false;
    $editableItems = $editableItems ?? false;
    $totalUnitCount = $order->serviceItems->isNotEmpty() ? $order->serviceItems->sum('quantity') : $order->ac_count;
@endphp

<div class="space-y-3">
    <!-- Blok 1: Pengurus DKM & Jadwal Kunjungan -->
    <div class="rounded-xl bg-[#F6F5F0] border border-[#D6D3C9] divide-y divide-[#D6D3C9]">
        <div class="px-3.5 py-3 flex flex-wrap items-center justify-between gap-2">
            <div>
                <span class="block text-[11px] font-bold uppercase tracking-wider text-[#374151]">Pengurus DKM</span>
                <strong class="block text-sm sm:text-base font-bold text-[#111827] mt-0.5">{{ $order->masjid->pic_name }}</strong>
            </div>
            <span class="px-2.5 py-1 rounded-lg bg-white border border-[#D6D3C9] text-xs sm:text-sm font-mono font-semibold text-[#111827] shrink-0">
                {{ $order->masjid->pic_phone }}
            </span>
        </div>

        <div class="px-3.5 py-3 space-y-0.5">
            <span class="block text-[11px] font-bold uppercase tracking-wider text-[#374151]">Jadwal Kunjungan</span>
            @if($order->service_date)
                <strong class="block text-sm sm:text-base font-bold text-[#111827]">
                    {{ $order->service_date->locale('id')->translatedFormat('l, d F Y') }}
                </strong>
            @endif
            <span class="block text-xs sm:text-sm font-medium text-[#374151]">
                {{ $order->service_time ?? 'Fleksibel' }}
            </span>
        </div>
    </div>

    <!-- Blok 2: Pekerjaan Servis -->
    @if($showItems)
        <div class="space-y-2">
            <div class="flex items-center justify-between gap-2">
                <div class="flex items-center gap-2 flex-wrap">
                    <span class="text-xs font-bold uppercase tracking-wider text-[#374151]">Pekerjaan Servis</span>
                    <span class="px-2.5 py-0.5 rounded-md bg-[#EBF2EE] text-[#164236] border border-[#164236]/20 text-xs font-bold">
                        {{ $totalUnitCount }} Unit AC
                    </span>
                </div>
                @if($editableItems)
                    <button type="button"
                            @click="openAddServiceItem()"
                            class="px-2.5 py-1 rounded-lg bg-[#EBF2EE] hover:bg-[#164236] text-[#164236] hover:text-white border border-[#164236]/25 text-xs font-bold inline-flex items-center gap-1 cursor-pointer transition-colors">
                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 4.5v15m7.5-7.5h-15" />
                        </svg>
                        Tambah
                    </button>
                @endif
            </div>

            @if($editableItems)
                <p class="text-[11px] sm:text-xs text-[#374151] bg-[#FEF7E6]/70 border border-[#C68B2C]/35 rounded-lg px-2.5 py-1.5 leading-snug">
                    Kapasitas PK, kategori, atau jumlah berbeda di lokasi? Sesuaikan item di bawah ini (tarif mengikuti daftar harga resmi).
                </p>
            @endif

            @if($order->serviceItems->isNotEmpty())
                <div class="rounded-xl border border-[#D6D3C9] bg-white divide-y divide-[#D6D3C9] overflow-hidden">
                    @foreach($order->serviceItems as $sItem)
                        <div class="px-3.5 py-2.5 flex items-start justify-between gap-3">
                            <div class="min-w-0">
                                <div class="flex flex-wrap items-center gap-2">
                                    <span class="px-2 py-0.5 rounded-md bg-[#FEF7E6] text-[#925E12] border border-[#C68B2C]/50 text-xs font-bold shrink-0">
                                        {{ $sItem->quantity }}x {{ $sItem->ac_type }}
                                    </span>
                                    <strong class="text-sm sm:text-base font-bold text-[#111827]">{{ $sItem->service_category }}</strong>
                                </div>
                                @if($sItem->room_name)
                                    <span class="block text-xs sm:text-sm text-[#374151] mt-0.5">Ruang: {{ $sItem->room_name }}</span>
                                @endif
                                @if($editableItems)
                                    <div class="mt-2 flex flex-wrap items-center gap-2">
                                        <button type="button"
                                                @click="openEditServiceItem({{ $sItem->id }}, {{ \Illuminate\Support\Js::from($sItem->room_name ?? '') }}, {{ \Illuminate\Support\Js::from($sItem->ac_type) }}, {{ \Illuminate\Support\Js::from($sItem->service_category) }}, {{ (int) $sItem->quantity }})"
                                                class="px-2.5 py-1 rounded-lg bg-[#F6F5F0] hover:bg-[#EBF2EE] text-[#164236] border border-[#D6D3C9] text-xs font-bold cursor-pointer transition-colors">
                                            Edit
                                        </button>
                                        @if($order->serviceItems->count() > 1)
                                            <form action="{{ route('technician.order.service-item.destroy', $sItem->id) }}" method="POST" class="inline" onsubmit="return confirm('Hapus item layanan ini? Biaya awal akan dihitung ulang.')">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" class="px-2.5 py-1 rounded-lg bg-[#FEF2F2] hover:bg-[#FEE2E2] text-[#991B1B] border border-[#FCA5A5] text-xs font-bold cursor-pointer transition-colors">
                                                    Hapus
                                                </button>
                                            </form>
                                        @endif
                                    </div>
                                @endif
                            </div>
                            @if($showPrices)
                                <span class="text-sm font-bold text-[#164236] shrink-0 whitespace-nowrap">
                                    Rp {{ number_format($sItem->subtotal, 0, ',', '.') }}
                                </span>
                            @endif
                        </div>
                    @endforeach
                </div>
            @else
                <div class="px-3.5 py-2.5 rounded-xl border border-[#D6D3C9] bg-white text-sm sm:text-base text-[#111827] font-medium">
                    {{ $order->dkm_complaint }}
                </div>
            @endif
        </div>
    @endif
</div>
