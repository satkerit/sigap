@props([
    'title',
    'description',
])

<div class="flex w-full flex-col gap-2">
    <h1 class="text-2xl font-semibold tracking-tight text-neutral-900 dark:text-white">{{ $title }}</h1>
    <p class="text-sm leading-relaxed text-neutral-600 dark:text-neutral-400">{{ $description }}</p>
</div>
