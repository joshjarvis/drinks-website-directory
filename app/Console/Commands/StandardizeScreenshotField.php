<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\File;
use Symfony\Component\Yaml\Yaml;

class StandardizeScreenshotField extends Command
{
    protected $signature = 'website:standardize-screenshot';
    protected $description = 'Convert screenshot_url fields to screenshot asset fields and remove screenshot_url';

    public function handle()
    {
        $this->info('Standardizing screenshot fields...');
        $websitesPath = base_path('content/collections/websites');
        $files = File::files($websitesPath);
        $changedCount = 0;

        foreach ($files as $file) {
            $filename = $file->getFilename();
            $content = File::get($file->getPathname());

            if (!preg_match('/^---(.*?)---/s', $content, $matches)) {
                continue;
            }
            $yaml = Yaml::parse(trim($matches[1]));
            $originalYaml = $yaml;
            $changed = false;

            if (isset($yaml['screenshot_url'])) {
                $url = $yaml['screenshot_url'];
                $assetPath = ltrim($url, '/');
                // Convert to Statamic asset reference if not already
                if (!isset($yaml['screenshot']) || empty($yaml['screenshot'])) {
                    $yaml['screenshot'] = 'assets::' . $assetPath;
                }
                unset($yaml['screenshot_url']);
                $changed = true;
            }

            if ($changed && $yaml !== $originalYaml) {
                $newYaml = "---\n" . Yaml::dump($yaml, 10, 2) . "---";
                File::put($file->getPathname(), $newYaml);
                $this->line("Updated: {$filename}");
                $changedCount++;
            }
        }

        $this->info("Done. Updated {$changedCount} entries.");
        $this->info('Run: php please stache:clear to refresh the cache');
        return Command::SUCCESS;
    }
}