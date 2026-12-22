<?php

namespace Azuriom\Plugin\Jobs\Providers;

use Azuriom\Extensions\Plugin\BaseRouteServiceProvider;
use Illuminate\Support\Facades\Route;

class RouteServiceProvider extends BaseRouteServiceProvider
{
    public function loadRoutes(): void
    {
        Route::middleware('web')
            ->prefix('candidature-staff')
            ->name($this->plugin->id.'.')
            ->group(plugin_path($this->plugin->id.'/routes/web.php'));

        Route::redirect('jobs/{path?}', '/candidature-staff/{path?}', 308)
            ->where('path', '.*');

        Route::middleware('admin-access')
            ->prefix('admin/'.$this->plugin->id)
            ->name($this->plugin->id.'.admin.')
            ->group(plugin_path($this->plugin->id.'/routes/admin.php'));

        Route::middleware('admin-access')
            ->prefix('admin/staff-apply')
            ->group(plugin_path($this->plugin->id.'/routes/admin.php'));
    }
}
