<?php

namespace App\Providers\Filament;

use App\Filament\Admin\Auth\Login;
use App\Filament\Admin\Pages\Dashboard;
use App\Filament\Admin\Widgets\CalendarViewings;
use App\Filament\Admin\Widgets\CategoryLeaders;
use App\Filament\Admin\Widgets\CommissionTrend;
use App\Filament\Admin\Widgets\CrmStatsOverview;
use App\Filament\Admin\Widgets\TopAgents;
use App\Http\Middleware\TrustCrmHost;
use Filament\Http\Middleware\Authenticate;
use Filament\Http\Middleware\AuthenticateSession;
use Filament\Http\Middleware\DisableBladeIconComponents;
use Filament\Http\Middleware\DispatchServingFilamentEvent;
use Filament\Panel;
use Filament\PanelProvider;
use Illuminate\Cookie\Middleware\AddQueuedCookiesToResponse;
use Illuminate\Cookie\Middleware\EncryptCookies;
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Illuminate\Routing\Middleware\SubstituteBindings;
use Illuminate\Session\Middleware\StartSession;
use Illuminate\View\Middleware\ShareErrorsFromSession;

class AdminPanelProvider extends PanelProvider
{
    public function panel(Panel $panel): Panel
    {
        return $panel
            ->id('admin')
            // CRM is served straight from the domain root - the main screen
            // is https://crm.pardodlaimigs.lv/ without /admin or /public.
            // Only pin the panel to the CRM subdomain once the public site is
            // switched on (it then owns the public domain); while WordPress is
            // still the public site everything keeps working as before.
            ->domain((app()->environment('production') && config('site.enabled')) ? config('wp-bridge.host') : null)
            ->path('/')
            ->brandName('Pārdod Laimīgs - CRM')
            ->brandLogo(asset('images/favicon-180x180.jpg'))
            ->brandLogoHeight('2rem')
            ->favicon(asset('images/favicon-32x32.jpg'))
            ->colors([
                'primary' => '#285854',
                'gray' => '#414042',
                'success' => '#0f7d60',
                'warning' => '#f97316',
                'danger' => '#cf2e2e',
                'info' => '#236D63',
            ])
            ->renderHook('panels::body.start', fn () => view('filament.brand-fonts'))
            ->renderHook('panels::body.end', fn () => view('filament.notice-popup'))
            ->renderHook('panels::body.end', fn () => view('filament.feature-announcement'))
            ->renderHook('panels::body.end', fn () => view('filament.auth-logout-popup'))
            ->renderHook('panels::body.end', fn () => view('filament.partials.sold-celebration'))
            ->renderHook('panels::body.end', fn () => view('filament.partials.calendar-quick-add'))
            ->renderHook('panels::body.end', fn () => view('filament.partials.offer-email-popup'))
            ->renderHook('panels::body.end', fn () => view('filament.partials.photo-preview'))
            ->renderHook('panels::head.end', fn () => view('filament.phone-assets'))
            ->renderHook('panels::head.end', fn () => view('filament.calendar-assets'))
            ->renderHook('panels::styles.after', fn () => view('filament.page-animations'))
            ->renderHook('panels::styles.after', fn () => view('filament.filament-custom-inline'))
            ->renderHook('panels::scripts.after', fn () => view('filament.badge-poll'))
            ->renderHook('panels::scripts.after', fn () => view('filament.table-tooltip'))
            ->renderHook('panels::scripts.after', fn () => view('filament.table-email-break'))
            ->renderHook('panels::scripts.after', fn () => view('filament.modal-drag-guard'))
            ->renderHook('panels::sidebar.logo.after', fn () => view('filament.mobile-sidebar'))
            ->renderHook('panels::sidebar.nav.end', fn () => view('filament.sidebar-version'))
            ->discoverResources(in: app_path('Filament/Admin/Resources'), for: 'App\\Filament\\Admin\\Resources')
            ->discoverClusters(in: app_path('Filament/Admin/Clusters'), for: 'App\\Filament\\Admin\\Clusters')
            ->discoverPages(in: app_path('Filament/Admin/Pages'), for: 'App\\Filament\\Admin\\Pages')
            ->pages([
                Dashboard::class,
            ])
            ->discoverWidgets(in: app_path('Filament/Admin/Widgets'), for: 'App\\Filament\\Admin\\Widgets')
            ->widgets([
                CrmStatsOverview::class,
                TopAgents::class,
                CategoryLeaders::class,
                CommissionTrend::class,
                CalendarViewings::class,
            ])
            ->middleware([
                TrustCrmHost::class,
                EncryptCookies::class,
                AddQueuedCookiesToResponse::class,
                StartSession::class,
                AuthenticateSession::class,
                ShareErrorsFromSession::class,
                PreventRequestForgery::class,
                SubstituteBindings::class,
                DisableBladeIconComponents::class,
                DispatchServingFilamentEvent::class,
            ])
            ->authMiddleware([
                Authenticate::class,
            ])
            ->login(Login::class)
            ->navigationGroups([
                'CRM',
                'Darbplūsma',
                'Izglītība',
                'Sistēma',
            ]);
    }
}
