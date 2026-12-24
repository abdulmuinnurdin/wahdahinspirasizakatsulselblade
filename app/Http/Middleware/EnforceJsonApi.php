<?php

namespace App\Http\Middleware;

use App\JsonApi\JsonApi;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Mewajibkan Content-Type JSON:API pada POST/PATCH yang punya body, dan memasangnya di setiap
 * response selain unduhan file.
 */
class EnforceJsonApi
{
    public function handle(Request $request, Closure $next): Response
    {
        if (in_array($request->method(), ['POST', 'PATCH'], true)
            && $request->getContent() !== ''
            && ! $this->hasAllowedContentType((string) $request->header('Content-Type'))) {
            return JsonApi::response(['errors' => [
                JsonApi::error(415, 'Unsupported Media Type', __('errors.json_api.unsupported_media_type')),
            ]], 415);
        }

        $response = $next($request);

        // Unduhan file (bukti transfer, KTP/KK, dokumen Amil, kwitansi PDF) membawa
        // Content-Disposition dan Content-Type aslinya; menimpanya dengan media type JSON:API
        // membuat client (browser, Android) salah membaca file.
        if (! $response->headers->has('Content-Disposition')) {
            $response->headers->set('Content-Type', JsonApi::MEDIA_TYPE);
        }

        return $response;
    }

    /** Hanya menerima media type JSON:API dengan parameter `ext`/`profile`, sesuai spesifikasi. */
    private function hasAllowedContentType(string $header): bool
    {
        $parts = array_map('trim', explode(';', $header));

        if (($parts[0] ?? '') !== JsonApi::MEDIA_TYPE) {
            return false;
        }

        foreach (array_slice($parts, 1) as $param) {
            $name = strtolower(trim(explode('=', $param, 2)[0]));
            if (! in_array($name, ['ext', 'profile'], true)) {
                return false;
            }
        }

        return true;
    }
}
