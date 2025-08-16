<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;

class CleanTaxonomyHandles extends Command
{
    protected $signature = 'taxonomy:clean-handles';
    protected $description = 'Remove taxonomy handles from taxonomy values in website entries';

    public function handle()
    {
        $dir = base_path('content/collections/websites');
        $files = glob($dir . '/*.md');

        foreach ($files as $file) {
            $content = file_get_contents($file);
            // Replace 'taxonomy_handle::term' with just 'term' (inside single quotes)
           $newContent = preg_replace("/'[^']+::([^']+)'/", "'$1'", $content);

            if ($content !== $newContent) {
                file_put_contents($file, $newContent);
                $this->info("Updated: " . basename($file));
            }
        }

        $this->info('All taxonomy handles cleaned!');
        return 0;
    }
}