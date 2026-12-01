<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\SuspensionAppeal;
use App\Notifications\AccountStatusNotification;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

/**
 * Administrator review of suspension appeals.
 *
 * Approving an appeal reactivates the account. Declining it keeps the
 * account suspended and records the reason for the student.
 */
class SuspensionAppealController extends Controller
{
    /**
     * List the appeals, newest first, optionally filtered by status.
     */
    public function index(Request $request): View
    {
        $status = $request->query('status');

        $appeals = SuspensionAppeal::with(['user', 'reviewer'])
            ->when($status, fn ($query) => $query->where('status', $status))
            ->latest()
            ->paginate(15)
            ->withQueryString();

        $counts = [
            'all' => SuspensionAppeal::count(),
            'pending' => SuspensionAppeal::where('status', SuspensionAppeal::STATUS_PENDING)->count(),
            'approved' => SuspensionAppeal::where('status', SuspensionAppeal::STATUS_APPROVED)->count(),
            'declined' => SuspensionAppeal::where('status', SuspensionAppeal::STATUS_DECLINED)->count(),
        ];

        return view('admin.appeals.index', compact('appeals', 'counts', 'status'));
    }

    /**
     * Approve an appeal and reactivate the student's account.
     */
    public function approve(SuspensionAppeal $appeal): RedirectResponse
    {
        if (! $appeal->isPending()) {
            return back()->with('error', 'This appeal has already been reviewed.');
        }

        $appeal->load('user');

        // Same rule that guards the Users page: only an account this
        // administrator is allowed to reactivate can be reactivated here.
        Gate::authorize('activate', $appeal->user);

        DB::transaction(function () use ($appeal) {
            $appeal->update([
                'status' => SuspensionAppeal::STATUS_APPROVED,
                'reviewed_by' => auth()->id(),
                'reviewed_at' => now(),
            ]);

            $appeal->user->forceFill(['suspended_at' => null])->save();
        });

        $appeal->user->notify(new AccountStatusNotification(
            event: 'appeal_approved',
            title: 'Account Reactivated',
            message: 'Your appeal was approved and your account has been reactivated. You can report and claim items again.',
        ));

        return redirect()->route('admin.appeals.index')
            ->with('status', "{$appeal->user->name}'s account has been reactivated.");
    }

    /**
     * Decline an appeal with a mandatory reason. The account stays suspended.
     */
    public function decline(Request $request, SuspensionAppeal $appeal): RedirectResponse
    {
        if (! $appeal->isPending()) {
            return back()->with('error', 'This appeal has already been reviewed.');
        }

        $validated = $request->validate([
            'decision_note' => ['required', 'string', 'min:5', 'max:500'],
        ], [
            'decision_note.required' => 'Please provide a clear reason for declining this appeal.',
        ]);

        $appeal->load('user');

        $appeal->update([
            'status' => SuspensionAppeal::STATUS_DECLINED,
            'decision_note' => $validated['decision_note'],
            'reviewed_by' => auth()->id(),
            'reviewed_at' => now(),
        ]);

        $appeal->user->notify(new AccountStatusNotification(
            event: 'appeal_declined',
            title: 'Appeal Declined',
            message: "Your appeal was declined. Reason: {$appeal->decision_note}",
        ));

        return redirect()->route('admin.appeals.index')
            ->with('status', 'The appeal has been declined.');
    }
}
