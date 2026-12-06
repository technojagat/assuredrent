<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Sponsor;
use Illuminate\Http\Request;

class SponsorController extends Controller
{
    public function index()
    {

        $sponsors = Sponsor::withCount('ads')->paginate(10);
        return view('admin.sponsors.index', compact('sponsors'));
    }

    public function create()
    {
        return view('admin.sponsors.create');
    }

    public function store(Request $request)
    {


        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'business_name' => 'nullable|string|max:255',
            'sponsor_address' => 'nullable|string|max:500',
            'house_no' => 'nullable|string|max:255',
            'street_name' => 'nullable|string|max:255',
            'country' => 'nullable|string|max:255',
            'province' => 'nullable|string|max:255',
            'city' => 'nullable|string|max:255',
            'postal_code' => 'nullable|string|max:20',
            'communication_mobile' => 'nullable|string|max:20',
            'business_mobile' => 'nullable|string|max:20',
            'personal_mobile' => 'nullable|string|max:20',
            'business_email' => 'nullable|email|max:255',
            'communication_email' => 'nullable|email|max:255',
            'remarks' => 'nullable|string',
            // 'status' => 'required|in:active,inactive',
        ]);

        Sponsor::create($validated);

        return redirect()->route('admin.sponsors.index')
            ->with('success', 'Sponsor created successfully.');
    }

    public function show(Sponsor $sponsor)
    {
        return view('admin.sponsors.show', compact('sponsor'));
    }

    public function edit(Sponsor $sponsor)
    {
        return view('admin.sponsors.edit', compact('sponsor'));
    }

    public function update(Request $request, Sponsor $sponsor)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'business_name' => 'nullable|string|max:255',
            'sponsor_address' => 'nullable|string|max:500',
            'house_no' => 'nullable|string|max:255',
            'street_name' => 'nullable|string|max:255',
            'country' => 'nullable|string|max:255',
            'province' => 'nullable|string|max:255',
            'city' => 'nullable|string|max:255',
            'postal_code' => 'nullable|string|max:20',
            'communication_mobile' => 'nullable|string|max:20',
            'business_mobile' => 'nullable|string|max:20',
            'personal_mobile' => 'nullable|string|max:20',
            'business_email' => 'nullable|email|max:255',
            'communication_email' => 'nullable|email|max:255',
            'remarks' => 'nullable|string',
            // 'status' => 'required|in:active,inactive',
        ]);

        $sponsor->update($validated);

        return redirect()->route('admin.sponsors.index')
            ->with('success', 'Sponsor updated successfully.');
    }

    public function destroy(Sponsor $sponsor)
    {
        $sponsor->delete();

        return response()->json([
            'success' => true,
            'message' => 'Sponsor deleted successfully.'
        ]);
    }

    public function restore($id)
    {
        $sponsor = Sponsor::withTrashed()->findOrFail($id);
        $sponsor->restore();

        return redirect()->route('admin.sponsors.index')
            ->with('success', 'Sponsor restored successfully.');
    }
}