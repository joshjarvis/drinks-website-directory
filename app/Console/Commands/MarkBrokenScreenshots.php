<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Statamic\Facades\Entry;

class MarkBrokenScreenshots extends Command
{
    protected $signature = 'screenshots:mark-broken';
    protected $description = 'Mark entries as having broken screenshots by setting screenshot_status: broken';


public function handle()
{
    $websites = \Statamic\Facades\Entry::whereCollection('websites')->all();
    $brokenCount = 0;

    foreach ($websites as $website) {
    $url = $website->get('website_url');
    if (!$url) {
        $this->warn("No URL for: {$website->get('title')} ({$website->id()})");
        continue;
    }

    // Check HTTP status code
    $headers = @get_headers($url);
    $status = $headers ? (int) filter_var($headers[0], FILTER_SANITIZE_NUMBER_INT) : 0;

    if (!$headers || $status >= 400) {
        $website->set('screenshot_status', 'broken')->save();
        $this->info("Marked as broken: {$website->get('title')} ({$website->id()}) - Status: $status");
        $brokenCount++;
    }
}

    $this->info("Done! $brokenCount websites marked as broken.");
    return 0;
}
}