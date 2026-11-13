<?php

namespace Tests\Feature;

use App\Filament\Resources\Identities\Pages\ListIdentities;
use App\Filament\Resources\Users\Pages\EditUser;
use App\Filament\Resources\Users\RelationManagers\IdentitiesRelationManager;
use App\Models\Identity;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class IdentityTest extends TestCase
{
    use RefreshDatabase;

    public function test_identities_can_be_attached_to_users(): void
    {
        $identity = Identity::factory()->create();
        $users = User::factory()->count(2)->create();

        $identity->users()->attach($users);

        $this->assertCount(2, $identity->fresh()->users);
        $this->assertTrue($users->first()->identities->contains($identity));
    }

    public function test_administrator_can_manage_identities_in_the_admin_panel(): void
    {
        Role::create(['name' => 'administrator', 'guard_name' => 'web']);

        $user = User::factory()->create();
        $user->assignRole('administrator');

        $identity = Identity::factory()->create([
            'name' => 'Support Desk',
            'email' => 'support@example.com',
        ]);

        $this->actingAs($user)
            ->get('/admin/identities')
            ->assertOk()
            ->assertSee('Support Desk');

        $this->actingAs($user)
            ->get("/admin/identities/{$identity->getKey()}/edit")
            ->assertOk()
            ->assertSee('support@example.com');
    }

    public function test_administrator_can_manage_user_identities_from_the_user_resource(): void
    {
        Role::create(['name' => 'administrator', 'guard_name' => 'web']);

        $administrator = User::factory()->create();
        $administrator->assignRole('administrator');

        $user = User::factory()->create();
        $identity = Identity::factory()->create(['name' => 'Newsletter']);
        $user->identities()->attach($identity);

        $this->actingAs($administrator);

        Livewire::test(IdentitiesRelationManager::class, [
            'ownerRecord' => $user,
            'pageClass' => EditUser::class,
        ])
            ->assertSuccessful()
            ->assertCanSeeTableRecords([$identity]);
    }

    public function test_identity_list_shows_the_number_of_attached_users(): void
    {
        Role::create(['name' => 'administrator', 'guard_name' => 'web']);

        $administrator = User::factory()->create();
        $administrator->assignRole('administrator');

        $identity = Identity::factory()->create();
        $identity->users()->attach(User::factory()->count(2)->create());

        $this->actingAs($administrator);

        Livewire::test(ListIdentities::class)
            ->assertSuccessful()
            ->assertTableColumnStateSet('users_count', 2, $identity);
    }
}
