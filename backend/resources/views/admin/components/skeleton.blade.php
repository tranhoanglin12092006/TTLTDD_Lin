<!-- SKELETON SHIMMER ROWS -->
<tr v-if="{{ $loadingVar ?? 'loading' }}" v-for="sk in 4" :key="'sk-' + sk" class="animate-pulse">
    <td colspan="{{ $cols ?? 6 }}" class="px-5 py-4">
        <div class="flex items-center space-x-4">
            <div :class="isDark ? 'bg-zinc-800' : 'bg-amber-100/70'" class="w-12 h-12 rounded-2xl shrink-0"></div>
            <div class="flex-1 space-y-2">
                <div :class="isDark ? 'bg-zinc-800' : 'bg-amber-100/70'" class="h-3.5 rounded-full w-1/3"></div>
                <div :class="isDark ? 'bg-zinc-800/60' : 'bg-amber-100/40'" class="h-2.5 rounded-full w-1/4"></div>
            </div>
            <div :class="isDark ? 'bg-zinc-800' : 'bg-amber-100/70'" class="h-6 rounded-full w-20"></div>
        </div>
    </td>
</tr>
