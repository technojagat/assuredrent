<?php

// add/update by tanmay das 22-09-26: "Helpful → Sample Forms" page, shared by the landlord and admin panels.

namespace App\Http\Controllers\Landlord;

use App\Http\Controllers\Controller;
use Illuminate\Support\Facades\Storage;

class SampleFormController extends Controller
{
    /**
     * Folder on the `public` disk (storage/app/public/SAMPLE_FORMS). Files are
     * served through this controller rather than a hardcoded URL, so the links
     * work on any host/sub-folder without depending on the storage symlink.
     */
    private const FOLDER = 'SAMPLE_FORMS';

    /** URL key => [display name, file name inside SAMPLE_FORMS]. */
    private const FORMS = [
        'notice-of-termination-yearly'  => ['Notice of Termination – Yearly Tenancy', 'NOTICE_OF_TERMINATION_OF_PERIODIC_YEARLY_TENANCY.pdf'],
        'notice-of-termination-monthly' => ['Notice of Termination – Monthly Tenancy', 'NOTICE_OF_TERMINATION_OF_PERIODIC_MONTHLY_TENANCY.pdf'],
        'no-smoking-addendum'           => ['No Smoking Addendum', 'NO_SMOKING_ADDENDUM_TO_TENANCY_AGREEMENT.pdf'],
        'inspection-checklist'          => ['Inspection Checklist', 'INSPECTION_CHECKLIST.pdf'],
        'fixed-term-tenancy-agreement'  => ['Fixed Term Tenancy Agreement', 'FIXED_TERM_TENANCY_AGREEMENT_1.pdf'],
        'cannabis-addendum'             => ['Cannabis Addendum', 'CANNABIS_ADDENDUM_TO_TENANCY_AGREEMENT.pdf'],
        'account-form'                  => ['Account Form', 'ACCOUNT_FORM.pdf'],
        'sample-rental-agreement'       => ['Sample Rental Agreement', 'RENTAL_AGREEMENT_SAMPLE.pdf'],
        'rent-increase-notice'          => ['Rent Increase Notice', 'RENT_INCREASE_NOTICE.pdf'],
        'periodic-tenancy-agreement'    => ['Sample Periodic Tenancy Agreement', 'PERIODIC_TENANCY_AGREEMENT_1.pdf'],
    ];

    public function index()
    {
        $disk = Storage::disk('public');

        $forms = collect(self::FORMS)->map(fn ($form, $key) => [
            'key'       => $key,
            'name'      => $form[0],
            'available' => $disk->exists(self::FOLDER . '/' . $form[1]),
        ])->values();

        // Served under both the admin and landlord route groups; links on the page
        // must stay inside whichever panel it was opened from.
        $routePrefix = request()->routeIs('admin.*') ? 'admin' : 'landlord';

        return view('landlord.sample_forms.index', compact('forms', 'routePrefix'));
    }

    /** Opens the form in the browser's PDF viewer. */
    public function view(string $form)
    {
        $path = $this->resolve($form);

        return response()->file(Storage::disk('public')->path($path), [
            'Content-Type'        => 'application/pdf',
            'Content-Disposition' => 'inline; filename="' . basename($path) . '"',
        ]);
    }

    public function download(string $form)
    {
        $path = $this->resolve($form);

        return Storage::disk('public')->download($path, basename($path));
    }

    /** Whitelisted lookup — the key never reaches the filesystem directly. */
    private function resolve(string $form): string
    {
        abort_unless(isset(self::FORMS[$form]), 404);

        $path = self::FOLDER . '/' . self::FORMS[$form][1];
        abort_unless(Storage::disk('public')->exists($path), 404);

        return $path;
    }
}
