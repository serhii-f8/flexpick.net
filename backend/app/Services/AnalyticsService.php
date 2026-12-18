<?php

namespace App\Services;

use Illuminate\Http\Request;

/**
 * The one place that decides whether a page may load the analytics tag.
 *
 * Shared by the Blade partial (Laravel pages) and AnalyticsScriptController
 * (the static Astro landing page, which loads /analytics.js), so both obey
 * the same admin setting and the same cookie-consent rule.
 */
class AnalyticsService
{
    public function googleTrackingId(): ?string
    {
        $id = trim((string) config('app.google_tracking_id'));

        return $id === '' ? null : $id;
    }

    /**
     * Tracking is allowed when the consent bar is disabled, or when the
     * visitor has accepted it. The consent cookie is written by JavaScript and
     * is excluded from cookie encryption, so the raw request value is the one
     * to read.
     */
    public function consentAllowsTracking(Request $request): bool
    {
        if (! config('cookie-consent.enabled')) {
            return true;
        }

        return $request->cookies->get(config('cookie-consent.cookie_name')) !== null;
    }
}
