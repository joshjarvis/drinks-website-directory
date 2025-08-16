<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Statamic\Facades\Entry;
use Statamic\Facades\Asset;
use Illuminate\Support\Facades\Log;

class FilterController extends Controller
{
    public function filter(Request $request)
    {
        try {
            Log::info('=== FILTER REQUEST START ===');
            Log::info('Request params:', $request->all());

            $query = Entry::query()->where('collection', 'websites')
                ->orderBy('title', 'asc');

            // Debug: Check first entry structure
            $firstEntry = Entry::query()->where('collection', 'websites')->first();
            if ($firstEntry) {
                Log::info('First entry debug:', [
                    'slug' => $firstEntry->slug(),
                    'title' => $firstEntry->get('title'),
                    'cms_platform_raw' => $firstEntry->get('cms_platform'),
                    'ecommerce_platform_raw' => $firstEntry->get('ecommerce_platform'),
                    'cms_platform_type' => gettype($firstEntry->get('cms_platform')),
                    'ecommerce_platform_type' => gettype($firstEntry->get('ecommerce_platform')),
                ]);
            }

            // Count total before filtering
            $totalBefore = $query->count();
            Log::info('Total entries before filtering:', ['count' => $totalBefore]);

            // FIX: Apply filters with simpler logic (no OR conditions)
            if ($request->has('cms') && $request->cms) {
                Log::info('Applying CMS filter:', ['value' => $request->cms]);

                // Try exact match first
                $query->where('cms_platform', $request->cms);

                $countAfterCms = $query->count();
                Log::info('Count after CMS filter:', ['count' => $countAfterCms]);
            }

            if ($request->has('ecommerce') && $request->ecommerce) {
                Log::info('Applying Ecommerce filter:', ['value' => $request->ecommerce]);

                // Try exact match first
                $query->where('ecommerce_platform', $request->ecommerce);

                $countAfterEcommerce = $query->count();
                Log::info('Count after Ecommerce filter:', ['count' => $countAfterEcommerce]);
            }

            if ($request->has('search') && $request->search) {
                Log::info('Applying search filter:', ['value' => $request->search]);
                $query->where('title', 'like', '%' . $request->search . '%');

                $countAfterSearch = $query->count();
                Log::info('Count after search filter:', ['count' => $countAfterSearch]);
            }

            // Get paginated results
            $websites = $query->paginate($request->get('per_page', 12));
            Log::info('Final pagination results:', [
                'total' => $websites->total(),
                'current_page' => $websites->currentPage(),
                'per_page' => $websites->perPage()
            ]);

            $websiteData = [];
foreach ($websites->items() as $entry) {
    $screenshot = null;
    
    try {
        // Get the screenshot field value
        $screenshotField = $entry->get('screenshot');
        
        if ($screenshotField) {
            // Method 1: Use Statamic's augmented value (best approach)
            $augmentedScreenshot = $entry->augmentedValue('screenshot');
            
            if ($augmentedScreenshot) {
                if (method_exists($augmentedScreenshot, 'url')) {
                    $screenshot = $augmentedScreenshot->url();
                } elseif (is_array($augmentedScreenshot)) {
                    $firstAsset = $augmentedScreenshot[0] ?? null;
                    if ($firstAsset && method_exists($firstAsset, 'url')) {
                        $screenshot = $firstAsset->url();
                    }
                }
            }
            
            // Method 2: Fallback - try to find asset manually
            if (!$screenshot && is_string($screenshotField)) {
                // Try different asset finding methods
                $asset = Asset::find($screenshotField);
                
                if (!$asset) {
                    // Try with different containers
                    $containers = ['assets', 'main', 'uploads'];
                    foreach ($containers as $container) {
                        $asset = Asset::findByPath($container . '::' . $screenshotField);
                        if ($asset) break;
                        
                        $asset = Asset::find($container . '::' . $screenshotField);
                        if ($asset) break;
                    }
                }
                
                if ($asset) {
                    $screenshot = $asset->url();
                }
            }
            
            // Method 3: Last resort - construct URL manually
            if (!$screenshot && is_string($screenshotField)) {
                // Check if it's already a URL
                if (str_starts_with($screenshotField, 'http') || str_starts_with($screenshotField, '/')) {
                    $screenshot = $screenshotField;
                } else {
                    // Try common asset paths
                    $possiblePaths = [
                        '/assets/' . $screenshotField,
                        '/storage/assets/' . $screenshotField,
                        '/public/assets/' . $screenshotField
                    ];
                    
                    foreach ($possiblePaths as $path) {
                        if (file_exists(public_path($path))) {
                            $screenshot = $path;
                            break;
                        }
                    }
                }
            }
        }
        
    } catch (\Exception $e) {
        Log::error('Screenshot processing failed for ' . $entry->slug(), [
            'error' => $e->getMessage(),
            'screenshot_field' => $screenshotField ?? 'null'
        ]);
        $screenshot = null;
    }

    $websiteData[] = [
        'slug' => $entry->slug(),
        'title' => $entry->get('title'),
        'website_url' => $entry->get('website_url'),
        'screenshot' => $screenshot,
        'cms_platform' => $entry->get('cms_platform'),
        'ecommerce_platform' => $entry->get('ecommerce_platform'),
    ];
}

            Log::info('=== FILTER REQUEST END ===');

            return response()->json([
                'websites' => $websiteData,
                'pagination' => [
                    'current_page' => $websites->currentPage(),
                    'total_pages' => $websites->lastPage(),
                    'total_items' => $websites->total(),
                    'per_page' => $websites->perPage(),
                ],
                'debug' => [
                    'request_params' => $request->all(),
                    'total_before_filter' => $totalBefore,
                    'total_after_filter' => $websites->total(),
                ]
            ]);
        } catch (\Exception $e) {
            Log::error('Filter error:', [
                'message' => $e->getMessage(),
                'line' => $e->getLine(),
                'file' => $e->getFile()
            ]);

            return response()->json([
                'error' => 'Failed to filter websites',
                'message' => $e->getMessage(),
                'line' => $e->getLine()
            ], 500);
        }
    }
}
