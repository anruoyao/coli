<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    private bool $usesFullText = false;
    private bool $usesNgram = false;

    public function up(): void
    {
        $this->usesFullText = DB::connection()->getDriverName() === 'mysql';

        if ($this->usesFullText) {
            $this->usesNgram = $this->ngramParserIsAvailable();
            $this->addPostFullTextIndex();
            $this->addFullTextIndex('users', ['first_name', 'last_name', 'username', 'bio'], 'users_search_fulltext_idx');
            $this->addFullTextIndex('collections', ['title', 'description'], 'collections_search_fulltext_idx');
            $this->addFullTextIndex('tags', ['name', 'slug'], 'tags_search_fulltext_idx');
            $this->addFullTextIndex('tag_aliases', ['name', 'slug'], 'tag_aliases_search_fulltext_idx');

            return;
        }

        Schema::table('posts', function (Blueprint $table) {
            $table->index(['title', 'content'], 'posts_search_text_idx');
        });
        Schema::table('users', function (Blueprint $table) {
            $table->index(['first_name', 'last_name', 'username', 'bio'], 'users_search_text_idx');
        });
        Schema::table('collections', function (Blueprint $table) {
            $table->index(['title'], 'collections_search_text_idx');
        });
    }

    public function down(): void
    {
        if (DB::connection()->getDriverName() === 'mysql') {
            foreach ([
                ['posts', 'posts_search_fulltext_idx'],
                ['users', 'users_search_fulltext_idx'],
                ['collections', 'collections_search_fulltext_idx'],
                ['tags', 'tags_search_fulltext_idx'],
                ['tag_aliases', 'tag_aliases_search_fulltext_idx'],
            ] as [$tableName, $indexName]) {
                Schema::table($tableName, fn (Blueprint $table) => $table->dropFullText($indexName));
            }

            return;
        }

        Schema::table('posts', fn (Blueprint $table) => $table->dropIndex('posts_search_text_idx'));
        Schema::table('users', fn (Blueprint $table) => $table->dropIndex('users_search_text_idx'));
        Schema::table('collections', fn (Blueprint $table) => $table->dropIndex('collections_search_text_idx'));
    }

    private function addPostFullTextIndex(): void
    {
        if ($this->usesNgram) {
            try {
                DB::statement('ALTER TABLE posts ADD FULLTEXT INDEX posts_search_fulltext_idx (title, content) WITH PARSER ngram');

                return;
            } catch (Throwable) {
                // The parser can be registered but unavailable to the table engine.
            }
        }

        $this->addFullTextIndex('posts', ['title', 'content'], 'posts_search_fulltext_idx');
    }

    private function addFullTextIndex(string $tableName, array $columns, string $indexName): void
    {
        Schema::table($tableName, fn (Blueprint $table) => $table->fullText($columns, $indexName));
    }

    private function ngramParserIsAvailable(): bool
    {
        try {
            $plugins = DB::select("SHOW PLUGINS");

            foreach ($plugins as $plugin) {
                if (strtolower((string) ($plugin->Name ?? $plugin->name ?? '')) === 'ngram'
                    && strtoupper((string) ($plugin->Status ?? $plugin->status ?? '')) === 'ACTIVE') {
                    return true;
                }
            }
        } catch (Throwable) {
            return false;
        }

        return false;
    }
};
