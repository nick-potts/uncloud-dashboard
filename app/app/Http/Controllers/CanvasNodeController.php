<?php

namespace App\Http\Controllers;

use App\Actions\CanvasNodeStoreAction;
use App\Http\Requests\CanvasNodeStoreRequest;
use App\Http\Requests\CanvasNodeUpdateRequest;
use App\Http\Resources\CanvasNodeResource;
use App\Models\CanvasNode;
use App\Models\Service;
use Dedoc\Scramble\Attributes\Endpoint;
use Dedoc\Scramble\Attributes\Group;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

#[Group('CanvasNode')]
class CanvasNodeController extends Controller
{
    /**
     * List canvas nodes for a service
     *
     * Returns all canvas nodes for a service.
     */
    #[Endpoint(operationId: 'listCanvasNodes')]
    public function index(Service $service): AnonymousResourceCollection
    {
        $canvasNodes = CanvasNode::query()
            ->where('canvasable_type', Service::class)
            ->where('canvasable_id', $service->id)
            ->get();

        return CanvasNodeResource::collection($canvasNodes);
    }

    /**
     * Create or update canvas node
     *
     * Creates a new canvas node or updates an existing one if ID is provided.
     */
    #[Endpoint(operationId: 'storeCanvasNode')]
    public function store(Service $service, CanvasNodeStoreRequest $request, CanvasNodeStoreAction $action): CanvasNodeResource
    {
        $canvasNode = $action(
            service: $service,
            id: $request->id,
            x: (int) $request->float('x'),
            y: (int) $request->float('y'),
        );

        return CanvasNodeResource::make($canvasNode);
    }

    /**
     * Get canvas node
     *
     * Returns a single canvas node by ID.
     */
    #[Endpoint(operationId: 'getCanvasNode')]
    public function show(CanvasNode $canvasNode): CanvasNodeResource
    {
        return CanvasNodeResource::make($canvasNode);
    }

    /**
     * Update canvas node
     *
     * Updates an existing canvas node's position or dimensions.
     */
    #[Endpoint(operationId: 'updateCanvasNode')]
    public function update(CanvasNode $canvasNode, CanvasNodeUpdateRequest $request): CanvasNodeResource
    {
        $canvasNode->update([
            'x' => (int) $request->float('x', $canvasNode->x),
            'y' => (int) $request->float('y', $canvasNode->y),
        ]);

        return CanvasNodeResource::make($canvasNode);
    }
}
