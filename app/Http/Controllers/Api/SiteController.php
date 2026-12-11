<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Site\StoreSiteRequest;
use App\Http\Resources\SiteResource;
use App\Models\Organization;
use App\Models\Site;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class SiteController extends Controller
{
    public function index(Request $request, Organization $organization): AnonymousResourceCollection
    {
        $this->authorize('viewAny', [Site::class, $organization]);

        $sites = $organization->sites()
            ->withCount('monitors')
            ->latest()
            ->paginate(20);

        return SiteResource::collection($sites);
    }

    public function store(StoreSiteRequest $request, Organization $organization): JsonResponse
    {
        $this->authorize('create', [Site::class, $organization]);

        $site = new Site($request->validated());

        $site->organization_id = $organization->getKey();
        $site->created_by = $request->user()->getKey();

        $site->save();

        return response()->json([
            'data' => new SiteResource($site),
        ], 201);
    }

    public function show(Site $site): SiteResource
    {
        $this->authorize('view', $site);

        $site->loadCount('monitors');

        return new SiteResource($site);
    }

    public function destroy(Site $site): JsonResponse
    {
        $this->authorize('delete', $site);

        $site->delete();

        return response()->json(['data' => ['message' => 'Site deleted.']]);
    }
}