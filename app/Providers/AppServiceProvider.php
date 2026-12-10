<?php

namespace App\Providers;

use App\Contracts\GeocoderInterface;
use App\Contracts\MessagingNotifierInterface;
use App\Contracts\UploadScannerInterface;
use App\Models\ContractType;
use App\Models\Document;
use App\Models\Dossier;
use App\Models\MotoElectrique;
use App\Models\User;
use App\Policies\AuditPolicy;
use App\Policies\DocumentPolicy;
use App\Policies\DossierPolicy;
use App\Policies\MotoElectriquePolicy;
use App\Policies\UserPolicy;
use App\Services\MenuService;
use App\Services\NominatimGeocoder;
use App\Services\NullMessagingNotifier;
use App\Services\SignatureUploadScanner;
use App\Support\AuditSanitizer;
use App\Support\SorocCache;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Database\Connection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Events\QueryExecuted;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;
use Illuminate\Validation\Rules\Password;
use LogicException;
use Spatie\Activitylog\Models\Activity;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->bind(GeocoderInterface::class, NominatimGeocoder::class);
        $this->app->bind(MessagingNotifierInterface::class, NullMessagingNotifier::class);
        $this->app->bind(UploadScannerInterface::class, SignatureUploadScanner::class);
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(MenuService $menuService): void
    {
        Model::preventLazyLoading(! app()->isProduction());

        if ((app()->isProduction() || config('soroc.force_https', false)) && ! app()->runningInConsole()) {
            URL::forceScheme('https');
        }

        $slowMs = max(50, (int) config('soroc.slow_query_threshold_ms', 250));
        DB::whenQueryingForLongerThan($slowMs, function (Connection $connection, QueryExecuted $event) use ($slowMs): void {
            if ($event->time >= $slowMs) {
                Log::warning('SOROC-P slow SQL query', [
                    'connection' => $connection->getName(),
                    'time_ms' => $event->time,
                    'sql' => $event->sql,
                ]);
            }
        });

        Gate::policy(Dossier::class, DossierPolicy::class);
        Gate::policy(Document::class, DocumentPolicy::class);
        Gate::policy(User::class, UserPolicy::class);
        Gate::policy(Activity::class, AuditPolicy::class);
        Gate::policy(MotoElectrique::class, MotoElectriquePolicy::class);

        $this->configureRateLimiters();
        $this->registerCacheInvalidation();

        // Le rôle 'admin' actif dispose de tous les droits via Gate::before.
        Gate::before(function ($user, string $ability): ?bool {
            return ($user->hasRole('admin') && ($user->is_active ?? false)) ? true : null;
        });

        // Politique de mots de passe forte : 12 caractères min., complexité et non compromis.
        Password::defaults(function (): Password {
            return Password::min(12)
                ->letters()
                ->mixedCase()
                ->numbers()
                ->symbols()
                ->uncompromised();
        });

        // Enrichir chaque entrée d'audit (IP, navigateur) et masquer les champs sensibles.
        Activity::saving(function (Activity $activity): void {
            AuditSanitizer::prepare($activity);
        });

        // Immuabilité du journal d'audit : aucune modification ni suppression unitaire autorisée.
        Activity::updating(function (): void {
            throw new LogicException('Les journaux d\'audit sont immuables et ne peuvent pas être modifiés.');
        });
        Activity::deleting(function (): void {
            throw new LogicException('Les journaux d\'audit sont immuables et ne peuvent pas être supprimés.');
        });

        // Partager le menu filtré côté serveur et le fil d'Ariane au layout admin.
        View::composer('layouts.admin', function (\Illuminate\View\View $view) use ($menuService): void {
            $user = auth()->user();

            $view->with([
                'adminMenu' => $menuService->forUser($user),
                'breadcrumbs' => $menuService->breadcrumbs(Route::currentRouteName()),
            ]);
        });
    }

    private function configureRateLimiters(): void
    {
        $key = fn (Request $request): string => $request->user()
            ? 'user:'.$request->user()->id
            : 'ip:'.$request->ip();

        RateLimiter::for('web-global', fn (Request $request) => Limit::perMinute(180)->by($key($request)));

        RateLimiter::for('live-search', fn (Request $request) => Limit::perMinute(90)->by($key($request)));

        RateLimiter::for('documents', fn (Request $request) => Limit::perMinute(120)->by($key($request)));

        RateLimiter::for('uploads', fn (Request $request) => Limit::perMinute(30)->by($key($request)));

        RateLimiter::for('sensitive-writes', fn (Request $request) => Limit::perMinute(40)->by($key($request)));
    }

    private function registerCacheInvalidation(): void
    {
        ContractType::saved(fn () => SorocCache::forgetContractTypes());
        ContractType::deleted(fn () => SorocCache::forgetContractTypes());

        Dossier::saved(fn () => SorocCache::forgetDossierCounts());
        Dossier::deleted(fn () => SorocCache::forgetDossierCounts());
        Dossier::restored(fn () => SorocCache::forgetDossierCounts());

        User::saved(fn () => SorocCache::forgetUsersAndMenus());
        User::deleted(fn () => SorocCache::forgetUsersAndMenus());
    }
}
