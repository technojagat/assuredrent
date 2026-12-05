<?php

namespace App\Http\Controllers\Admin\Concerns;

use Illuminate\Http\Request;

/**
 * add/update by tanmay das 05-11-26: moved from BannerController, also used by AdController (ads and banners
 * share the homepage slider). Any size may be uploaded, because the slider crops to fit as the form's preview
 * shows, but a file that isn't the recommended size (2x the slider's 636x500 desktop slot) is only saved once
 * the admin has confirmed it (the form's popup sets confirm_size=1). Returns a redirect when it's missing.
 */
trait ConfirmsSliderImageSize
{
    private function requireSizeConfirmation(Request $request)
    {
        $file = $request->file('image');
        if (!$file) {
            return null;
        }
        $size = @getimagesize($file->getRealPath());
        if (!$size || ((int) $size[0] === 1280 && (int) $size[1] === 1000)) {
            return null;
        }
        if ($request->boolean('confirm_size')) {
            return null;
        }
        return back()->withInput()->withErrors(['image' =>
            'This image is ' . $size[0] . '×' . $size[1] . ' px, not the recommended 1280×1000'
            . '. Check the homepage preview and confirm to save it as it is.']);
    }
}
