<!-- PRO MAX SERVER-SIDE PAGINATION BAR -->
<div v-if="{{ $metaVar }} && {{ $metaVar }}.total > 0"
     :class="isDark ? 'bg-zinc-900/80 border-zinc-800 text-zinc-400' : 'bg-amber-50/40 border-amber-900/10 text-stone-600'"
     class="mt-4 px-5 py-3.5 rounded-2xl border flex flex-col sm:flex-row sm:items-center justify-between gap-4 transition-colors duration-300">
    <!-- Left: Summary & Per Page -->
    <div class="flex flex-wrap items-center gap-3 text-xs">
        <span>
            Hiển thị
            <strong :class="isDark ? 'text-amber-300' : 'text-stone-900'" class="font-mono font-bold" v-text="{{ $metaVar }}.from || 0"></strong>
            –
            <strong :class="isDark ? 'text-amber-300' : 'text-stone-900'" class="font-mono font-bold" v-text="{{ $metaVar }}.to || 0"></strong>
            trên tổng
            <strong :class="isDark ? 'text-amber-300' : 'text-stone-900'" class="font-mono font-bold" v-text="{{ $metaVar }}.total || 0"></strong>
            bản ghi
        </span>
        <div class="flex items-center space-x-1.5">
            <span>Hiển thị:</span>
            <select v-model.number="{{ $metaVar }}.per_page"
                    @change="{{ $metaVar }}.current_page = 1; {{ $fetchFn }}()"
                    :class="isDark ? 'bg-zinc-800 border-zinc-700 text-zinc-200' : 'bg-white border-amber-900/15 text-stone-800'"
                    class="px-2.5 py-1 rounded-xl border text-xs font-bold focus:outline-none focus:ring-2 focus:ring-amber-500/30 cursor-pointer">
                <option :value="5">5 / trang</option>
                <option :value="10">10 / trang</option>
                <option :value="20">20 / trang</option>
                <option :value="50">50 / trang</option>
            </select>
        </div>
    </div>

    <!-- Right: Page Controls -->
    <div class="flex items-center space-x-1.5" v-if="{{ $metaVar }}.last_page > 1">
        <!-- First Page -->
        <button @click="{{ $metaVar }}.current_page = 1; {{ $fetchFn }}()"
                :disabled="{{ $metaVar }}.current_page <= 1"
                :class="isDark ? 'bg-zinc-800 border-zinc-700 text-zinc-300 hover:bg-zinc-700' : 'bg-white border-amber-900/15 text-stone-600 hover:bg-amber-50'"
                class="w-8 h-8 rounded-xl border flex items-center justify-center text-xs transition disabled:opacity-40 disabled:cursor-not-allowed cursor-pointer"
                title="Trang đầu">
            <i class="fa-solid fa-angles-left text-[10px]"></i>
        </button>

        <!-- Prev Page -->
        <button @click="{{ $metaVar }}.current_page--; {{ $fetchFn }}()"
                :disabled="{{ $metaVar }}.current_page <= 1"
                :class="isDark ? 'bg-zinc-800 border-zinc-700 text-zinc-300 hover:bg-zinc-700' : 'bg-white border-amber-900/15 text-stone-600 hover:bg-amber-50'"
                class="w-8 h-8 rounded-xl border flex items-center justify-center text-xs transition disabled:opacity-40 disabled:cursor-not-allowed cursor-pointer"
                title="Trang trước">
            <i class="fa-solid fa-angle-left text-[10px]"></i>
        </button>

        <!-- Smart Page Numbers -->
        <template v-for="p in getPageNumbers({{ $metaVar }})" :key="'pg-' + p">
            <span v-if="p === '...'" class="px-1.5 text-xs opacity-50 select-none">...</span>
            <button v-else
                    @click="{{ $metaVar }}.current_page = p; {{ $fetchFn }}()"
                    :class="p === {{ $metaVar }}.current_page
                        ? 'bg-gradient-to-r from-amber-600 to-amber-700 text-white border-amber-600 shadow-md shadow-amber-600/25 font-bold'
                        : (isDark ? 'bg-zinc-800 border-zinc-700 text-zinc-300 hover:bg-zinc-700' : 'bg-white border-amber-900/15 text-stone-700 hover:bg-amber-50')"
                    class="min-w-[32px] h-8 px-2 rounded-xl border text-xs font-mono transition cursor-pointer">
                @{{ p }}
            </button>
        </template>

        <!-- Next Page -->
        <button @click="{{ $metaVar }}.current_page++; {{ $fetchFn }}()"
                :disabled="{{ $metaVar }}.current_page >= {{ $metaVar }}.last_page"
                :class="isDark ? 'bg-zinc-800 border-zinc-700 text-zinc-300 hover:bg-zinc-700' : 'bg-white border-amber-900/15 text-stone-600 hover:bg-amber-50'"
                class="w-8 h-8 rounded-xl border flex items-center justify-center text-xs transition disabled:opacity-40 disabled:cursor-not-allowed cursor-pointer"
                title="Trang sau">
            <i class="fa-solid fa-angle-right text-[10px]"></i>
        </button>

        <!-- Last Page -->
        <button @click="{{ $metaVar }}.current_page = {{ $metaVar }}.last_page; {{ $fetchFn }}()"
                :disabled="{{ $metaVar }}.current_page >= {{ $metaVar }}.last_page"
                :class="isDark ? 'bg-zinc-800 border-zinc-700 text-zinc-300 hover:bg-zinc-700' : 'bg-white border-amber-900/15 text-stone-600 hover:bg-amber-50'"
                class="w-8 h-8 rounded-xl border flex items-center justify-center text-xs transition disabled:opacity-40 disabled:cursor-not-allowed cursor-pointer"
                title="Trang cuối">
            <i class="fa-solid fa-angles-right text-[10px]"></i>
        </button>
    </div>
</div>
