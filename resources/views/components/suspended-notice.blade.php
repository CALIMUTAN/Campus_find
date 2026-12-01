{{--
    Suspension fix: on-theme notice shown on the login page when a suspended
    account tries to log in, or when an already-logged-in account is suspended
    and gets signed out on its next request.

    Usage:
        @if ($errors->has('suspended'))
            <x-suspended-notice :message="$errors->first('suspended')" />
        @endif
--}}
@props(['message'])

{{-- Pop-up notice --}}
<div
    x-data="{ open: true }"
    x-show="open"
    x-cloak
    x-transition.opacity
    x-on:keydown.escape.window="open = false"
    class="fixed inset-0 z-50 flex items-center justify-center px-4"
    role="alertdialog"
    aria-modal="true"
    aria-labelledby="suspended-notice-title"
>
    <div class="fixed inset-0 bg-slate-900/60" x-on:click="open = false"></div>

    <div
        x-show="open"
        x-transition
        x-on:click.stop
        class="relative w-full max-w-md overflow-hidden rounded-2xl bg-white shadow-xl"
    >
        <div class="flex items-center gap-3 bg-[#0F2A4A] px-6 py-5">
            <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-lg bg-[#F5B301] text-[#0F2A4A]" aria-hidden="true">
                <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round">
                    <circle cx="12" cy="12" r="9"/><path d="m5.6 5.6 12.8 12.8"/>
                </svg>
            </span>
            <h2 id="suspended-notice-title" class="font-display text-xl font-bold text-white">
                Account suspended
            </h2>
        </div>

        <div class="px-6 py-6">
            <p class="text-sm leading-relaxed text-slate-700">{{ $message }}</p>

            <div class="mt-4 rounded-lg border border-slate-200 bg-slate-50 px-4 py-3 text-xs leading-relaxed text-slate-600">
                While your account is suspended you cannot log in, report an item, or claim an item.
                Please contact the Admin if you think this is a mistake.
            </div>

            <button
                type="button"
                x-on:click="open = false"
                class="mt-6 w-full rounded-lg bg-[#0F2A4A] px-5 py-3 font-semibold text-white hover:bg-[#16396a] focus:outline-none focus-visible:ring-2 focus-visible:ring-[#F5B301] focus-visible:ring-offset-2"
            >
                I understand
            </button>
        </div>
    </div>
</div>

{{-- Banner that stays on the page after the pop-up is dismissed, and the
     fallback for browsers with JavaScript turned off. --}}
<div class="mt-4 flex gap-3 rounded-lg border border-[#F5B301] bg-[#FFF8E1] px-4 py-3">
    <span class="mt-0.5 flex h-5 w-5 shrink-0 items-center justify-center rounded-full bg-[#F5B301] text-[#0F2A4A]" aria-hidden="true">
        <svg class="h-3 w-3" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round" stroke-linejoin="round">
            <circle cx="12" cy="12" r="9"/><path d="m5.6 5.6 12.8 12.8"/>
        </svg>
    </span>
    <div class="text-sm leading-relaxed text-[#946200]">
        <span class="font-semibold text-[#0F2A4A]">Account suspended.</span>
        {{ $message }}
    </div>
</div>
