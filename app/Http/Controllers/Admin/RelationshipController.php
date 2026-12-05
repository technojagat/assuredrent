<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Relationship;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

// add/update by tanmay das 09-10-26: Reference Relations (used by the tenant reference form, step 2)
class RelationshipController extends Controller
{
    public function index()
    {
        $relationships = Relationship::withCount('references')->ordered()->get();

        return view('admin.relationships.index', compact('relationships'));
    }

    public function store(Request $request)
    {
        $data = $this->validated($request);
        $data['sort_order'] ??= (int) Relationship::max('sort_order') + 1;

        Relationship::create($data);

        return redirect()->route('admin.relationships.index')->with('success', 'Relation added.');
    }

    public function edit(Relationship $relationship)
    {
        $relationship->loadCount('references');

        return view('admin.relationships.edit', compact('relationship'));
    }

    public function update(Request $request, Relationship $relationship)
    {
        $relationship->update($this->validated($request, $relationship));

        return redirect()->route('admin.relationships.index')->with('success', 'Relation updated.');
    }

    public function destroy(Relationship $relationship)
    {
        // A relation already chosen on a reference can only be deactivated, so no reference loses its value.
        if ($relationship->references()->exists()) {
            return redirect()->route('admin.relationships.index')
                ->with('error', 'This relation is used by existing references. Deactivate it instead.');
        }

        $relationship->delete();

        return redirect()->route('admin.relationships.index')->with('success', 'Relation deleted.');
    }

    private function validated(Request $request, ?Relationship $relationship = null): array
    {
        $request->merge(['name' => trim((string) $request->input('name'))]);

        $data = $request->validate([
            'name'       => ['required', 'string', 'max:100', Rule::unique('relationships', 'name')->ignore($relationship?->id)],
            'sort_order' => ['nullable', 'integer', 'min:0', 'max:9999'],
        ], [
            'name.unique' => 'A relation with this name already exists.',
        ]);

        $data['is_active'] = $request->boolean('is_active');
        if (($data['sort_order'] ?? null) === null) {
            unset($data['sort_order']);
            if ($relationship) {
                $data['sort_order'] = $relationship->sort_order;
            }
        }

        return $data;
    }
}
