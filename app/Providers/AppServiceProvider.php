<?php

namespace App\Providers;

use App\CommandPalette\CommandRegistry;
use App\CommandPalette\DefaultCommands;
use App\Models\Project;
use App\Models\Release;
use App\Models\Ticket;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;
use Illuminate\Validation\Rules\Password;
use Laravel\Passport\Passport;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->singleton(CommandRegistry::class, function (): CommandRegistry {
            $registry = new CommandRegistry;

            DefaultCommands::register($registry);

            return $registry;
        });
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        Relation::enforceMorphMap([
            'project' => Project::class,
            'ticket' => Ticket::class,
            'Release' => Release::class
        ]);

        $this->configureDefaults();
        $this->configureMcp();
    }

    /**
     * OAuth consent screen and rate limits for the MCP server (routes/ai.php).
     */
    protected function configureMcp(): void
    {
        Passport::authorizationView('mcp.authorize');

        RateLimiter::for('mcp', fn (Request $request): Limit => Limit::perMinute(120)
            ->by($request->user()?->id ?: $request->ip()));

        RateLimiter::for('mcp-register', fn (Request $request): Limit => Limit::perMinute(10)
            ->by($request->ip()));
    }

    /**
     * Configure default behaviors for production-ready applications.
     */
    protected function configureDefaults(): void
    {
        DB::prohibitDestructiveCommands(
            app()->isProduction(),
        );

        Password::defaults(fn (): ?Password => app()->isProduction()
            ? Password::min(12)
                ->mixedCase()
                ->letters()
                ->numbers()
                ->symbols()
                ->uncompromised()
            : null,
        );

        Model::unguard();
    }
}
