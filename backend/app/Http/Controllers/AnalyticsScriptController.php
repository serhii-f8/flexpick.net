<?php

namespace App\Http\Controllers;

use App\Services\AnalyticsService;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

/**
 * Serves the Google tag loader for the static Astro landing page.
 *
 * The landing page is a static build that nginx serves before Laravel, so it
 * cannot include the Blade analytics partial. It loads this script instead,
 * which reads the same admin setting and applies the same consent rule. The
 * response depends on the visitor's consent cookie, so it is never cached.
 */
class AnalyticsScriptController extends Controller
{
    public function __invoke(Request $request, AnalyticsService $analytics): Response
    {
        $id = $analytics->googleTrackingId();

        $script = match (true) {
            $id === null => '/* analytics: no tracking id configured */',
            ! $analytics->consentAllowsTracking($request) => '/* analytics: waiting for cookie consent */',
            default => $this->gtagLoader($id),
        };

        return response($script)
            ->header('Content-Type', 'application/javascript; charset=utf-8')
            ->header('Cache-Control', 'no-store, private')
            ->header('Vary', 'Cookie')
            ->header('X-Robots-Tag', 'noindex');
    }

    private function gtagLoader(string $id): string
    {
        $jsId = json_encode($id, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_THROW_ON_ERROR);

        return <<<JS
            (function () {
                var id = {$jsId};
                window.dataLayer = window.dataLayer || [];
                window.gtag = window.gtag || function () { window.dataLayer.push(arguments); };
                window.gtag('js', new Date());
                window.gtag('config', id);
                var s = document.createElement('script');
                s.async = true;
                s.src = 'https://www.googletagmanager.com/gtag/js?id=' + encodeURIComponent(id);
                document.head.appendChild(s);
            })();
            JS;
    }
}
