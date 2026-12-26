<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Builder;
use App\Models\Project;
use App\Models\User;
use App\Models\VisitReport;
use App\Rules\InCompany;
use App\Support\BranchAccess;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ProjectController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $search = trim((string) $request->input('search', ''));

        $projects = Project::with(['builder', 'projectCategory', 'country', 'state', 'district', 'assignee'])
            ->when($search !== '', function ($query) use ($search) {
                $query->where('name', 'like', "%{$search}%");
            })
            ->when($request->input('builder_id'), fn ($query, $value) => $query->where('builder_id', $value))
            ->when($request->input('project_category_id'), fn ($query, $value) => $query->where('project_category_id', $value))
            ->when($request->input('status'), fn ($query, $value) => $query->where('status', $value))
            ->when($request->input('product_id'), fn ($query, $value) => $query->whereHas('products', fn ($q) => $q->where('products.id', $value)))
            ->when($request->input('assignee_id'), fn ($query, $value) => $query->where('assignee_id', $value))
            ->when($request->input('created_by'), fn ($query, $value) => $query->where('created_by', $value))
            ->when($request->input('created_from'), fn ($query, $value) => $query->whereDate('created_at', '>=', $value))
            ->when($request->input('created_to'), fn ($query, $value) => $query->whereDate('created_at', '<=', $value))
            ->when(VisitReport::NO_VISIT_PERIODS[$request->input('no_visit_within')] ?? null, function ($query, $days) {
                $query->whereDoesntHave('visitReports', fn ($sub) => $sub->where('visit_date', '>=', now()->subDays($days)->toDateString()));
            })
            ->latest()
            ->paginate(15);

        return response()->json($projects);
    }

    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'project_category_id' => 'required|exists:project_categories,id',
            'builder_id' => ['nullable', new InCompany(Builder::class)],
            'status' => 'required|in:planning,ongoing,completed',
            'address' => 'nullable|string',
            'country_id' => 'nullable|exists:countries,id',
            'state_id' => 'nullable|exists:states,id',
            'district_id' => 'nullable|exists:districts,id',
            'location_id' => 'nullable|exists:locations,id',
            'route_id' => 'nullable|exists:routes,id',
            'description' => 'nullable|string',
            'owner_name' => 'nullable|string|max:255',
            'owner_phone' => 'nullable|string|max:30',
            'owner_email' => 'nullable|email|max:255',
            'gst_number' => 'nullable|string|max:20',
            'rate_tier' => 'nullable|in:SR,PR,CR',
            'location' => 'nullable|string|max:255',
            'pincode' => 'nullable|string|max:20',
            'expected_maturity' => 'nullable|date',
            'preferred_material' => 'nullable|string|max:255',
            'assignee_id' => ['nullable', new InCompany(User::class)],
        ]);

        $validated['branch_id'] = BranchAccess::defaultBranchId();
        $validated['created_by'] = $request->user()->id;

        $project = Project::create($validated);
        $project->load(['builder', 'projectCategory', 'country', 'state', 'district', 'assignee']);

        return response()->json($project, 201);
    }

    public function show(Project $project): JsonResponse
    {
        $project->load(['builder', 'projectCategory', 'country', 'state', 'district', 'assignee', 'contacts', 'quotations', 'visitReports']);

        return response()->json($project);
    }

    public function update(Request $request, Project $project): JsonResponse
    {
        $validated = $request->validate([
            'name' => 'sometimes|required|string|max:255',
            'project_category_id' => 'sometimes|required|exists:project_categories,id',
            'builder_id' => ['nullable', new InCompany(Builder::class)],
            'status' => 'sometimes|required|in:planning,ongoing,completed',
            'address' => 'nullable|string',
            'country_id' => 'nullable|exists:countries,id',
            'state_id' => 'nullable|exists:states,id',
            'district_id' => 'nullable|exists:districts,id',
            'location_id' => 'nullable|exists:locations,id',
            'route_id' => 'nullable|exists:routes,id',
            'description' => 'nullable|string',
            'owner_name' => 'nullable|string|max:255',
            'owner_phone' => 'nullable|string|max:30',
            'owner_email' => 'nullable|email|max:255',
            'gst_number' => 'nullable|string|max:20',
            'rate_tier' => 'nullable|in:SR,PR,CR',
            'location' => 'nullable|string|max:255',
            'pincode' => 'nullable|string|max:20',
            'expected_maturity' => 'nullable|date',
            'preferred_material' => 'nullable|string|max:255',
            'assignee_id' => ['nullable', new InCompany(User::class)],
        ]);

        $project->update($validated);
        $project->load(['builder', 'projectCategory', 'country', 'state', 'district', 'assignee']);

        return response()->json($project);
    }

    public function destroy(Project $project): JsonResponse
    {
        $project->delete();

        return response()->json(null, 204);
    }
}
