<?php

namespace App\Http\Controllers;

use App\Models\SuspensionAppeal;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * The locked page a suspended student is sent to, and the appeal they
 * can send from it. Reachable while suspended; see EnsureUserIsActive.
 */
class SuspensionAppealController extends Controller
{
    /**
     * Show the suspension notice and the appeal form or its status.
     */
    public function show(Request $request): View|RedirectResponse
    {
        $user = $request->user();

        // An active account has no business on this page.
        if (! $user->suspended_at) {
            return redirect()->route('dashboard');
        }

        $appeal = $user->suspensionAppeals()->latest()->first();

        return view('suspended.show', compact('user', 'appeal'));
    }

    /**
     * Store a new appeal for the signed-in suspended student.
     */
    public function store(Request $request): RedirectResponse
    {
        $user = $request->user();

        if (! $user->suspended_at) {
            return redirect()->route('dashboard');
        }

        // One appeal at a time, so the administrator is not flooded.
        if ($user->suspensionAppeals()->where('status', SuspensionAppeal::STATUS_PENDING)->exists()) {
            return back()->with('error', 'You already have an appeal waiting for review.');
        }

        $validated = $request->validate([
            'message' => ['required', 'string', 'min:20', 'max:1000'],
        ], [
            'message.required' => 'Please explain why your account should be reactivated.',
            'message.min' => 'Please give at least a sentence or two so the administrator can review your appeal.',
        ]);

        $user->suspensionAppeals()->create([
            'message' => $validated['message'],
            'status' => SuspensionAppeal::STATUS_PENDING,
        ]);

        return redirect()->route('suspended.show')
            ->with('status', 'Your appeal has been sent to the administrator.');
    }
}
