<?php

namespace App\Http\Middleware;

use Illuminate\Http\Request;
use Inertia\Middleware;

class HandleInertiaRequests extends Middleware
{
    /**
     * The root template that is loaded on the first page visit.
     *
     * @var string
     */
    protected $rootView = 'app';

    /**
     * Determine the current asset version.
     */
    public function version(Request $request): ?string
    {
        return parent::version($request);
    }

    /**
     * Define the props that are shared by default.
     *
     * @return array<string, mixed>
     */
    public function share(Request $request): array
    {
        return [
            ...parent::share($request),
            'auth' => [
                'user' => $request->user(),
                'canApprove' => (bool) $request->user()?->canApproveBills(),
                'canViewClientCredentials' => (bool) $request->user()?->canViewClientCredentials(),
            ],
            'currency' => [
                'symbol' => config('app.currency.symbol'),
                'code' => config('app.currency.code'),
                'decimals' => config('app.currency.decimals'),
                'decimal_separator' => config('app.currency.decimal_separator'),
                'thousands_separator' => config('app.currency.thousands_separator'),
            ],
        ];
    }
}
