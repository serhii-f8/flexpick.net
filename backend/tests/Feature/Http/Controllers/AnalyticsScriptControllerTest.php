<?php

namespace Tests\Feature\Http\Controllers;

use Tests\TestCase;

class AnalyticsScriptControllerTest extends TestCase
{
    private const string TRACKING_ID = 'G-51MZF4S9D9';

    public function test_it_serves_the_gtag_loader_for_the_admin_tracking_id(): void
    {
        config(['app.google_tracking_id' => self::TRACKING_ID, 'cookie-consent.enabled' => false]);

        $response = $this->get('/analytics.js');

        $response->assertOk();
        $this->assertStringStartsWith('application/javascript', $response->headers->get('Content-Type'));
        $this->assertStringContainsString('no-store', $response->headers->get('Cache-Control'));
        $this->assertStringContainsString('"'.self::TRACKING_ID.'"', $response->getContent());
        $this->assertStringContainsString('googletagmanager.com/gtag/js?id=', $response->getContent());
    }

    public function test_it_serves_nothing_when_no_tracking_id_is_configured(): void
    {
        config(['app.google_tracking_id' => '', 'cookie-consent.enabled' => false]);

        $response = $this->get('/analytics.js');

        $response->assertOk();
        $this->assertStringNotContainsString('googletagmanager', $response->getContent());
    }

    public function test_it_waits_for_consent_when_the_consent_bar_is_enabled(): void
    {
        config(['app.google_tracking_id' => self::TRACKING_ID, 'cookie-consent.enabled' => true]);

        $response = $this->get('/analytics.js');

        $response->assertOk();
        $this->assertStringNotContainsString(self::TRACKING_ID, $response->getContent());
    }

    public function test_it_loads_the_tag_once_the_visitor_has_consented(): void
    {
        config(['app.google_tracking_id' => self::TRACKING_ID, 'cookie-consent.enabled' => true]);

        $response = $this->withUnencryptedCookie(config('cookie-consent.cookie_name'), '1')->get('/analytics.js');

        $response->assertOk();
        $this->assertStringContainsString(self::TRACKING_ID, $response->getContent());
    }

    public function test_it_does_not_start_a_session_or_set_cookies(): void
    {
        config(['app.google_tracking_id' => self::TRACKING_ID, 'cookie-consent.enabled' => false]);

        $response = $this->get('/analytics.js');

        $this->assertSame([], $response->headers->getCookies());
    }

    public function test_the_tracking_id_is_escaped_for_javascript(): void
    {
        config(['app.google_tracking_id' => "G-X'</script><script>alert(1)//", 'cookie-consent.enabled' => false]);

        $content = $this->get('/analytics.js')->getContent();

        $this->assertStringNotContainsString('</script>', $content);
        $this->assertStringNotContainsString("G-X'", $content);
    }
}
