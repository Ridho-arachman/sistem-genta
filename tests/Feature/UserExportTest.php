<?php

use App\Models\Dapur;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->admin = User::factory()->admin()->create();
    $this->pengawas = User::factory()->pengawas()->create();
});

test('admin users index pagination perPage 10', function () {
    User::factory()->count(12)->pengawas()->create();

    $response = $this->actingAs($this->admin)
        ->get(route('admin.users'))
        ->assertOk();

    $response->assertViewHas('users', fn ($p) => $p->perPage() === 10);
});

test('admin can export users to xlsx', function () {
    $dapur = Dapur::factory()->create();
    $this->pengawas->dapurs()->attach($dapur->id);

    $this->actingAs($this->admin)
        ->get(route('admin.users.export', ['format' => 'xlsx']))
        ->assertOk()
        ->assertHeader('Content-Type', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet')
        ->assertHeaderContains('Content-Disposition', 'data-user-');
});

test('admin can export users to pdf', function () {
    $this->actingAs($this->admin)
        ->get(route('admin.users.export', ['format' => 'pdf']))
        ->assertOk()
        ->assertSee('Data User');
});

test('non-admin cannot access users export (redirect by role middleware)', function () {
    $this->actingAs($this->pengawas)
        ->get(route('admin.users.export', ['format' => 'xlsx']))
        ->assertStatus(302);
});

test('users index respects role filter', function () {
    $pimpinan = User::factory()->create(['role' => 'pimpinan']);

    $response = $this->actingAs($this->admin)
        ->get(route('admin.users', ['role' => 'pimpinan']))
        ->assertOk();

    $response->assertSee($pimpinan->name)
        ->assertDontSee($this->pengawas->name);
});
