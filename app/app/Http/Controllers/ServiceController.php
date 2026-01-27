<?php

namespace App\Http\Controllers;

use App\Actions\ServiceCreateAction;
use App\Http\Requests\ServiceCreateRequest;
use App\Http\Resources\ServiceResource;
use App\Models\Environment;
use App\Models\Service;
use Dedoc\Scramble\Attributes\Endpoint;
use Dedoc\Scramble\Attributes\Group;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\DB;

#[Group('Service')]
class ServiceController extends Controller
{
    /**
     * List services
     *
     * Returns all services in an environment.
     */
    #[Endpoint(operationId: 'listServices')]
    public function index(Environment $environment): AnonymousResourceCollection
    {
        return ServiceResource::collection($environment->services);
    }

    /**
     * Create service
     *
     * Creates a new service in an environment.
     */
    #[Endpoint(operationId: 'createService')]
    public function store(Environment $environment, ServiceCreateRequest $request, ServiceCreateAction $action): ServiceResource
    {
        $service = $action(
            environment: $environment,
            name: $request->name,
            id: $request->id
        );

        return ServiceResource::make($service);
    }

    /**
     * Get service
     *
     * Returns a single service by ID.
     */
    #[Endpoint(operationId: 'getService')]
    public function show(Service $service): ServiceResource
    {
        return ServiceResource::make($service);
    }

    /**
     * Delete service
     *
     * Deletes a service and its associated canvas nodes.
     */
    #[Endpoint(operationId: 'destroyService')]
    public function destroy(Service $service): JsonResponse
    {
        DB::transaction(function () use ($service) {
            $service->canvasNode?->delete();
            $service->delete();
        });

        return response()->json(null, 204);
    }
}
