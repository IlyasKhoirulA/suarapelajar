@props(['title', 'description', 'icon' => 'spark'])

<div {{ $attributes->merge(['class' => 'rounded-2xl border border-dashed border-[#d7e2d9] bg-[#fbfcfb] px-6 py-10 text-center']) }}>
    <span class="mx-auto grid size-12 place-items-center rounded-2xl bg-[#edf5ef] text-leaf">
        <x-admin.icon :name="$icon" class="h-6 w-6" />
    </span>
    <h3 class="mt-4 font-display text-base font-bold text-forest">{{ $title }}</h3>
    <p class="mx-auto mt-2 max-w-xl text-sm leading-6 text-slate-500">{{ $description }}</p>
</div>
