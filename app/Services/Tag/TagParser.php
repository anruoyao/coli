<?php

namespace App\Services\Tag;

use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class TagParser
{
    public const MAX_TAGS_PER_POST = 10;
    public const MAX_NAME_LENGTH = 30;

    /** @return list<string> */
    public function extract(string $content, bool $enforceLimit = true): array
    {
        $content = $this->toHalfWidth($content);
        $pattern = '/(?<![\p{L}\p{N}\p{M}_])#([\p{L}\p{N}\p{M}_]{1,'.self::MAX_NAME_LENGTH.'})(?![\p{L}\p{N}\p{M}_])/u';
        preg_match_all($pattern, $content, $matches);

        $names = [];
        foreach ($matches[1] ?? [] as $match) {
            $name = $this->normalizeName($match);
            if ($name !== '') {
                $names['tag:'.$name] = $name;
            }
        }

        $names = array_values($names);
        if ($enforceLimit && count($names) > self::MAX_TAGS_PER_POST) {
            throw ValidationException::withMessages([
                'content' => [__('api/tag.limit')],
            ]);
        }

        return array_slice($names, 0, self::MAX_TAGS_PER_POST);
    }

    public function normalizeName(string $name): string
    {
        $name = $this->toHalfWidth($name);
        $name = mb_strtolower(trim($name), 'UTF-8');
        $name = preg_replace('/[^\p{L}\p{N}\p{M}_]/u', '', $name) ?? '';

        return mb_substr($name, 0, self::MAX_NAME_LENGTH, 'UTF-8');
    }

    public function slug(string $name): string
    {
        $name = $this->normalizeName($name);
        $slug = trim(Str::slug($name), '-');

        if ($slug === '') {
            $slug = 'tag-'.substr(hash('sha256', $name), 0, 16);
        }

        return Str::limit($slug, 60, '').'-'.substr(hash('sha256', $name), 0, 8);
    }

    private function toHalfWidth(string $value): string
    {
        return function_exists('mb_convert_kana')
            ? mb_convert_kana($value, 'asKV', 'UTF-8')
            : $value;
    }
}
