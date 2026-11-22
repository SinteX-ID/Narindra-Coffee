<?php

namespace App\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class ManifestController extends Controller
{
    public function __invoke(Request $request): JsonResponse|Response
    {
        $storeName = trim((string) setting('store_name', config('app.name')));
        $shortName = mb_substr($storeName, 0, 12) ?: 'POS';
        $etag = '"'.sha1($storeName.'|'.(string) setting('logo_path')).'"';

        if ($request->header('If-None-Match') === $etag) {
            return response('', Response::HTTP_NOT_MODIFIED)
                ->header('ETag', $etag)
                ->header('Cache-Control', 'public, max-age=3600')
                ->header('Content-Type', 'application/manifest+json');
        }

        return response()->json([
            'name' => $storeName,
            'short_name' => $shortName,
            'description' => 'Aplikasi kasir untuk '.$storeName.'.',
            'start_url' => route('home'),
            'scope' => url('/'),
            'display' => 'standalone',
            'orientation' => 'any',
            'background_color' => '#fafafa',
            'theme_color' => '#111111',
            'icons' => [
                [
                    'src' => asset('icons/icon-192.png'),
                    'sizes' => '192x192',
                    'type' => 'image/png',
                    'purpose' => 'any maskable',
                ],
                [
                    'src' => asset('icons/icon-512.png'),
                    'sizes' => '512x512',
                    'type' => 'image/png',
                    'purpose' => 'any maskable',
                ],
            ],
        ])
            ->header('ETag', $etag)
            ->header('Cache-Control', 'public, max-age=3600')
            ->header('Content-Type', 'application/manifest+json');
    }
}
