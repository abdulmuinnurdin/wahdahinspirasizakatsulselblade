<?php

namespace App\JsonApi;

use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\App;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpFoundation\Response as SymfonyResponse;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Throwable;

/** Mengubah exception menjadi response error JSON:API. */
final class JsonApiErrors
{
    /**
     * Memetakan exception ke status dan pesan yang sesuai. Detail error 500 disembunyikan di
     * production.
     */
    public static function render(Throwable $e): JsonResponse
    {
        if ($e instanceof ValidationException) {
            $errors = [];
            foreach ($e->errors() as $field => $messages) {
                foreach ($messages as $message) {
                    $errors[] = JsonApi::error(422, 'Invalid Attribute', $message, '/'.str_replace('.', '/', $field), code: 'validation_failed');
                }
            }

            return JsonApi::response(['errors' => $errors], 422);
        }

        if ($e instanceof AuthenticationException) {
            return JsonApi::response(['errors' => [
                JsonApi::error(401, 'Unauthenticated', __('errors.json_api.unauthenticated')),
            ]], 401);
        }

        if ($e instanceof AuthorizationException) {
            return JsonApi::response(['errors' => [
                JsonApi::error(403, 'Forbidden', $e->getMessage() ?: __('errors.json_api.forbidden')),
            ]], 403);
        }

        if ($e instanceof ModelNotFoundException || $e instanceof NotFoundHttpException) {
            return JsonApi::response(['errors' => [JsonApi::error(404, 'Not Found')]], 404);
        }

        $status = $e instanceof HttpExceptionInterface ? $e->getStatusCode() : 500;

        $error = JsonApi::error(
            $status,
            SymfonyResponse::$statusTexts[$status] ?? 'Error',
            $status === 500 && App::isProduction() ? __('errors.json_api.server_error') : $e->getMessage(),
        );

        if (! App::isProduction()) {
            $error['meta'] = ['exception' => $e::class];
        }

        $response = JsonApi::response(['errors' => [$error]], $status);

        // Header bawaan exception (mis. Retry-After / X-RateLimit-* dari 429 throttle)
        // wajib ikut diteruskan, supaya client tahu kapan boleh mencoba lagi.
        if ($e instanceof HttpExceptionInterface) {
            $response->headers->add($e->getHeaders());
        }

        return $response;
    }
}
