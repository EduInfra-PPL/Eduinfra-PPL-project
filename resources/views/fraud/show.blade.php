<x-layouts.app title="Detail Tiket Investigasi #{{ $ticket->ticket_code }}">
    <div class="max-w-5xl mx-auto px-4 lg:px-6 pb-12 antialiased font-sans space-y-6">
        <div class="flex items-center justify-between">
            <a href="{{ route('fraud.index') }}" class="text-xs font-extrabold text-[#FF5C2A] hover:underline">&larr; Kembali ke Konsol Investigasi Fraud</a>
            <span class="px-3 py-1 rounded-full bg-[#14171F] text-white text-xs font-black">#{{ $ticket->ticket_code }}</span>
        </div>

        <div class="bg-white rounded-3xl p-6 border border-slate-100 shadow-xs space-y-4">
            <div class="flex flex-wrap items-center gap-2">
                <span class="px-2.5 py-0.5 rounded-full text-[10px] font-black bg-rose-50 text-rose-700 border border-rose-200">RISIKO {{ $ticket->risk_label }}</span>
                <span class="px-2.5 py-0.5 rounded-full text-[10px] font-bold bg-slate-100 text-slate-700">{{ $ticket->status_label }}</span>
                @if ($ticket->escrow_frozen)
                    <span class="px-2.5 py-0.5 rounded-full text-[10px] font-black bg-[#FF5C2A] text-white">ESCROW DIBEKUKAN</span>
                @endif
            </div>

            <h1 class="text-xl font-black text-[#14171F]">{{ $ticket->indication_title }}</h1>
            <p class="text-xs text-slate-500">
                {{ $ticket->target_school_name }} • {{ $ticket->target_region_name }} • Vendor: <strong>{{ $ticket->target_vendor_name }}</strong>
            </p>
            <div class="p-4 rounded-2xl bg-[#F8FAFC] border border-slate-200/70 text-xs text-slate-700 leading-relaxed">
                {{ $ticket->claim_detail }}
            </div>
            <div class="text-[11px] font-mono text-slate-500">
                Integrity Hash SHA-256: {{ $ticket->integrity_hash }}
            </div>
        </div>
    </div>
</x-layouts.app>
