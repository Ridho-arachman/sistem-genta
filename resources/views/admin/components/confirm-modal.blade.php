@props([
    'event',
    'title',
    'confirmLabel' => 'Hapus',
    'confirmClass' => 'btn btn-primary',
    'method' => 'DELETE',
    'cancelLabel' => 'Batal',
    'iconWrapperClass' => 'w-10 h-10 rounded-full bg-amber-100 grid place-items-center',
    'overlayLeaveStart' => 'opacity-100',
    'overlayLeaveEnd' => 'opacity-0',
])

<div x-data="{ show: false, url: '', name: '' }"
     x-on:{{ $event }}.window="show = true; url = $event.detail.url; name = $event.detail.name"
     x-show="show"
     x-cloak
     class="modal z-[1001]"
     :class="show ? 'modal-open' : ''"
     x-transition:enter="transition ease-out duration-150"
     x-transition:enter-start="opacity-0"
     x-transition:enter-end="opacity-100"
     x-transition:leave="transition ease-in duration-150"
     x-transition:leave-start="{{ $overlayLeaveStart }}"
     x-transition:leave-end="{{ $overlayLeaveEnd }}">
    <div class="modal-box max-w-md"
         x-show="show"
         x-transition:enter="transition ease-out duration-150"
         x-transition:enter-start="opacity-0 scale-95"
         x-transition:enter-end="opacity-100 scale-100"
         x-transition:leave="transition ease-in duration-150"
         x-transition:leave-start="opacity-100 scale-100"
         x-transition:leave-end="opacity-0 scale-95">
        <div class="flex items-center gap-3 mb-4">
            <div class="{{ $iconWrapperClass }}">
                {{ $icon }}
            </div>
            <h3 class="text-lg font-semibold text-gray-900">{{ $title }}</h3>
        </div>
        <p class="text-gray-600 mb-6">{{ $description }}</p>
        <div class="flex gap-3 justify-end">
            <button type="button" x-on:click="show = false" class="btn btn-secondary">{{ $cancelLabel }}</button>
            <form novalidate :action="url" method="POST" class="inline">
                @csrf
                @method($method)
                <button type="submit" class="{{ $confirmClass }}">{{ $confirmLabel }}</button>
            </form>
        </div>
    </div>
</div>
