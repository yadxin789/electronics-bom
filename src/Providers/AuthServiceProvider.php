<?php

namespace ElectronicsBom\Providers;

use ElectronicsBom\Models\BomProject;
use ElectronicsBom\Policies\BomProjectPolicy;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;

class AuthServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        Gate::policy(BomProject::class, BomProjectPolicy::class);

        Gate::define('bom.view', fn ($user, BomProject $project = null): bool => $user !== null);
        Gate::define('bom.create', fn ($user): bool => $user !== null);
        Gate::define('bom.edit', fn ($user, BomProject $project = null): bool => $user !== null && ($project === null || ! $project->isReadOnly()));
        Gate::define('bom.delete', fn ($user, BomProject $project = null): bool => $user !== null && ($project === null || ! $project->isReadOnly()));
        Gate::define('bom.snapshot', fn ($user): bool => $user !== null);
        Gate::define('bom.export', fn ($user): bool => $user !== null);
    }
}
