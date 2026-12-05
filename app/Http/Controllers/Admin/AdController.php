<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Admin\Concerns\ConfirmsSliderImageSize;
use App\Http\Controllers\Controller;
use App\Models\Ad;
use App\Models\AdType;
use App\Models\Sponsor;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class AdController extends Controller
{
    use ConfirmsSliderImageSize; // add/update by tanmay das 05-11-26

    private const LINK_MESSAGES = [
        'link_url.url'         => 'Enter a full website address starting with http:// or https:// (e.g. https://www.example.com).',
        'link_url.required' => 'A company / brand logo needs a website URL, because clicking the logo opens it.',
    ];

    public function index(Request $request)
    {
        // add/update by tanmay das 05-11-26: one tab per ad_types row (an inactive row only while it still has ads).
        // display_order is a varchar, so it is sorted as a number (as text, 10 would come before 2).
        $adTypes = AdType::withCount('ads')->orderBy('sort_order')->orderBy('id')->get()
            ->filter(fn ($type) => $type->is_active || $type->ads_count > 0)
            ->values();
        $activeType = $adTypes->firstWhere('id', (int) $request->query('type')) ?? $adTypes->first();

        $ads = Ad::with(['sponsor', 'adType'])
            ->where('ad_type_id', optional($activeType)->id)
            ->orderByRaw('CAST(display_order AS UNSIGNED) ASC')
            ->paginate(10)
            ->withQueryString();

        return view('admin.ads.index', compact('ads', 'adTypes', 'activeType'));
    }

    public function create(Request $request)
    {
        $sponsors = Sponsor::where('status', 'active')->get();
        $adTypes = AdType::options();
        $defaultTypeId = (int) $request->query('type'); // the list tab Add New was clicked on
        return view('admin.ads.create', compact('sponsors', 'adTypes', 'defaultTypeId'));
    }

    public function store(Request $request)
    {
        $rules = [
            'sponsor_id' => 'required|exists:sponsors,id',
            'ad_type_id' => ['required', Rule::exists('ad_types', 'id')->where('is_active', 1)],
            'link_url' => ['nullable', Rule::requiredIf(fn () => $this->isLogoType($request)), 'string', 'max:500', 'url:http,https'],
            'title' => 'nullable|string|max:255',
            'description' => 'nullable|string|max:200', // add/update by tanmay das 15-11-26: shown under the slide on the homepage
            'image' => 'required|image|mimes:jpg,jpeg,png,webp|max:4096',
            'amount' => 'required|numeric|min:0',
            'invoice_no' => 'nullable|string|max:100',
            'from_date' => 'required|date',
            'to_date' => 'required|date|after_or_equal:from_date',
            'note' => 'nullable|string|max:1000',
            'remarks' => 'nullable|string|max:1000',
        ];

        $validated = $request->validate($rules, self::LINK_MESSAGES);

        // add/update by tanmay das 05-11-26: any size is allowed, but an off-size image must be confirmed (same as banners).
        // A logo isn't cropped to the slider, so the slider's size doesn't apply to it.
        if (!$this->isLogoType($request) && ($resp = $this->requireSizeConfirmation($request))) {
            return $resp;
        }

        // Ensure public directory exists
        $relativeDir = 'upload/ads';
        $this->ensurePublicDir($relativeDir);

        $file = $request->file('image');
        if (!$file || !$file->isValid()) {
            return back()->withErrors(['image' => 'Upload failed.'])->withInput();
        }

        // Generate unique filename
        $original = pathinfo($file->getClientOriginalName(), PATHINFO_FILENAME);
        $ext = strtolower($file->getClientOriginalExtension());
        $base = Str::limit(Str::slug($original, '-'), 80, '');
        $filename = 'ad_' . now()->format('YmdHis') . '_' . Str::random(6) . '_' . $base . '.' . $ext;

        $file->move(public_path($relativeDir), $filename);
        $path = $relativeDir . '/' . $filename;

        // Create new ad and shift display order
        DB::transaction(function () use ($validated, $path, $request) {
            Ad::query()->update([
                'display_order' => DB::raw('display_order + 1')
            ]);

            Ad::create([
                'sponsor_id' => $request->sponsor_id,
                'ad_type_id' => $request->ad_type_id,
                'link_url' => $request->link_url,
                'title' => $request->title,
                'description' => $request->description,
                'image_path' => $path,
                'amount' => $request->amount,
                'invoice_no' => $request->invoice_no,
                'display_order' => 1,
                'from_date' => $request->from_date,
                'to_date' => $request->to_date,
                'note' => $request->note,
                'remarks' => $request->remarks,
                'status' => 'active',
            ]);
        });

        return redirect()->route('admin.ads.index', ['type' => $request->ad_type_id])
            ->with('success', 'Ad created successfully!');
    }

    public function edit(Ad $ad)
    {
        $sponsors = Sponsor::where('status', 'active')->get();
        $adTypes = AdType::options($ad->ad_type_id);
        return view('admin.ads.edit', compact('ad', 'sponsors', 'adTypes'));
    }

    public function update(Request $request, Ad $ad)
    {
        $rules = [
            'sponsor_id' => 'required|exists:sponsors,id',
            'ad_type_id' => ['required', Rule::exists('ad_types', 'id')->where(fn ($q) => $q->where('is_active', 1)->orWhere('id', $ad->ad_type_id))],
            'link_url' => ['nullable', Rule::requiredIf(fn () => $this->isLogoType($request)), 'string', 'max:500', 'url:http,https'],
            'title' => 'nullable|string|max:255',
            'description' => 'nullable|string|max:200', // add/update by tanmay das 15-11-26: shown under the slide on the homepage
            'image' => 'nullable|image|mimes:jpg,jpeg,png,webp|max:4096',
            'amount' => 'required|numeric|min:0',
            'invoice_no' => 'nullable|string|max:100',
            'from_date' => 'required|date',
            'to_date' => 'required|date|after_or_equal:from_date',
            'note' => 'nullable|string|max:1000',
            'remarks' => 'nullable|string|max:1000',
            'status' => 'required|in:active,inactive',
        ];

        $validated = $request->validate($rules, self::LINK_MESSAGES);

        // add/update by tanmay das 05-11-26: any size is allowed, but an off-size image must be confirmed (same as banners).
        // A logo isn't cropped to the slider, so the slider's size doesn't apply to it.
        if (!$this->isLogoType($request) && ($resp = $this->requireSizeConfirmation($request))) {
            return $resp;
        }

        $updateData = [
            'sponsor_id' => $request->sponsor_id,
            'ad_type_id' => $request->ad_type_id,
            'link_url' => $request->link_url,
            'title' => $request->title,
            'description' => $request->description,
            'amount' => $request->amount,
            'invoice_no' => $request->invoice_no,
            'from_date' => $request->from_date,
            'to_date' => $request->to_date,
            'note' => $request->note,
            'remarks' => $request->remarks,
            'status' => $request->status,
        ];

        if ($request->hasFile('image') && $request->file('image')->isValid()) {
            $relativeDir = 'upload/ads';
            $this->ensurePublicDir($relativeDir);

            $file = $request->file('image');
            $original = pathinfo($file->getClientOriginalName(), PATHINFO_FILENAME);
            $ext = strtolower($file->getClientOriginalExtension());
            $base = Str::limit(Str::slug($original, '-'), 80, '');
            $filename = 'ad_' . now()->format('YmdHis') . '_' . Str::random(6) . '_' . $base . '.' . $ext;
            
            $file->move(public_path($relativeDir), $filename);
            
            // Delete old image if exists
            if ($ad->image_path && file_exists(public_path($ad->image_path))) {
                @unlink(public_path($ad->image_path));
            }
            
            $updateData['image_path'] = $relativeDir . '/' . $filename;
        }

        $ad->update($updateData);
        $ad->updateStatus(); // Update status based on dates

        return redirect()->route('admin.ads.index', ['type' => $request->ad_type_id])
            ->with('success', 'Ad updated successfully!');
    }

    public function destroy(Ad $ad)
    {
        // Delete image file
        if ($ad->image_path && file_exists(public_path($ad->image_path))) {
            @unlink(public_path($ad->image_path));
        }

        $ad->delete();

        // Reorder remaining ads
        $this->repackOrder();

        return response()->json([
            'success' => true,
            'message' => 'Ad deleted successfully.'
        ]);
    }

    // add/update by tanmay das 15-11-26: the "Show on homepage" switch on admin/ads
    public function toggleHome(Request $request, Ad $ad)
    {
        $data = $request->validate(['show_on_home' => ['required', 'boolean']]);
        $ad->update(['show_on_home' => $data['show_on_home']]);
        Cache::forget(\App\Http\Controllers\Frontend\HomeController::ADS_CACHE_KEY); // homepage picks it up right away

        return response()->json(['ok' => true, 'show_on_home' => $ad->show_on_home]);
    }

    public function reorder(Request $request)
    {
        $ids = $request->input('order', []);
        $offset = max(0, (int) $request->input('offset', 0)); // ads on the earlier pages of this tab
        if (!is_array($ids) || empty($ids)) {
            return response()->json(['ok' => false, 'message' => 'Invalid order payload.'], 422);
        }

        DB::transaction(function () use ($ids, $offset) {
            foreach ($ids as $index => $id) {
                Ad::where('id', $id)->update(['display_order' => $offset + $index + 1]);
            }
        });

        return response()->json(['ok' => true]);
    }

    // add/update by tanmay das 05-11-26: where the chosen ad_types row shows decides the URL and size rules
    private function isLogoType(Request $request): bool
    {
        return (bool) optional(AdType::find($request->input('ad_type_id')))->isLogoStrip();
    }

    // This method should be protected or public since it's called from other methods
    protected function ensurePublicDir(string $relative): void
    {
        $dir = public_path(trim($relative, '/'));
        if (!is_dir($dir)) {
            mkdir($dir, 0755, true);
        }
    }

    private function repackOrder(): void
    {
        $all = Ad::orderBy('display_order', 'asc')->get()->values();
        foreach ($all as $i => $ad) {
            $ad->update(['display_order' => $i + 1]);
        }
    }
}