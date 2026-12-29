<?php

use App\Models\AdministratorAccounts;
use App\Models\Page;
use App\Models\User;
use Illuminate\Validation\ValidationException;

test('only active Super Admins can manage other administrators', function () {
    $this->withoutVite();
    $admin = User::factory()->create(['role' => 'admin']);
    $super = User::factory()->create(['role' => 'super_admin']);

    $this->actingAs($admin)->get('/admin/users')->assertForbidden();
    $this->actingAs($super)->get('/admin/users')->assertOk();
    app(AdministratorAccounts::class)->save($admin, ['disabled_at' => now()]);
    $this->actingAs($admin->refresh())->get('/admin/events')->assertForbidden();
});

test('the last active Super Admin cannot be disabled demoted or removed', function () {
    $last = User::factory()->create(['role' => 'super_admin']);
    $accounts = app(AdministratorAccounts::class);

    expect(fn () => $accounts->save($last, ['disabled_at' => now()]))->toThrow(ValidationException::class);
    expect(fn () => $accounts->save($last, ['role' => 'admin']))->toThrow(ValidationException::class);
    expect(fn () => $accounts->delete($last))->toThrow(ValidationException::class);

    User::factory()->create(['role' => 'super_admin']);
    $accounts->delete($last);
    expect($last->fresh()->trashed())->toBeTrue();
});

test('publishing requires both languages and exposes neither when incomplete', function () {
    $super = User::factory()->create(['role' => 'super_admin']);
    $page = Page::create(['title' => 'English only', 'slug' => 'english-only',
        'content' => ['blocks' => [['type' => 'paragraph', 'data' => ['text' => 'Draft']]]]]);

    expect(fn () => $page->publish($super))->toThrow(ValidationException::class);
    $this->get('/en/Pages/english-only')->assertNotFound();
    $this->get('/dv/Pages/english-only')->assertNotFound();
});
