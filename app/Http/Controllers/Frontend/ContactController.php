<?php

namespace App\Http\Controllers\Frontend;

use App\Http\Controllers\Controller;
use App\Mail\ContactUsAdminMail;
use App\Mail\ContactUsConfirmationMail;
use App\Support\Settings;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;

// add/update by tanmay das 01-08-26
class ContactController extends Controller
{
    public function submit(Request $request)
    {
        $data = $request->validate([
            'name'    => ['required', 'string', 'max:150'],
            'email'   => ['required', 'email', 'max:255'],
            // add/update by tanmay das 29-08-26: matches the 999-999-9999 format used
            // on registration/profile, and the pattern enforced on the form itself.
            'mobile'  => ['required', 'regex:/^\d{3}-\d{3}-\d{4}$/'],
            'message' => ['required', 'string', 'max:5000'],
        ], [
            'mobile.regex' => 'Please enter a 10-digit mobile number in the format 999-999-9999.',
        ]);

        // add/update by tanmay das 01-08-26: was a hardcoded constant, now configurable
        // via admin/settings (Admins & Notifications tab -> Contact form email).
        $adminEmail = Settings::get('CONTACT_FORM_EMAIL', 'contactus@assuredrent.com');

        try {
            Mail::to($adminEmail)->send(
                new ContactUsAdminMail($data['name'], $data['email'], $data['mobile'], $data['message'])
            );

            Mail::to($data['email'])->send(
                new ContactUsConfirmationMail($data['name'], $data['email'], $data['mobile'], $data['message'])
            );
        } catch (\Throwable $e) {
            Log::error('Contact form email failed', ['error' => $e->getMessage()]);

            return back()
                ->withInput()
                ->with('contact_error', 'Sorry, something went wrong sending your message. Please try again later.');
        }

        return redirect()->route('contact.thank-you');
    }

    public function thankYou()
    {
        return view('frontend.contact-thank-you');
    }
}
