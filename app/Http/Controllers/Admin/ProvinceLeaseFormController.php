<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Province;
use App\Support\Settings; // add/update by tanmay das 06-10-26
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;

/**
 * add/update by tanmay das 17-08-26
 *
 * Upload / replace / remove the blank provincial tenancy-lease form templates shown on the
 * "Leasing Forms" tab of Acknowledgement Details (admin/acknowledgement-details).
 *
 * TWO slots per province, matching the existing lease_form_1_label / lease_form_2_label pair:
 * `provinces.lease_form_1_file` and `provinces.lease_form_2_file` each hold a public-relative
 * path. Files live in public/leasing_forms -- they are blank government/board forms, not tenant PII.
 */
class ProvinceLeaseFormController extends Controller
{
    /** Public-relative upload directory -- matches the files already seeded there. */
    private const DIR = 'leasing_forms';

    /**
     * Save the three label fields for a province, from the inline inputs on the Leasing Forms tab.
     * add/update by tanmay das 17-08-26
     *
     * Blank input is stored as NULL, not '', so the "does this province collect a second form?"
     * test stays unambiguous -- `lease_form_2_label` is that switch (see Province::formLabelsFor()
     * and TenantApplication::formLabels()), so clearing it stops the tenant apply page asking for
     * a second upload, and filling it starts. The response echoes `form_2_enabled` back so the
     * tab can say which state it just put the province in.
     */
    public function labels(Request $request, Province $province)
    {
        $validator = Validator::make($request->all(), [
            // 191 matches the column length (AppServiceProvider sets Schema::defaultStringLength(191)).
            'lease_form_card_label' => ['nullable', 'string', 'max:191'],
            'lease_form_1_label'    => ['nullable', 'string', 'max:191'],
            'lease_form_2_label'    => ['nullable', 'string', 'max:191'],
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => $validator->errors()->first(),
            ], 422);
        }

        $data = $validator->validated();

        // Only the fields actually posted are written. The tab saves one input at a time as it
        // changes, so absent keys must be left alone rather than nulled.
        $update = [];
        foreach (['lease_form_card_label', 'lease_form_1_label', 'lease_form_2_label'] as $field) {
            if ($request->has($field)) {
                $update[$field] = $this->nullIfBlank($data[$field] ?? null);
            }
        }

        if ($update) {
            $province->update($update);
        }

        return response()->json([
            'success'        => true,
            'message'        => $province->name.' labels saved.',
            'form_2_enabled' => $province->lease_form_2_label !== null,
        ]);
    }

    private function nullIfBlank(?string $value): ?string
    {
        $value = trim((string) $value);

        return $value === '' ? null : $value;
    }

    public function update(Request $request, Province $province, int $slot)
    {
        $column = $this->columnFor($slot);

        // Validated by hand rather than $request->validate() so a failure redirects to the
        // Leasing Forms tab explicitly instead of wherever the referer happens to point.
        $validator = Validator::make($request->all(), [
            // add/update by tanmay das 05-11-26: blank forms are PDF only; `mimes` checks the real
            // file contents server-side, not just the extension.
            'file' => ['required', 'file', 'mimes:pdf', 'max:10240'],
        ], [
            'file.mimes' => 'The leasing form must be a PDF.',
            'file.max'   => 'The leasing form may not be larger than 10 MB.',
        ]);

        if ($validator->fails()) {
            return $this->backToTab()->withErrors($validator);
        }

        $file = $request->file('file');

        if (! $file->isValid()) {
            return $this->backToTab()->withErrors(['file' => 'Upload failed. Please try again.']);
        }

        $this->ensureDir();

        $previous = $province->{$column};

        $file->move(public_path(self::DIR), $filename = $this->filenameFor($file, strtoupper($province->code).'_form'.$slot));

        $province->update([$column => self::DIR.'/'.$filename]);

        // Only after the row points at the new file, so a failed write can't orphan the province.
        $this->deleteStoredFile($previous, $province->{$column});

        return $this->backToTab()->with('success', $province->name.' form '.$slot.' uploaded.');
    }

    public function destroy(Province $province, int $slot)
    {
        $column = $this->columnFor($slot);
        $previous = $province->{$column};

        $province->update([$column => null]);
        $this->deleteStoredFile($previous, null);

        return response()->json([
            'success' => true,
            'message' => $province->name.' form '.$slot.' removed.',
        ]);
    }

    /**
     * add/update by tanmay das 06-10-26: the ONE generic move-in inspection form (not per province),
     * attached to the tenant's email when a landlord finalizes them. Same folder, file rules and
     * safe-filename / sandboxed-delete handling as the province forms; the path is stored in the
     * settings table as MOVE_IN_INSPECTION_FILE.
     */
    public function updateInspection(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'file' => ['required', 'file', 'mimes:pdf', 'max:10240'],
        ], [
            'file.mimes' => 'The move-in inspection form must be a PDF.',
            'file.max'   => 'The move-in inspection form may not be larger than 10 MB.',
        ]);

        if ($validator->fails()) {
            return $this->backToTab('#role-inspection-form')->withErrors($validator, 'inspection');
        }

        $file = $request->file('file');
        if (! $file->isValid()) {
            return $this->backToTab('#role-inspection-form')->withErrors(['file' => 'Upload failed. Please try again.'], 'inspection');
        }

        $this->ensureDir();

        $previous = Settings::get('MOVE_IN_INSPECTION_FILE');
        $file->move(public_path(self::DIR), $filename = $this->filenameFor($file, 'Move_In_Inspection_Form'));
        Settings::put(['MOVE_IN_INSPECTION_FILE' => self::DIR.'/'.$filename]);

        $this->deleteStoredFile($previous, self::DIR.'/'.$filename);

        return $this->backToTab('#role-inspection-form')->with('success', 'Move-in inspection form uploaded.');
    }

    public function destroyInspection()
    {
        $previous = Settings::get('MOVE_IN_INSPECTION_FILE');

        Settings::put(['MOVE_IN_INSPECTION_FILE' => null]);
        $this->deleteStoredFile($previous, null);

        return response()->json([
            'success' => true,
            'message' => 'Move-in inspection form removed.',
        ]);
    }

    /**
     * Slot number -> column. Aborts on anything else so the slot can never be used to write an
     * arbitrary column, even though the route already constrains it to 1|2.
     */
    private function columnFor(int $slot): string
    {
        abort_unless(in_array($slot, [1, 2], true), 404);

        return 'lease_form_'.$slot.'_file';
    }

    /**
     * The uploaded file KEEPS ITS OWN NAME, cleaned down to letters, digits, `_` and `-`.
     * Whitespace and every special character -- `(`, `)`, `&`, `.`, quotes, anything else --
     * become separators, so "Québec Bail (2026) & Annexe.pdf" is stored as
     * `Quebec_Bail_2026_Annexe.pdf`. add/update by tanmay das 17-08-26
     *
     * The name is admin-supplied text that ends up as both a filesystem path and a public URL,
     * so nothing outside that character set is allowed through: no quotes, no control characters,
     * no path separators, and `..` traversal can't survive. An empty result falls back to
     * `<CODE>_form<slot>`.
     *
     * Runs of separators collapse to a single one, and a run containing a hyphen collapses to the
     * hyphen -- that's what keeps "...-Act-(Northwest-Territories).pdf" reading as
     * `...-Act-Northwest-Territories.pdf` rather than growing a stray `-_`. This reproduces
     * exactly how the 12 files already in public/leasing_forms are named.
     *
     * A name already taken in the folder gets a short random suffix rather than overwriting.
     * That covers two cases: another province having uploaded the same filename (whose row still
     * points at that path), and re-uploading the same filename to this slot -- reusing the path
     * would leave the new file on a URL browsers have already cached.
     */
    private function filenameFor(UploadedFile $file, string $fallback): string
    {
        $original = pathinfo($file->getClientOriginalName(), PATHINFO_FILENAME);
        $ext = strtolower($file->getClientOriginalExtension() ?: 'pdf');

        // Transliterate first, so "Québec" becomes Quebec rather than losing the accented letter
        // outright. Str::ascii uses its own table, not iconv//TRANSLIT (unreliable on Windows).
        $base = Str::ascii(trim($original));

        // Everything that isn't a letter, digit, underscore or hyphen becomes a separator.
        $base = preg_replace('/[^A-Za-z0-9_\-]+/', '_', (string) $base);

        // Collapse separator runs; a run containing a hyphen collapses to the hyphen.
        $base = preg_replace_callback(
            '/[-_]{2,}/',
            fn (array $m) => str_contains($m[0], '-') ? '-' : '_',
            (string) $base
        );

        $base = Str::limit(trim((string) $base, '-_'), 120, '');

        if ($base === '') {
            $base = $fallback;
        }

        $filename = $base.'.'.$ext;

        while (file_exists(public_path(self::DIR.'/'.$filename))) {
            $filename = $base.'_'.Str::random(6).'.'.$ext;
        }

        return $filename;
    }

    private function ensureDir(): void
    {
        $dir = public_path(self::DIR);

        if (! is_dir($dir)) {
            mkdir($dir, 0755, true);
        }
    }

    /**
     * Delete a previously stored file, but only when it really sits inside public/leasing_forms
     * and isn't the path we just saved -- the column is admin-entered data, so it is never
     * trusted as an arbitrary filesystem target.
     */
    private function deleteStoredFile(?string $path, ?string $keep): void
    {
        $path = trim((string) $path, " \t\n\r\0\x0B/");

        if ($path === '' || $path === trim((string) $keep, '/')) {
            return;
        }

        $dir = realpath(public_path(self::DIR));
        $full = realpath(public_path($path));

        if ($dir && $full && str_starts_with($full, $dir.DIRECTORY_SEPARATOR) && is_file($full)) {
            @unlink($full);
        }
    }

    /**
     * Back to the Leasing Forms tab specifically -- index.blade.php reopens the tab named in
     * the URL hash on load.
     */
    private function backToTab(string $hash = '#role-lease-forms') // add/update by tanmay das 06-10-26: tab is a parameter
    {
        return redirect()->to(route('admin.required-documents.index').$hash);
    }
}
