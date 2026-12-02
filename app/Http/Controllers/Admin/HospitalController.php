<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\HospitalRequest;
use App\Models\Hospital;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Hospitals: staff can list and view (hospitals.view), admins manage (hospitals.manage).
 * Plain create/update/delete with no extra business rules, so no service.
 */
class HospitalController extends Controller
{
    private const SORTABLE = ['code', 'name', 'city'];

    public function index(Request $request): View
    {
        $this->authorize('viewAny', Hospital::class);

        $sort = in_array($request->query('sort'), self::SORTABLE, true) ? $request->query('sort') : 'code';
        $direction = $request->query('direction') === 'desc' ? 'desc' : 'asc';

        $hospitals = Hospital::query()
            ->withCount('bloodRequests')
            ->search($request->query('search'))
            ->when($request->filled('city'), fn ($query) => $query->where('city', $request->query('city')))
            ->when($request->query('status') === 'active', fn ($query) => $query->where('is_active', true))
            ->when($request->query('status') === 'inactive', fn ($query) => $query->where('is_active', false))
            ->orderBy($sort, $direction)
            ->paginate(15)
            ->withQueryString();

        return view('admin.hospitals.index', [
            'hospitals' => $hospitals,
            'cities' => config('bloodbank.cities'),
        ]);
    }

    public function show(Hospital $hospital): View
    {
        $this->authorize('view', $hospital);

        return view('admin.hospitals.show', [
            'hospital' => $hospital,
            'recentRequests' => $hospital->bloodRequests()->with('bloodType')->latest()->limit(10)->get(),
        ]);
    }

    public function create(): View
    {
        $this->authorize('create', Hospital::class);

        return view('admin.hospitals.create', ['hospital' => new Hospital(['is_active' => true])]);
    }

    public function store(HospitalRequest $request): RedirectResponse
    {
        $hospital = Hospital::create($request->validated());

        return redirect()->route('hospitals.show', $hospital)->with('success', __('hospitals.created', ['name' => $hospital->name]));
    }

    public function edit(Hospital $hospital): View
    {
        $this->authorize('update', $hospital);

        return view('admin.hospitals.edit', ['hospital' => $hospital]);
    }

    public function update(HospitalRequest $request, Hospital $hospital): RedirectResponse
    {
        $hospital->update($request->validated());

        return redirect()->route('hospitals.show', $hospital)->with('success', __('hospitals.updated', ['name' => $hospital->name]));
    }

    /**
     * Soft delete: old requests keep pointing to the hospital.
     */
    public function destroy(Hospital $hospital): RedirectResponse
    {
        $this->authorize('delete', $hospital);

        $hospital->delete();

        return redirect()->route('hospitals.index')->with('success', __('hospitals.deleted', ['name' => $hospital->name]));
    }
}
