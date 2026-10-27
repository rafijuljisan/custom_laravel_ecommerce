<?php

namespace App\Http\Controllers;

use App\Services\VisitorTracker;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

class VisitorTrackController extends Controller
{
    public function pageView(Request $request, VisitorTracker $tracker): Response
    {
        return $this->respond($request, $tracker->trackPageView($request));
    }

    public function ping(Request $request, VisitorTracker $tracker): Response
    {
        return $this->respond($request, $tracker->ping($request));
    }

    /**
     * 204 = accepted (or deliberately ignored: bot / admin)
     * 410 = no live session for this browser; the script should send a page view.
     */
    private function respond(Request $request, array $result): Response
    {
        $response = response('', $result['status'] === 'missing' ? 410 : 204)
            ->header('Cache-Control', 'no-store');

        if ($result['status'] !== 'ok') {
            return $response;
        }

        $secure = $request->isSecure();

        return $response
            ->withCookie(cookie(
                VisitorTracker::VISITOR_COOKIE,
                $result['visitor'],
                VisitorTracker::VISITOR_MINUTES,
                '/',
                null,
                $secure,
                true,
                false,
                'lax'
            ))
            ->withCookie(cookie(
                VisitorTracker::SESSION_COOKIE,
                $result['session'],
                VisitorTracker::SESSION_MINUTES,
                '/',
                null,
                $secure,
                true,
                false,
                'lax'
            ));
    }
}
