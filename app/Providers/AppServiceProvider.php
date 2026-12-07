<?php

namespace App\Providers;

use App\Models\EventSetting;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Str;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        Paginator::useBootstrapFive();

        View::composer(
            ['layouts.participant', 'layouts.admin', 'layouts.admin-auth', 'participant.*', 'admin.*', 'qr.*'],
            fn ($view) => $view->with('event', EventSetting::current())
        );

        // Batas per IP dibuat longgar karena banyak peserta dapat berbagi
        // satu IP publik (Wi-Fi acara / NAT).
        RateLimiter::for(
            'participant-page',
            fn (Request $request) => Limit::perMinute(1200)->by('ip:'.$request->ip())
        );

        RateLimiter::for('participant-submit', function (Request $request) {
            $personalNumber = Str::upper(trim((string) $request->input('personal_number')));

            return [
                Limit::perMinute(300)->by('ip:'.$request->ip()),
                Limit::perMinute(15)->by('pn:'.$personalNumber.'|ip:'.$request->ip()),
            ];
        });

        RateLimiter::for('attendance-confirm', function (Request $request) {
            $participantId = (string) $request->session()->get('attendance_participant_id');

            return [
                // Longgar per IP karena peserta acara dapat berbagi satu Wi-Fi/NAT.
                Limit::perMinute(600)->by('ip:'.$request->ip()),
                Limit::perMinute(10)->by('attendance:'.$participantId.'|ip:'.$request->ip()),
            ];
        });

        RateLimiter::for('participant-consent', function (Request $request) {
            $participantId = (string) $request->session()->get('participant_id');

            return [
                Limit::perMinute(300)->by('ip:'.$request->ip()),
                Limit::perMinute(5)->by('participant:'.$participantId.'|ip:'.$request->ip()),
            ];
        });

        RateLimiter::for('admin-login', function (Request $request) {
            $email = Str::lower(trim((string) $request->input('email')));

            return [
                Limit::perMinute(20)->by('admin-ip:'.$request->ip()),
                Limit::perMinute(5)->by('admin-login:'.$email.'|ip:'.$request->ip()),
            ];
        });
    }
}
