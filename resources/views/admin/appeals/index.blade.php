<x-app-layout>
    <div class="mx-auto max-w-6xl px-6 py-10 sm:px-8">
        {{-- Page Header --}}
        <div class="mb-6">
            <h1 class="font-display text-3xl font-bold tracking-tight text-[#0F2A4A]">
                Suspension Appeals
            </h1>
            <p class="mt-1.5 text-sm text-slate-500">
                Review explanations sent by suspended students and decide whether to reactivate their accounts.
            </p>
        </div>

        {{-- Alerts --}}
        @if (session('status'))
            <div class="mb-6 rounded-lg border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm font-medium text-emerald-800">
                {{ session('status') }}
            </div>
        @endif

        @if (session('error'))
            <div class="mb-6 rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-sm font-medium text-red-800">
                {{ session('error') }}
            </div>
        @endif

        {{-- Filters --}}
        <div class="mb-6 flex flex-wrap items-center gap-2.5">
            @php
                $tabs = [
                    ['label' => 'All', 'value' => null, 'count' => $counts['all']],
                    ['label' => 'Pending', 'value' => \App\Models\SuspensionAppeal::STATUS_PENDING, 'count' => $counts['pending']],
                    ['label' => 'Approved', 'value' => \App\Models\SuspensionAppeal::STATUS_APPROVED, 'count' => $counts['approved']],
                    ['label' => 'Declined', 'value' => \App\Models\SuspensionAppeal::STATUS_DECLINED, 'count' => $counts['declined']],
                ];
            @endphp

            @foreach ($tabs as $tab)
                <a href="{{ route('admin.appeals.index', $tab['value'] ? ['status' => $tab['value']] : []) }}"
                   class="inline-flex items-center gap-2 rounded-lg px-4 py-2 text-sm font-semibold transition-colors {{ $status === $tab['value'] ? 'bg-[#0F2A4A] text-white shadow-sm' : 'border border-slate-200 bg-white text-slate-700 hover:bg-slate-50' }}">
                    <span>{{ $tab['label'] }}</span>
                    <span class="rounded-full bg-slate-100 px-2 py-0.5 text-xs font-semibold text-slate-600">{{ $tab['count'] }}</span>
                </a>
            @endforeach
        </div>

        {{-- Appeals --}}
        <div class="space-y-4">
            @forelse ($appeals as $appeal)
                <div class="rounded-xl border border-slate-200 bg-white p-6 shadow-sm">
                    <div class="flex flex-wrap items-start justify-between gap-3">
                        <div>
                            <h2 class="font-semibold text-slate-900">{{ $appeal->user->name }}</h2>
                            <p class="text-xs text-slate-400">{{ $appeal->user->email }}</p>
                        </div>

                        <div class="text-right">
                            <span class="rounded-full px-2.5 py-1 text-xs font-semibold {{ $appeal->statusBadgeClasses() }}">
                                {{ $appeal->status }}
                            </span>
                            <p class="mt-1 text-xs text-slate-400">
                                {{ $appeal->created_at->format('M j, Y - h:i A') }}
                            </p>
                        </div>
                    </div>

                    <div class="mt-4">
                        <h3 class="text-xs font-semibold uppercase tracking-wider text-slate-400">
                            Student's explanation
                        </h3>
                        <div class="mt-2 whitespace-pre-wrap rounded-lg border border-slate-100 bg-slate-50 p-4 font-mono text-xs leading-relaxed text-slate-800">{{ $appeal->message }}</div>
                    </div>

                    @if ($appeal->isPending())
                        <div class="mt-5 grid gap-4 border-t border-slate-100 pt-5 sm:grid-cols-2">
                            {{-- Approve --}}
                            <form method="POST"
                                  action="{{ route('admin.appeals.approve', $appeal) }}"
                                  x-data="{ confirming: false }"
                                  @submit="if (!confirming) { $event.preventDefault(); confirming = true; }">
                                @csrf
                                <button type="submit"
                                        class="w-full rounded-lg bg-emerald-600 px-4 py-2.5 text-sm font-semibold text-white shadow-sm transition-colors hover:bg-emerald-700">
                                    Approve Appeal (Reactivate Account)
                                </button>

                                <x-confirm-dialog
                                    message="Reactivate this account? The student will be able to report and claim items again."
                                    confirm-label="Reactivate" />
                            </form>

                            {{-- Decline --}}
                            <form method="POST" action="{{ route('admin.appeals.decline', $appeal) }}">
                                @csrf
                                <label for="decision_note_{{ $appeal->id }}" class="mb-1 block text-xs font-semibold text-slate-700">
                                    Reason for declining <span class="text-red-500">*</span>
                                </label>
                                <textarea id="decision_note_{{ $appeal->id }}" name="decision_note" rows="2" required maxlength="500"
                                          placeholder="e.g. The reported violation has been confirmed by the office."
                                          class="w-full rounded-lg border-slate-200 bg-slate-50 text-xs text-slate-800 focus:border-red-500 focus:ring-red-500">{{ old('decision_note') }}</textarea>
                                @error('decision_note')
                                    <p class="mt-1 text-xs font-medium text-red-600">{{ $message }}</p>
                                @enderror

                                <button type="submit"
                                        class="mt-2 w-full rounded-lg border border-red-200 bg-white px-4 py-2 text-xs font-semibold text-red-600 transition-colors hover:bg-red-50">
                                    Decline Appeal
                                </button>
                            </form>
                        </div>
                    @else
                        <div class="mt-5 border-t border-slate-100 pt-4 text-xs text-slate-500">
                            Reviewed by {{ $appeal->reviewer?->name ?? 'an administrator' }}
                            on {{ $appeal->reviewed_at?->format('M j, Y - h:i A') }}.

                            @if ($appeal->decision_note)
                                <p class="mt-2 rounded-lg border border-slate-200 bg-slate-50 px-3 py-2 text-slate-700">
                                    {{ $appeal->decision_note }}
                                </p>
                            @endif
                        </div>
                    @endif
                </div>
            @empty
                <div class="rounded-xl border border-slate-200 bg-white px-6 py-12 text-center text-slate-500">
                    No appeals to review.
                </div>
            @endforelse
        </div>

        <div class="mt-6">
            {{ $appeals->links() }}
        </div>
    </div>
</x-app-layout>
