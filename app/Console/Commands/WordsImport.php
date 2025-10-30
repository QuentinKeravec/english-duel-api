<?php

namespace App\Console\Commands;

use App\Models\Word;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;

class WordsImport extends Command
{
    protected $signature = 'words:import {source : Path or URL to CSV}
                            {--truncate : Truncate words table before import}';

    public function handle(): int
    {
        $source = $this->argument('source');

        // Récup brute
        if (filter_var($source, FILTER_VALIDATE_URL)) {
            $resp = \Illuminate\Support\Facades\Http::timeout(20)->get($source);
            if (!$resp->ok()) { $this->error('Fetch failed: '.$resp->status()); return self::FAILURE; }
            $raw = $resp->body();
        } else {
            if (!file_exists($source)) { $this->error('File not found: '.$source); return self::FAILURE; }
            $raw = file_get_contents($source);
        }

        if ($this->option('truncate')) {
            \App\Models\Word::query()->truncate();
            $this->info('words table truncated');
        }

        $lines = preg_split('/\r\n|\r|\n/', $raw);
        if (!$lines || count($lines) < 2) { $this->error('CSV empty'); return self::FAILURE; }

        $header = str_getcsv(array_shift($lines));
        $map = array_map(fn($h)=>\Illuminate\Support\Str::of($h)->trim()->lower(), $header);
        $idx = [
            'expression' => array_search('expression', $map),
            'meaning'    => array_search('meaning', $map),
            'tags'       => array_search('tags', $map),
        ];
        if ($idx['expression']===false || $idx['meaning']===false || $idx['tags']===false) {
            $this->error('CSV must include expression, meaning, tags'); return self::FAILURE;
        }

        $created=0; $updated=0; $skipped=0; $rows=0;

        foreach ($lines as $line) {
            if (trim($line)==='') continue;
            $cols = str_getcsv($line);

            $rows++;
            $jp      = isset($cols[$idx['expression']]) ? trim($cols[$idx['expression']]) : '';
            $meaningRaw = isset($cols[$idx['meaning']]) ? trim($cols[$idx['meaning']]) : '';
            $tags    = isset($cols[$idx['tags']]) ? trim($cols[$idx['tags']]) : '';

            if ($jp==='' || $meaningRaw==='' || $tags==='') { $skipped++; continue; }

            $jlpt = null;
            if (preg_match('/JLPT[_-]?([1-5])\b/i', $tags, $m)) {
                $jlpt = 'N'.$m[1];
            }
            if (!$jlpt) { $skipped++; continue; }

            $parts = preg_split('/\s*[,;|]\s*/', $meaningRaw);
            $meanings = array_values(array_filter(array_map('trim', $parts), fn($v)=>$v!==''));
            if (empty($meanings)) { $skipped++; continue; }

            $difficulty = in_array($jlpt, ['N1','N2'], true) ? 'hard' : 'easy';

            $model = \App\Models\Word::updateOrCreate(
                ['jp' => $jp],
                [
                    'meanings_en' => $meanings,
                    'jlpt_level'  => $jlpt,
                    'difficulty'  => $difficulty,
                ]
            );
            $model->wasRecentlyCreated ? $created++ : $updated++;
        }

        $this->info("Rows: $rows | created: $created | updated: $updated | skipped: $skipped");
        return self::SUCCESS;
    }
}
