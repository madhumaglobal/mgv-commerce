<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    private const string PREVIOUS = 'Madhuma Global Ventures builds dependable commerce experiences for growing brands.';

    private const string CURRENT = 'Tell customers about your store, what you offer and why they can trust you.';

    public function up(): void
    {
        $this->replace(self::PREVIOUS, self::CURRENT);
    }

    public function down(): void
    {
        $this->replace(self::CURRENT, self::PREVIOUS);
    }

    private function replace(string $from, string $to): void
    {
        DB::table('content_pages')
            ->where('slug', 'about')
            ->where('body', '<p>'.$from.'</p>')
            ->update(['body' => '<p>'.$to.'</p>']);

        DB::table('content_pages')
            ->where('slug', 'about')
            ->where('seo_description', $from)
            ->update(['seo_description' => $to]);
    }
};
