<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Admin\Concerns\ConfirmsSliderImageSize;
use App\Http\Controllers\Controller;
use App\Models\Banner;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class BannerController extends Controller
{
    use ConfirmsSliderImageSize; // add/update by tanmay das 05-11-26

    public function index()
    {
        // Asc so 1 is top
        $banners = Banner::orderBy('display_order', 'asc')->get();
        return view('admin.banners.index', compact('banners'));
    }

    public function create()
    {
        return view('admin.banners.create');
    }

    public function store(Request $request)
    {
        // Exact dimension requirement
        $data = $request->validate([
            'title'       => ['nullable','string','max:255'],
            'description' => ['nullable','string','max:200'], // add/update by tanmay das 15-11-26: shown under the slide on the homepage
            'link_url'    => ['nullable','string','max:500','url:http,https'], // add/update by tanmay das 01-11-26
            'image'       => ['required','image','mimes:jpg,jpeg,png,webp','max:4096'],
        ], [
            'link_url.url'     => 'Enter a full website address starting with http:// or https:// (e.g. https://www.example.com).',
        ]);

        // add/update by tanmay das 01-11-26: any size is allowed, but an off-size image must be confirmed
        if ($resp = $this->requireSizeConfirmation($request)) {
            return $resp;
        }

        // Ensure public dir
        $relativeDir = 'upload/banners';
        $this->ensurePublicDir($relativeDir);

        $file = $request->file('image');
        if (!$file || !$file->isValid()) {
            return back()->withErrors(['image'=>'Upload failed.'])->withInput();
        }

        // Unique filename
        $original = pathinfo($file->getClientOriginalName(), PATHINFO_FILENAME);
        $ext = strtolower($file->getClientOriginalExtension());
        $base = Str::limit(Str::slug($original,'-'), 80, '');
        $filename = 'banner_'.now()->format('YmdHis').'_'.Str::random(6).'_'.$base.'.'.$ext;

        $file->move(public_path($relativeDir), $filename);
        $path = $relativeDir.'/'.$filename;

        // New items go to TOP (order = 1) → shift others down
        DB::transaction(function () use ($data, $path) {
            Banner::query()->update([
                'display_order' => DB::raw('display_order + 1')
            ]);

            Banner::create([
                'title'         => $data['title'] ?? null,
                'description'   => $data['description'] ?? null,
                'link_url'      => $data['link_url'] ?? null,
                'image_path'    => $path,
                'display_order' => 1,
            ]);
        });

        return redirect()->route('admin.banners.index')->with('success','Banner added.');
    }

    public function edit(Banner $banner)
    {
        return view('admin.banners.edit', compact('banner'));
    }

    public function update(Request $request, Banner $banner)
    {
        $data = $request->validate([
            'title'       => ['nullable','string','max:255'],
            'description' => ['nullable','string','max:200'], // add/update by tanmay das 15-11-26: shown under the slide on the homepage
            'link_url'    => ['nullable','string','max:500','url:http,https'], // add/update by tanmay das 01-11-26
            'image'       => ['nullable','image','mimes:jpg,jpeg,png,webp','max:4096'],
        ], [
            'link_url.url'     => 'Enter a full website address starting with http:// or https:// (e.g. https://www.example.com).',
        ]);

        if ($resp = $this->requireSizeConfirmation($request)) { // add/update by tanmay das 01-11-26
            return $resp;
        }

        $update = [
            'title'       => $data['title'] ?? null,
            'description' => $data['description'] ?? null,
            'link_url'    => $data['link_url'] ?? null,
        ];

        if (!empty($data['image'])) {
            $relativeDir = 'upload/banners';
            $this->ensurePublicDir($relativeDir);

            $file = $request->file('image');
            $original = pathinfo($file->getClientOriginalName(), PATHINFO_FILENAME);
            $ext = strtolower($file->getClientOriginalExtension());
            $base = Str::limit(Str::slug($original,'-'), 80, '');
            $filename = 'banner_'.now()->format('YmdHis').'_'.Str::random(6).'_'.$base.'.'.$ext;
            $file->move(public_path($relativeDir), $filename);

            $update['image_path'] = $relativeDir.'/'.$filename;
        }

        $banner->update($update);

        return redirect()->route('admin.banners.index')->with('success','Banner updated.');
    }

    public function destroy(Banner $banner)
    {
        $banner->delete();

        // Re-pack order (1..n)
        $this->repackOrder();

        return back()->with('success','Banner removed.');
    }

    // add/update by tanmay das 15-11-26: the "Show on homepage" switch on admin/banners
    public function toggleHome(Request $request, Banner $banner)
    {
        $data = $request->validate(['show_on_home' => ['required', 'boolean']]);
        $banner->update(['show_on_home' => $data['show_on_home']]);
        Cache::forget(\App\Http\Controllers\Frontend\HomeController::BANNERS_CACHE_KEY); // homepage picks it up right away

        return response()->json(['ok' => true, 'show_on_home' => $banner->show_on_home]);
    }

    public function reorder(Request $request)
    {
        // receives: order = [banner_id_1, banner_id_2, ...] where first is top
        $ids = $request->input('order', []);
        if (!is_array($ids) || empty($ids)) {
            return response()->json(['ok'=>false,'message'=>'Invalid order payload.'], 422);
        }

        DB::transaction(function () use ($ids) {
            foreach ($ids as $index => $id) {
                Banner::where('id', $id)->update(['display_order' => $index + 1]);
            }
        });

        return response()->json(['ok'=>true]);
    }

    private function ensurePublicDir(string $relative): void
    {
        $dir = public_path(trim($relative,'/'));
        if (!is_dir($dir)) {
            mkdir($dir, 0755, true);
        }
    }

    private function repackOrder(): void
    {
        $all = Banner::orderBy('display_order','asc')->get()->values();
        foreach ($all as $i => $b) {
            $b->update(['display_order' => $i + 1]);
        }
    }
}
