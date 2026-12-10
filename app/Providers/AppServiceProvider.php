<?php

namespace App\Providers;

use App\Models\Articulo;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        // Paginación con estilos de Bootstrap 5
        Paginator::useBootstrapFive();

        // @soles($monto)  ->  S/ 1,250
        Blade::directive('soles', function ($expresion) {
            return "<?php echo e(config('facturacion.moneda')).' '.number_format((float) ($expresion), 0, '.', ','); ?>";
        });

        // Alertas de stock bajo para la campana de la barra superior
        View::composer('layouts.app', function ($view) {
            $minimo = config('facturacion.stock_minimo');
            $view->with('alertasStock', Articulo::where('stock', '<=', $minimo)->orderBy('stock')->limit(6)->get());
            $view->with('totalAlertasStock', Articulo::where('stock', '<=', $minimo)->count());
        });
    }
}
