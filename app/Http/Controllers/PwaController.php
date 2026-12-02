<?php

namespace App\Http\Controllers;

use Illuminate\Http\Response;

/**
 * Installable app (PWA): manifest, service worker, offline page and icons.
 * Served through PHP because on cPanel the web root is the project root and
 * new files under public/ are not reachable there after a git pull.
 */
class PwaController extends Controller
{
    // Bump to make every phone drop its old cache of styles/scripts.
    const VERSION = 'oppah-v1';

    const ICONS = ['icon-192.png', 'icon-512.png', 'icon-maskable-512.png', 'apple-touch-icon.png'];

    public function manifest()
    {
        $icon = fn ($file, $size, $purpose = 'any') => ['src' => route('pwa-icon', $file, false), 'sizes' => $size, 'type' => 'image/png', 'purpose' => $purpose];

        return response()->json([
            'id' => '/',
            'name' => 'Oppah Sales Manager',
            'short_name' => 'Oppah',
            'description' => 'Oppah Logistics & Timber Supply: sales, stock, expenses and reports.',
            'start_url' => '/v1/dashboard?source=pwa',
            'scope' => '/',
            'display' => 'standalone',
            'orientation' => 'any',
            'background_color' => '#ffffff',
            'theme_color' => '#1e7a4c',
            'icons' => [
                $icon('icon-192.png', '192x192'),
                $icon('icon-512.png', '512x512'),
                $icon('icon-maskable-512.png', '512x512', 'maskable'),
            ],
        ], 200, ['Content-Type' => 'application/manifest+json', 'Cache-Control' => 'public, max-age=86400'], JSON_UNESCAPED_SLASHES);
    }

    public function serviceWorker()
    {
        $js = view('pwa.sw', ['version' => self::VERSION, 'offline' => route('pwa-offline', [], false)])->render();

        return new Response($js, 200, [
            'Content-Type' => 'application/javascript; charset=utf-8',
            'Cache-Control' => 'no-cache',
            'Service-Worker-Allowed' => '/',
        ]);
    }

    public function offline()
    {
        return view('pwa.offline');
    }

    public function icon($file)
    {
        abort_unless(in_array($file, self::ICONS, true), 404);

        return response()->file(public_path('pwa/'.$file), ['Cache-Control' => 'public, max-age=604800']);
    }
}
