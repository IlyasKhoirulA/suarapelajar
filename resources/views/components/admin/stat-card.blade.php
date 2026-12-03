@props(['label', 'value', 'description', 'icon'])

<article class="rounded-2xl border border-[#e7ece8] bg-white p-5 shadow-sm shadow-forest/[.025] sm:p-6">
    <div class="flex items-start justify-between gap-4">
        <div>
            <p class="text-sm font-semibold text-slate-500">{{ $label }}</p>
            <p class="mt-3 font-display text-3xl font-extrabold tracking-tight text-forest">{{ $value }}</p>
        </div>
        <span class="grid size-11 shrink-0 place-items-center rounded-xl bg-[#edf5ef] text-leaf">
            <x-admin.icon :name="$icon" class="h-5 w-5" />
        </span>
    </div>
    <p class="mt-4 border-t border-slate-100 pt-3 text-xs text-slate-400">{{ $description }}</p>
</article>
