<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;

class MarkBrokenScreenshotsFromJson extends Command
{
    protected $signature = 'screenshots:mark-broken-from-json';
    protected $description = 'Mark entries as broken from a JSON file of IDs';


public function handle()
{
    $path = $this->ask('Enter the path to your JSON file (e.g. screenshot-review-issues.json)');
    if (!file_exists($path)) {
        $this->error("File not found: $path");
        return 1;
    }

    $json = json_decode(file_get_contents($path), true);
    if (!$json || !isset($json['broken_sites'])) {
        $this->error("Could not parse JSON or 'broken_sites' key missing.");
        return 1;
    }

    $count = 0;
    foreach ($json['broken_sites'] as $id) {
        $entry = \Statamic\Facades\Entry::find($id);
        if ($entry) {
            $entry->data(['screenshot_status' => 'broken']);
            $entry->save();
            $this->info("Marked as broken: {$entry->value('title')} ({$id})");
            $count++;
        } else {
            $this->warn("Entry not found: $id");
        }
    }

    $this->info("Done! $count entries marked as broken.");
    return 0;
}
}