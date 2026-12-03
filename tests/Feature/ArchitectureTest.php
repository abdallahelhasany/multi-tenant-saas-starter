<?php

namespace Tests\Feature;

use App\Tenancy\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Schema;
use Symfony\Component\Finder\Finder;
use Tests\TestCase;

/** Guards that keep isolation structural as the codebase grows. */
class ArchitectureTest extends TestCase
{
    use RefreshDatabase;

    /** Models that hold a tenant_id but are identity records spanning tenants. */
    private const UNSCOPED = ['Membership', 'Invitation'];

    public function test_every_model_with_a_tenant_id_column_is_tenant_scoped(): void
    {
        foreach ((new Finder)->files()->in(app_path('Models'))->name('*.php') as $file) {
            $class = 'App\\Models\\'.$file->getBasename('.php');
            /** @var Model $model */
            $model = new $class;

            if (! Schema::hasColumn($model->getTable(), 'tenant_id') || in_array(class_basename($class), self::UNSCOPED, true)) {
                continue;
            }

            $this->assertContains(BelongsToTenant::class, class_uses_recursive($model), "{$class} has a tenant_id column but is not tenant scoped.");
        }
    }

    public function test_application_code_never_opts_out_of_the_tenant_scope(): void
    {
        foreach ((new Finder)->files()->in(app_path())->name('*.php') as $file) {
            $source = $file->getContents();

            $this->assertStringNotContainsString('withoutGlobalScope', $source, "{$file->getRelativePathname()} bypasses global scopes.");
            $this->assertDoesNotMatchRegularExpression('/DB::table\(\s*[\'"](projects|membership_audits)[\'"]/', $source, "{$file->getRelativePathname()} queries a tenant table without the scope.");
        }
    }

    public function test_migrations_avoid_driver_specific_column_types(): void
    {
        foreach ((new Finder)->files()->in(database_path('migrations'))->name('*.php') as $file) {
            $this->assertDoesNotMatchRegularExpression('/DB::statement|->(jsonb|enum|set)\(/', $file->getContents(), "{$file->getFilename()} is not portable between MySQL and SQLite.");
        }
    }
}
