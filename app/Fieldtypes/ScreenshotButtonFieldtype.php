<?php

namespace App\Fieldtypes;

use Statamic\Fields\Fieldtype;

class ScreenshotButtonFieldtype extends Fieldtype
{
    protected static $handle = 'screenshot_button';
    protected $localizable = false;
    protected $icon = 'camera';

    public function preload()
    {
        return [
            'entry_id' => $this->field->parent()->id() ?? null,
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
    
    public function view()
    {
        return view('fieldtypes.screenshot_button', [
            'entry_id' => $this->field->parent()->id() ?? null,
            'csrf_token' => csrf_token(),
            'field' => $this->field,
        ]);
    }
}
