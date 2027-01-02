<?php

namespace App\Http\Middleware;

use App\Models\FeedbackSource;
use App\Settings\GeneralSettings;
use App\Settings\WebsiteSettings;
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
            ],
            'flash' => [
                'success' => session('success'),
                'error' => session('error'),
            ],
            'website' => fn () => app(WebsiteSettings::class)->publicDetails(app()->getLocale()),
            'siteTimezone' => fn () => app(GeneralSettings::class)->timezone,
            'feedbackUrl' => fn () => FeedbackSource::formUrl($request),
            'feedbackReceived' => fn () => session('feedbackReceived', false),
            'feedbackSections' => fn () => app(GeneralSettings::class)->feedback_enabled_sections,
            'publicLocale' => fn () => app()->getLocale(),
            'localizedNavigation' => fn () => $request->route('locale') !== null,
            'showLoading' => (bool) session()->get('showLoading', false),
        ];
    }
}
