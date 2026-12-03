<?php

namespace Database\Seeders;

use App\Actions\AcceptInvitation;
use App\Actions\ChangeMemberRole;
use App\Actions\ChangePlan;
use App\Actions\CreateTenant;
use App\Actions\InviteMember;
use App\Models\Invitation;
use App\Models\Membership;
use App\Models\Project;
use App\Models\Tenant;
use App\Models\User;
use App\Tenancy\CurrentTenant;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Mail;

/**
 * Two organisations with overlapping people. Layla and Omar belong to both,
 * with a different role in each. Password for every account: "password".
 */
class DatabaseSeeder extends Seeder
{
    public function run(
        CreateTenant $createTenant,
        InviteMember $invite,
        AcceptInvitation $accept,
        ChangeMemberRole $changeRole,
        ChangePlan $changePlan,
        CurrentTenant $current,
    ): void {
        Mail::fake();

        $people = collect([
            'layla' => 'Layla Hassan',
            'omar' => 'Omar Nasser',
            'sara' => 'Sara Mansour',
            'nour' => 'Nour Khaled',
            'youssef' => 'Youssef Adel',
        ])->map(fn (string $name, string $key) => User::factory()->create([
            'name' => $name,
            'email' => "{$key}@harbor.test",
            'password' => 'password',
        ]));

        $join = function (Tenant $tenant, User $owner, User $person, string $role) use ($invite, $accept): void {
            $actor = Membership::where('tenant_id', $tenant->id)->where('user_id', $owner->id)->first();
            [$invitation] = $invite->handle($actor, $person->email, $role);
            $accept->handle($invitation, $person);
        };

        Carbon::setTestNow(now()->subDays(21));
        $acme = $createTenant->handle($people['layla'], 'Acme Studio', 'team');

        Carbon::setTestNow(now()->addDays(2));
        $northwind = $createTenant->handle($people['omar'], 'Northwind Traders', 'team');

        Carbon::setTestNow(now()->addDays(3));
        $join($acme, $people['layla'], $people['omar'], 'admin');
        $join($acme, $people['layla'], $people['sara'], 'member');

        Carbon::setTestNow(now()->addDays(2));
        $join($northwind, $people['omar'], $people['layla'], 'member');
        $join($northwind, $people['omar'], $people['youssef'], 'member');

        Carbon::setTestNow(now()->addDays(4));
        $join($acme, $people['omar'], $people['nour'], 'member');
        $changeRole->handle(
            Membership::where('tenant_id', $acme->id)->where('user_id', $people['layla']->id)->first(),
            Membership::where('tenant_id', $acme->id)->where('user_id', $people['nour']->id)->first(),
            'viewer',
        );

        Carbon::setTestNow(now()->addDays(2));
        $changeRole->handle(
            Membership::where('tenant_id', $northwind->id)->where('user_id', $people['omar']->id)->first(),
            Membership::where('tenant_id', $northwind->id)->where('user_id', $people['layla']->id)->first(),
            'viewer',
        );

        Carbon::setTestNow(now()->addDays(5));
        // The same outside address is invited to both organisations.
        $invite->handle(Membership::where('tenant_id', $acme->id)->where('user_id', $people['layla']->id)->first(), 'dana@harbor.test', 'member');
        $invite->handle(Membership::where('tenant_id', $northwind->id)->where('user_id', $people['omar']->id)->first(), 'dana@harbor.test', 'admin');

        Carbon::setTestNow();

        $changePlan->handle($acme, 'team');
        $changePlan->handle($northwind, 'team');
        $people['layla']->forceFill(['current_tenant_id' => $acme->id])->save();

        $projects = [
            [$acme, $people['layla'], [
                ['Website relaunch', 'New marketing site, content migration and redirects.', 'active'],
                ['Q1 pricing review', 'Compare competitor plans and propose three pricing options.', 'active'],
                ['Onboarding emails', 'Five-step lifecycle sequence for new trials.', 'on_hold'],
                ['Brand refresh 2025', 'Logo, palette and type. Delivered.', 'archived'],
            ]],
            [$northwind, $people['omar'], [
                ['Warehouse migration', 'Move stock records to the new warehouse system by March.', 'active'],
                ['Supplier portal', 'Self-service purchase orders for the top 20 suppliers.', 'active'],
                ['Website relaunch', 'Replace the legacy catalogue site.', 'on_hold'],
            ]],
        ];

        foreach ($projects as [$tenant, $creator, $rows]) {
            $current->runAs($tenant, function () use ($rows, $creator): void {
                foreach ($rows as [$name, $description, $status]) {
                    Project::create(['name' => $name, 'description' => $description, 'status' => $status, 'created_by' => $creator->id]);
                }
            });
        }
    }
}
