<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\File;
use Symfony\Component\Yaml\Yaml;

class FixScreenshotAssetReferences extends Command
{
    protected $signature = 'website:fix-screenshot-assets';
    protected $description = "Remove 'assets::' from all screenshot fields in website entries";

    public function handle()
    {
        $this->info("Fixing screenshot asset references...");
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

            if (isset($yaml['screenshot'])) {
                // If screenshot is an array
                if (is_array($yaml['screenshot'])) {
                    $yaml['screenshot'] = array_map(function ($item) {
                        return is_string($item) ? str_replace('assets::', '', $item) : $item;
                    }, $yaml['screenshot']);
                    $changed = true;
                }
                // If screenshot is a string
                elseif (is_string($yaml['screenshot'])) {
                    $yaml['screenshot'] = str_replace('assets::', '', $yaml['screenshot']);
                    $changed = true;
                }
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