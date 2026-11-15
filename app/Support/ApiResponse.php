<?php

namespace App\Support;

use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Pembungkus respons API agar bentuknya seragam.
 */
class ApiResponse
{
    /**
     * Respons sukses.
     *
     * @param  array<string, mixed>  $meta
     */
    public static function sukses(
        mixed $data = null,
        string $message = 'Permintaan berhasil diproses.',
        int $status = 200,
        array $meta = []
    ): JsonResponse {
        $payload = [
            'success' => true,
            'message' => $message,
            'data' => $data,
        ];

        if ($meta !== []) {
            $payload['meta'] = $meta;
        }

        return response()->json($payload, $status);
    }

    /**
     * Respons gagal beserta detail validasi bila ada.
     *
     * @param  array<string, mixed>  $errors
     * @param  array<string, mixed>  $data
     */
    public static function gagal(
        string $message,
        array $errors = [],
        int $status = 400,
        array $data = []
    ): JsonResponse {
        $payload = [
            'success' => false,
            'message' => $message,
        ];

        if ($errors !== []) {
            $payload['errors'] = $errors;
        }

        if ($data !== []) {
            $payload['data'] = $data;
        }

        return response()->json($payload, $status);
    }

    /**
     * Respons sukses untuk data berpaginasi.
     *
     * @param  class-string<JsonResource>  $resource
     */
    public static function paginasi(
        LengthAwarePaginator $paginator,
        string $resource,
        string $message = 'Daftar data berhasil diambil.'
    ): JsonResponse {
        return response()->json([
            'success' => true,
            'message' => $message,
            'data' => $resource::collection(collect($paginator->items()))->resolve(),
            'meta' => [
                'current_page' => $paginator->currentPage(),
                'per_page' => $paginator->perPage(),
                'last_page' => $paginator->lastPage(),
                'total' => $paginator->total(),
                'from' => $paginator->firstItem(),
                'to' => $paginator->lastItem(),
            ],
        ]);
    }
}
