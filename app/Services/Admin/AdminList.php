<?php

namespace App\Services\Admin;

use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\StreamedResponse;

class AdminList
{
    public static function filters(Request $request, string $list, array $rules, array $attributes = []): array
    {
        $filters = array_filter($request->validate($rules, [], $attributes), fn ($value) => $value !== null && $value !== '');
        $key = 'admin.filters.'.$list;
        if ($request->query('filters') === 'reset') {
            $request->session()->forget($key);

            return [];
        }
        if ($request->query('filters') === 'save') {
            $request->session()->put($key, $filters);
        }

        return $request->hasAny(array_keys($rules)) || $request->query('filters') === 'apply'
            ? $filters : $request->session()->get($key, []);
    }

    public static function csv(string $filename, array $headings, iterable $rows): StreamedResponse
    {
        return response()->streamDownload(function () use ($headings, $rows) {
            $output = fopen('php://output', 'wb');
            try {
                fputcsv($output, $headings, escape: '');
                foreach ($rows as $row) {
                    fputcsv($output, array_map(static function ($value) {
                        return is_string($value) && preg_match('/^(?:\s*[=+@-]|[\t\r\n])/u', $value)
                            ? "'".$value : $value;
                    }, $row), escape: '');
                }
            } finally {
                fclose($output);
            }
        }, $filename, ['Content-Type' => 'text/csv; charset=UTF-8', 'Cache-Control' => 'private, no-store']);
    }
}
