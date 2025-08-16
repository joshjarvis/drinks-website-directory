<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Statamic\Facades\Entry;
use Statamic\Facades\Asset;

class ScreenshotController extends Controller
{
    public function captureScreenshot(Request $request)
    {
        try {
            Log::info('Screenshot request received', $request->all());

            $request->validate([
                'entry_id' => 'required|string',
                'website_url' => 'required|url'
            ]);

            // Get the entry
            $entry = Entry::find($request->entry_id);
            if (!$entry) {
                return response()->json([
                    'success' => false,
                    'message' => 'Entry not found'
                ], 404);
            }

            Log::info('Entry found', ['entry' => $entry->id(), 'title' => $entry->title]);

            // Clean the URL
            $websiteUrl = $request->website_url;
            if (!str_starts_with($websiteUrl, 'http')) {
                $websiteUrl = 'https://' . $websiteUrl;
            }

            // Generate filename
            $slug = $entry->slug() ?: Str::slug($entry->get('title') ?: 'screenshot');
            $timestamp = now()->format('Y-m-d_H-i-s');
            $filename = "{$slug}_{$timestamp}.png";
            
            // Ensure assets/screenshots directory exists
            $assetsPath = public_path('assets/screenshots');
            if (!file_exists($assetsPath)) {
                mkdir($assetsPath, 0755, true);
            }

            $filepath = $assetsPath . '/' . $filename;

            Log::info('Attempting to capture screenshot via ScreenshotOne', [
                'url' => $websiteUrl,
                'filename' => $filename
            ]);

            // Capture screenshot using ScreenshotOne
            $success = $this->captureWithScreenshotOne($websiteUrl, $filepath);

            if ($success && file_exists($filepath)) {
                // Create Statamic asset
                $asset = Asset::make()
                    ->container('assets')
                    ->path("screenshots/{$filename}")
                    ->save();

                // Update the entry with the new asset
                $entry->set('screenshot', $asset->id());
                // Keep the old URL field for backwards compatibility
                $entry->set('screenshot_url', $asset->url());
                $entry->save();

                Log::info('Screenshot captured and asset created successfully', [
                    'filename' => $filename,
                    'asset_id' => $asset->id(),
                    'url' => $asset->url()
                ]);

                return response()->json([
                    'success' => true,
                    'message' => 'Screenshot captured successfully',
                    'screenshot_url' => $asset->url(),
                    'asset_id' => $asset->id(),
                    'filename' => $filename
                ]);
            } else {
                Log::error('Screenshot capture failed - file not created');
                return response()->json([
                    'success' => false,
                    'message' => 'Failed to capture screenshot'
                ], 500);
            }

        } catch (\Exception $e) {
            Log::error('Screenshot capture error: ' . $e->getMessage(), [
                'trace' => $e->getTraceAsString(),
                'file' => $e->getFile(),
                'line' => $e->getLine()
            ]);
            
            return response()->json([
                'success' => false,
                'message' => 'Error: ' . $e->getMessage()
            ], 500);
        }
    }

    private function captureWithScreenshotOne($url, $filepath)
    {
        try {
            $accessKey = env('SCREENSHOTONE_ACCESS_KEY');
            $secretKey = env('SCREENSHOTONE_SECRET_KEY');

            if (!$accessKey) {
                Log::error('ScreenshotOne access key not configured');
                return false;
            }

            // ScreenshotOne API parameters
            $params = [
                'url' => $url,
                'viewport_width' => 1920,
                'viewport_height' => 1080,
                'device_scale_factor' => 1,
                'format' => 'png',
                'full_page' => 'false',
                'block_ads' => 'true',
                'block_cookie_banners' => 'true',
                'block_trackers' => 'true',
                'delay' => 3,
                'timeout' => 30,
                'access_key' => $accessKey
            ];

            // Don't use signature for now - test with just access key
            // if ($secretKey) {
            //     $signature = $this->generateSignature($params, $secretKey);
            //     $params['signature'] = $signature;
            // }

            // Build the ScreenshotOne API URL
            $apiUrl = 'https://api.screenshotone.com/take?' . http_build_query($params);

            Log::info('Making ScreenshotOne API request without signature', [
                'url' => $url,
                'api_url' => $apiUrl
            ]);

            // Make the API request
            $response = Http::timeout(60)->get($apiUrl);

            Log::info('ScreenshotOne API response', [
                'status' => $response->status(),
                'body_preview' => substr($response->body(), 0, 200)
            ]);

            if ($response->successful()) {
                // Save the image to the local file
                $imageData = $response->body();
                
                // Check if we got valid image data
                if (empty($imageData) || strlen($imageData) < 100) {
                    Log::error('ScreenshotOne returned empty or too small response');
                    return false;
                }

                $saved = file_put_contents($filepath, $imageData);

                if ($saved !== false) {
                    Log::info('Screenshot saved successfully', [
                        'filepath' => $filepath,
                        'size' => $saved . ' bytes'
                    ]);
                    return true;
                } else {
                    Log::error('Failed to save screenshot to file', [
                        'filepath' => $filepath,
                        'directory_writable' => is_writable(dirname($filepath)),
                        'directory_exists' => file_exists(dirname($filepath))
                    ]);
                    return false;
                }
            } else {
                Log::error('ScreenshotOne API request failed', [
                    'status' => $response->status(),
                    'body' => $response->body()
                ]);
                return false;
            }

        } catch (\Exception $e) {
            Log::error('ScreenshotOne capture failed: ' . $e->getMessage(), [
                'file' => $e->getFile(),
                'line' => $e->getLine()
            ]);
            return false;
        }
    }

    private function generateSignature($params, $secretKey)
    {
        // Remove signature from params if it exists
        unset($params['signature']);
        
        // Sort parameters
        ksort($params);
        
        // Build query string
        $queryString = http_build_query($params);
        
        // Generate HMAC SHA256 signature
        return hash_hmac('sha256', $queryString, $secretKey);
    }
}