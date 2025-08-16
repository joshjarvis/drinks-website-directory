<?php

namespace App\Fieldtypes;

use Statamic\Fields\Fieldtype;

class CaptureScreenshot extends Fieldtype
{
    protected static $handle = 'capture_screenshot';
    protected $localizable = false;
    protected $icon = 'camera';
    protected $categories = ['special'];

    public function preload()
    {
        return [
            'csrf_token' => csrf_token(),
        ];
    }

    public function preProcess($data)
    {
        return $data;
    }
    
    public function process($data)
    {
        return $data;
    }
}