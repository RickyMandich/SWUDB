<?php

use App\Models\Expansion;
use App\Models\User;
use Database\Seeders\PermissionSeeder;

test('the legal date field belongs to the row form and is saved', function () {
    $this->seed(PermissionSeeder::class);
    $admin = User::factory()->create();
    $admin->givePermissionTo('expansions.manage');
    Expansion::create(['expansion' => 'NXT', 'rotation' => '3', 'legal_date' => '2026-03-01']);

    $this->actingAs($admin)->get(route('admin.expansions.index'))
        ->assertOk()
        ->assertSee('name="legal_date"', false)
        ->assertSee('form="exp-NXT"', false);

    $this->put(route('admin.expansions.update', 'NXT'), ['legal_date' => '2026-03-13', 'rotation' => '3'])
        ->assertSessionHasNoErrors();

    expect(Expansion::find('NXT')->legal_date->toDateString())->toBe('2026-03-13');
});
