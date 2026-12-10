<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\StreamedResponse;

class NotificationStreamController extends Controller
{
    public function markAsRead(Request $request, string $notification): RedirectResponse
    {
        $request->user()?->notifications()->whereKey($notification)->update(['read_at' => now()]);

        return back();
    }

    /**
     * Server-Sent Events (SSE) stream pushing unread in-app notifications in real time.
     */
    public function stream(Request $request): StreamedResponse
    {
        $user = $request->user();
        abort_unless($user !== null, 401);

        // Libérer immédiatement le verrou de session pour ne jamais bloquer les clics parallèles
        if ($request->hasSession() && $request->session()->isStarted()) {
            $request->session()->save();
        }

        // Par défaut, un événement immédiat + directive SSE retry=15s afin de libérer le worker PHP en <10 ms
        // (particulièrement critique sous php artisan serve). Utiliser ?keepalive=1 derrière Nginx/Octane.
        $keepAlive = $request->boolean('keepalive', false) && ! app()->runningUnitTests();

        return response()->stream(
            function () use ($user, $keepAlive): void {
                $iterations = $keepAlive ? 4 : 1;

                for ($i = 0; $i < $iterations; $i++) {
                    if (connection_aborted()) {
                        break;
                    }

                    $unreadCount = $user->unreadNotifications()->count();
                    $unread = $unreadCount > 0
                        ? $user->unreadNotifications()
                            ->latest()
                            ->limit(8)
                            ->get(['id', 'type', 'data', 'created_at'])
                            ->map(fn ($n): array => [
                                'id' => $n->id,
                                'message' => $n->data['message'] ?? 'Nouvelle notification',
                                'url' => $n->data['url'] ?? null,
                                'created_at' => $n->created_at?->toIso8601String(),
                            ])
                            ->values()
                            ->all()
                        : [];

                    $payload = json_encode([
                        'unread_count' => $unreadCount,
                        'notifications' => $unread,
                    ], JSON_UNESCAPED_UNICODE);

                    echo "retry: 15000\n";
                    echo "event: notifications\n";
                    echo "data: {$payload}\n\n";

                    if (ob_get_level() > 0) {
                        @ob_flush();
                    }
                    flush();

                    if ($i < $iterations - 1) {
                        sleep(3);
                    }
                }
            },
            200,
            [
                'Content-Type' => 'text/event-stream',
                'Cache-Control' => 'no-cache, no-store, must-revalidate',
                'X-Accel-Buffering' => 'no',
            ]
        );
    }
}
