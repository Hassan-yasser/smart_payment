<?php

namespace App\Helpers;

use Illuminate\Http\JsonResponse;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\App;

class ApiResponse
{
    
    public static function setLocaleFromRequest(): void
    {
        $locale = request()->header('X-Locale', request()->get('lang', config('app.locale')));
        App::setLocale(in_array($locale, ['ar', 'en', 'fr'], true) ? $locale : config('app.fallback_locale'));
    }

    
    public static function success(string $messageKey, mixed $data = null, int $status = 200, array $extra = []): JsonResponse
    {
        self::setLocaleFromRequest();

        return response()->json(array_merge([
            'success' => true,
            'message' => __($messageKey),
            'data' => $data,
        ], $extra), $status);
    }

    
    public static function error(string $messageKey, mixed $errors = null, int $status = 422): JsonResponse
    {
        self::setLocaleFromRequest();

        return response()->json([
            'success' => false,
            'message' => __($messageKey),
            'errors' => $errors,
        ], $status);
    }

    
    public static function paginated(string $messageKey, LengthAwarePaginator $paginator, mixed $items): JsonResponse
    {
        self::setLocaleFromRequest();

        return response()->json([
            'success' => true,
            'message' => __($messageKey),
            'data' => $items,
            'meta' => [
                'current_page' => $paginator->currentPage(),
                'last_page' => $paginator->lastPage(),
                'per_page' => $paginator->perPage(),
                'total' => $paginator->total(),
            ],
        ]);
    }
}
