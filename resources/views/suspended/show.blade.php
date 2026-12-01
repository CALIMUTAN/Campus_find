@php
    $input = 'w-full rounded-lg border border-slate-300 px-4 py-3 text-slate-900 placeholder:text-slate-400 focus:border-[#0F2A4A] focus:outline-none focus:ring-2 focus:ring-[#F5B301]/60';
    $button = 'w-full rounded-lg bg-[#0F2A4A] px-5 py-3 font-semibold text-white hover:bg-[#16396a] focus:outline-none focus-visible:ring-2 focus-visible:ring-[#F5B301] focus-visible:ring-offset-2';
@endphp

<x-guest-layout>
    {{-- Pop-up notice, shown once on arrival --}}
    <x-suspended-notice
        message="Your account has been suspended by the administrator, so you cannot report or claim items right now." />

    <h1 class="mt-6 font-display text-3xl font-bold text-[#0F2A4A]">Account suspended</h1>
    <p class="mt-2 text-slate-600">
        Suspended on {{ $user->suspended_at->format('M j, Y') }}. If you think this is a mistake,
        you can send an appeal to the administrator below.
    </p>

    @if (session('status'))
        <div class="mt-6 rounded-lg border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm font-medium text-emerald-800">
            {{ session('status') }}
        </div>
    @endif

    @if (session('error'))
        <div class="mt-6 rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-sm font-medium text-red-800">
            {{ session('error') }}
        </div>
    @endif

    {{-- Existing appeal --}}
    @if ($appeal)
        <div class="mt-8 rounded-xl border border-slate-200 bg-white p-6 shadow-sm">
            <div class="flex flex-wrap items-center justify-between gap-3">
                <h2 class="font-display text-lg font-bold text-[#0F2A4A]">Your appeal</h2>
                <span class="rounded-full px-2.5 py-1 text-xs font-semibold {{ $appeal->statusBadgeClasses() }}">
                    {{ $appeal->status }}
                </span>
            </div>

            <p class="mt-1 text-xs text-slate-400">
                Sent on {{ $appeal->created_at->format('M j, Y - h:i A') }}
            </p>

            <div class="mt-4 whitespace-pre-wrap rounded-lg border border-slate-100 bg-slate-50 p-4 font-mono text-xs leading-relaxed text-slate-800">{{ $appeal->message }}</div>

            @if ($appeal->isPending())
                <p class="mt-4 text-sm text-slate-600">
                    The administrator has not reviewed your appeal yet. You will be notified once a decision is made.
                </p>
            @elseif ($appeal->status === \App\Models\SuspensionAppeal::STATUS_DECLINED)
                <div class="mt-4 rounded-lg border border-red-200 bg-red-50 px-4 py-3">
                    <h3 class="text-xs font-semibold uppercase tracking-wider text-red-700">Reason given</h3>
                    <p class="mt-1 text-sm leading-relaxed text-red-800">{{ $appeal->decision_note }}</p>
                </div>
            @endif
        </div>
    @endif

    {{-- Appeal form, hidden while an appeal is still waiting for review --}}
    @if (! $appeal || ! $appeal->isPending())
        <form method="POST" action="{{ route('suspended.appeal') }}" class="mt-8 space-y-5">
            @csrf

            <div>
                <label for="message" class="mb-1.5 block text-sm font-medium text-slate-800">
                    {{ $appeal ? 'Send another appeal' : 'Explain your side' }}
                </label>
                <textarea id="message" name="message" rows="5" required minlength="20" maxlength="1000"
                          placeholder="Explain why your account should be reactivated."
                          class="{{ $input }}">{{ old('message') }}</textarea>
                <x-input-error :messages="$errors->get('message')" class="mt-2" />
                <p class="mt-1.5 text-xs text-slate-400">Between 20 and 1000 characters.</p>
            </div>

            <button type="submit" class="{{ $button }}">Send appeal to the administrator</button>
        </form>
    @endif

    <form method="POST" action="{{ route('logout') }}" class="mt-8 text-center">
        @csrf
        <button type="submit" class="text-sm font-semibold text-slate-500 underline-offset-2 hover:text-[#0F2A4A] hover:underline">
            Log out
        </button>
    </form>
</x-guest-layout>
