<?php

use App\Models\SuspensionAppeal;
use App\Models\User;
use Illuminate\Support\Facades\Notification;
use App\Notifications\AccountStatusNotification;

test('a suspended user can send an appeal', function () {
    $user = User::factory()->create(['suspended_at' => now()]);

    $response = $this->actingAs($user)->post('/suspended/appeal', [
        'message' => 'I was suspended by mistake. The item I claimed last week was really mine.',
    ]);

    $response->assertRedirect(route('suspended.show'));

    $this->assertDatabaseHas('suspension_appeals', [
        'user_id' => $user->id,
        'status' => SuspensionAppeal::STATUS_PENDING,
    ]);
});

test('an appeal that is too short is rejected', function () {
    $user = User::factory()->create(['suspended_at' => now()]);

    $response = $this->actingAs($user)->post('/suspended/appeal', [
        'message' => 'please',
    ]);

    $response->assertSessionHasErrors('message');
    $this->assertDatabaseCount('suspension_appeals', 0);
});

test('a user cannot send a second appeal while one is still pending', function () {
    $user = User::factory()->create(['suspended_at' => now()]);

    $user->suspensionAppeals()->create([
        'message' => 'My first appeal, which is long enough to be accepted.',
        'status' => SuspensionAppeal::STATUS_PENDING,
    ]);

    $this->actingAs($user)->post('/suspended/appeal', [
        'message' => 'My second appeal, which is also long enough to be accepted.',
    ]);

    $this->assertDatabaseCount('suspension_appeals', 1);
});

test('an active user cannot send an appeal', function () {
    $user = User::factory()->create(['suspended_at' => null]);

    $this->actingAs($user)->post('/suspended/appeal', [
        'message' => 'I am not suspended but I am trying to appeal anyway.',
    ])->assertRedirect(route('dashboard'));

    $this->assertDatabaseCount('suspension_appeals', 0);
});

test('an admin can approve an appeal and the account is reactivated', function () {
    Notification::fake();

    $admin = User::factory()->create(['role' => 'admin']);
    $student = User::factory()->create(['suspended_at' => now()]);

    $appeal = $student->suspensionAppeals()->create([
        'message' => 'I was suspended by mistake, please review my account again.',
        'status' => SuspensionAppeal::STATUS_PENDING,
    ]);

    $this->actingAs($admin)->post("/admin/appeals/{$appeal->id}/approve");

    expect($student->fresh()->suspended_at)->toBeNull();
    expect($appeal->fresh()->status)->toBe(SuspensionAppeal::STATUS_APPROVED);
    expect($appeal->fresh()->reviewed_by)->toBe($admin->id);

    Notification::assertSentTo($student, AccountStatusNotification::class);
});

test('declining an appeal keeps the account suspended and stores the reason', function () {
    Notification::fake();

    $admin = User::factory()->create(['role' => 'admin']);
    $student = User::factory()->create(['suspended_at' => now()]);

    $appeal = $student->suspensionAppeals()->create([
        'message' => 'I would like my account back, please review it again.',
        'status' => SuspensionAppeal::STATUS_PENDING,
    ]);

    $this->actingAs($admin)->post("/admin/appeals/{$appeal->id}/decline", [
        'decision_note' => 'The reported violation was confirmed by the office.',
    ]);

    expect($student->fresh()->suspended_at)->not->toBeNull();
    expect($appeal->fresh()->status)->toBe(SuspensionAppeal::STATUS_DECLINED);
    expect($appeal->fresh()->decision_note)->toBe('The reported violation was confirmed by the office.');
});

test('declining an appeal without a reason is rejected', function () {
    $admin = User::factory()->create(['role' => 'admin']);
    $student = User::factory()->create(['suspended_at' => now()]);

    $appeal = $student->suspensionAppeals()->create([
        'message' => 'Please reconsider my suspension, it was a misunderstanding.',
        'status' => SuspensionAppeal::STATUS_PENDING,
    ]);

    $this->actingAs($admin)
        ->post("/admin/appeals/{$appeal->id}/decline", ['decision_note' => ''])
        ->assertSessionHasErrors('decision_note');

    expect($appeal->fresh()->status)->toBe(SuspensionAppeal::STATUS_PENDING);
});

test('an appeal that was already reviewed cannot be decided again', function () {
    $admin = User::factory()->create(['role' => 'admin']);
    $student = User::factory()->create(['suspended_at' => now()]);

    $appeal = $student->suspensionAppeals()->create([
        'message' => 'An appeal that has already been reviewed by an administrator.',
        'status' => SuspensionAppeal::STATUS_DECLINED,
    ]);

    $this->actingAs($admin)->post("/admin/appeals/{$appeal->id}/approve");

    expect($student->fresh()->suspended_at)->not->toBeNull();
    expect($appeal->fresh()->status)->toBe(SuspensionAppeal::STATUS_DECLINED);
});

test('a student cannot open the admin appeals page', function () {
    $student = User::factory()->create();

    $this->actingAs($student)->get('/admin/appeals')->assertForbidden();
});
