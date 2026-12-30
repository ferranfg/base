<?php

namespace Ferranfg\Base\Http\Controllers;

use Barryvdh\Debugbar\Facades\Debugbar;
use Illuminate\Foundation\Validation\ValidatesRequests;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\URL;
use Intervention\Image\Facades\Image;

class Html2imgController extends Controller
{
    use ValidatesRequests;

    /**
     * Show the image preview page.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return \Illuminate\View\View
     */
    public function preview(Request $request)
    {
        Debugbar::disable();

        abort_unless($request->hasValidSignature(), 403);
        abort_unless($request->filename and $request->template, 422, 'Filename and template is required.');

        $width = $request->get('width', 540);
        $height = $request->get('height', 540);

        return view('base::html2img.preview', [
            'upload_url' => URL::temporarySignedRoute('html2img.generate', now()->addMinutes(15), [
                'filename' => $request->filename,
            ]),
            'template' => $request->template,
            'background' => img_url($request->get('background', hero_image()), [
                ['width' => $width * 2, 'height' => $height * 2]
            ]),
            'pre_title' => $request->get('pre_title', config('app.name')),
            'title' => $request->title,
            'description' => $request->description,
            'width' => $width,
            'height' => $height,
        ]);
    }

    /**
     * Save or generate the image.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return \Illuminate\Http\Response
     */
    public function generate(Request $request)
    {
        abort_unless($request->hasValidSignature(), 403);

        $this->validate($request, [
            'image' => 'required|string|starts_with:data:image/png;base64,',
        ]);

        $filename = $request->query('filename');

        Storage::put($filename, Image::make($request->image)->encode('png'));

        return response()->json([
            'url' => Storage::url($filename)
        ]);
    }
}