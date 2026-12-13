<?php

namespace App\Http\Middleware;

use App\Services\AlertService;
use App\Services\DriverAlertService;
use Illuminate\Http\Request;
use Inertia\Middleware;

class HandleInertiaRequests extends Middleware
{
    /**
     * The root template that's loaded on the first page visit.
     *
     * @see https://inertiajs.com/server-side-setup#root-template
     *
     * @var string
     */
    protected $rootView = 'app';

    /**
     * Determines the current asset version.
     *
     * @see https://inertiajs.com/asset-versioning
     */
    public function version(Request $request): ?string
    {
        return parent::version($request);
    }

    /**
     * Define the props that are shared by default.
     *
     * @see https://inertiajs.com/shared-data
     *
     * @return array<string, mixed>
     */
    public function share(Request $request): array
    {
        $user = $request->user();
        if ($user && ! $user->relationLoaded('role')) {
            $user->load('role:id,name,slug,permissions');
        }

        return [
            ...parent::share($request),
            'auth' => [
                'user' => $user ? [
                    'id'          => $user->id,
                    'name'        => $user->name,
                    'email'       => $user->email,
                    'avatar_url'  => $user->avatar_url,
                    'role'        => $user->role ? [
                        'id'   => $user->role->id,
                        'name' => $user->role->name,
                        'slug' => $user->role->slug,
                    ] : null,
                    'permissions' => $user->permissionsList(),
                ] : null,
            ],
            'flash' => [
                'success' => $request->session()->get('success'),
                'error'   => $request->session()->get('error'),
            ],
            'alert_count' => fn () => $request->user() ? AlertService::count($request->user()) : 0,
            'driverAlerts' => function () use ($request) {
                $user = $request->user();
                if (! $user || $user->role?->slug !== 'driver' || ! $user->driver) {
                    return null;
                }
                return DriverAlertService::for($user->driver);
            },
        ];
    }
}
