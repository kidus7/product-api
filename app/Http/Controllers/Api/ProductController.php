<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreProductRequest;
use App\Http\Requests\UpdateProductRequest;
use App\Http\Resources\ProductResource;
use App\Models\Product;
use Illuminate\Http\Response;
use Illuminate\Http\Request;
use OpenApi\Annotations as OA;
use App\Http\Requests\ProductIndexRequest;
use Illuminate\Support\Carbon;

/**
 * @OA\Info(title="Product API", version="1.0.0")
 * @OA\Server(url=L5_SWAGGER_CONST_HOST)
 *
 * @OA\Schema(
 *   schema="Product",
 *   type="object",
 *   @OA\Property(property="id", type="integer", example=1),
 *   @OA\Property(property="name", type="string", example="Demo Shoe"),
 *   @OA\Property(property="description", type="string", nullable=true, example="Nice product"),
 *   @OA\Property(property="price", type="number", format="float", example=79.99),
 *   @OA\Property(property="stock", type="integer", example=25),
 *   @OA\Property(property="image_url", type="string", format="uri", nullable=true, example="https://picsum.photos/seed/1/400"),
 *   @OA\Property(property="created_at", type="string", format="date-time"),
 *   @OA\Property(property="updated_at", type="string", format="date-time")
 * )
 *
 * @OA\Schema(
 *   schema="ProductCreate",
 *   type="object",
 *   required={"name","price","stock"},
 *   @OA\Property(property="name", type="string", example="Demo Shoe"),
 *   @OA\Property(property="description", type="string", nullable=true, example="Comfortable everyday shoe"),
 *   @OA\Property(property="price", type="number", format="float", minimum=0, example=79.99),
 *   @OA\Property(property="stock", type="integer", minimum=0, example=25),
 *   @OA\Property(property="image_url", type="string", format="uri", nullable=true, example="https://picsum.photos/seed/1/400")
 * )
 *
 * @OA\Schema(
 *   schema="ProductUpdate",
 *   type="object",
 *   @OA\Property(property="name", type="string"),
 *   @OA\Property(property="description", type="string", nullable=true),
 *   @OA\Property(property="price", type="number", format="float", minimum=0),
 *   @OA\Property(property="stock", type="integer", minimum=0),
 *   @OA\Property(property="image_url", type="string", format="uri", nullable=true)
 * )
 * 
 * @OA\Schema(
 *   schema="DeleteResult",
 *   type="object",
 *   required={"message","deleted"},
 *   @OA\Property(property="message", type="string", example="Deleted successfully"),
 *   @OA\Property(property="id", type="integer", example=21),
 *   @OA\Property(property="deleted", type="boolean", example=true)
 * )
 */

class ProductController extends Controller
{

/**
 * @OA\Get(
 *   path="/api/products",
 *   summary="List products",
 *   tags={"Products"},
 *   @OA\Parameter(name="page", in="query", @OA\Schema(type="integer", minimum=1, example=1)),
 *   @OA\Parameter(name="limit", in="query", @OA\Schema(type="integer", minimum=1, maximum=100, example=20), description="Items per page (default 20, max 100)"),
 *   @OA\Parameter(
 *     name="min_price", in="query",
 *     description="Minimum price (>= 0)",
 *     @OA\Schema(type="number", format="float", example="")
 *   ),
 *   @OA\Parameter(
 *     name="max_price", in="query",
 *     description="Maximum price (>= min_price)",
 *     @OA\Schema(type="number", format="float", example="")
 *   ),
 *   @OA\Parameter(
 *     name="created_from", in="query",
 *     description="Created at from (YYYY-MM-DD",
 *     @OA\Schema(type="string", format="date", example="")
 *   ),
 *   @OA\Parameter(
 *     name="created_to", in="query",
 *     description="Created at to (YYYY-MM-DD)",
 *     @OA\Schema(type="string", format="date", example="")
 *   ),
 *   @OA\Response(
 *     response=200, description="OK",
 *     @OA\JsonContent(
 *       type="object",
 *       @OA\Property(property="data", type="array", @OA\Items(ref="#/components/schemas/Product")),
 *       @OA\Property(property="links", type="object"),
 *       @OA\Property(property="meta", type="object"),
 *       example={
 *         "data": {{
 *           "id": 1, "name": "Demo Shoe", "description": "Nice product",
 *           "price": 79.99, "stock": 25, "image_url": "https://picsum.photos/seed/1/400",
 *           "created_at": "2025-09-23T20:42:34.495Z", "updated_at": "2025-09-23T20:42:34.495Z"
 *         }},
 *         "links": {}, "meta": {"current_page":1,"per_page":20,"total":20}
 *       }
 *     )
 *   )
 * )
 */

public function index(ProductIndexRequest $request)
{
    $validated = $request->validated();

    $limit = (int) ($validated['limit'] ?? 20);
    $query = Product::query()->latest('id');

    // Price range
    if (isset($validated['min_price'])) {
        $query->where('price', '>=', $validated['min_price']);
    }
    if (isset($validated['max_price'])) {
        $query->where('price', '<=', $validated['max_price']);
    }

    // Created date range (inclusive)
    if (isset($validated['created_from'])) {
        $query->whereDate('created_at', '>=', Carbon::parse($validated['created_from'])->toDateString());
    }
    if (isset($validated['created_to'])) {
        $query->whereDate('created_at', '<=', Carbon::parse($validated['created_to'])->toDateString());
    }

    return ProductResource::collection($query->paginate($limit));
}


/**
 * @OA\Post(
 *   path="/api/products",
 *   summary="Create a product",
 *   tags={"Products"},
 *   @OA\RequestBody(
 *     required=true,
 *     @OA\JsonContent(
 *       ref="#/components/schemas/ProductCreate",
 *       example={"name":"Demo Shoe","price":79.99,"stock":25,"description":"Nice","image_url":"https://picsum.photos/seed/1/400"}
 *     )
 *   ),
 *   @OA\Response(
 *     response=201, description="Created",
 *     @OA\JsonContent(
 *       type="object",
 *       @OA\Property(property="data", ref="#/components/schemas/Product"),
 *       example={"data":{"id":2,"name":"Demo Shoe","description":"Nice","price":79.99,"stock":25,"image_url":"https://picsum.photos/seed/1/400","created_at":"2025-09-23T20:45:00Z","updated_at":"2025-09-23T20:45:00Z"}}
 *     )
 *   ),
 *   @OA\Response(
 *     response=422, description="Validation error",
 *     @OA\JsonContent(ref="#/components/schemas/ValidationError")
 *   ),
 *   @OA\Response(
 *     response=401, description="Unauthenticated",
 *     @OA\JsonContent(ref="#/components/schemas/UnauthorizedError")
 *   ),
 *   @OA\Response(
 *     response=403, description="Forbidden",
 *     @OA\JsonContent(ref="#/components/schemas/ForbiddenError")
 *   )
 * )
 * @OA\Schema(
 *   schema="ValidationError",
 *   type="object",
 *   required={"message","errors"},
 *   @OA\Property(property="message", type="string", example="The given data was invalid."),
 *   @OA\Property(
 *     property="errors",
 *     type="object",
 *     example={
 *       "name": {"The name field is required."},
 *       "price": {"The price must be at least 0."},
 *       "stock": {"The stock field is required."}
 *     }
 *   )
 * )
 *
 * @OA\Schema(
 *   schema="NotFoundError",
 *   type="object",
 *   required={"message"},
 *   @OA\Property(property="message", type="string", example="Product not found")
 * )
 *
 * @OA\Schema(
 *   schema="UnauthorizedError",
 *   type="object",
 *   required={"message"},
 *   @OA\Property(property="message", type="string", example="Unauthenticated.")
 * )
 *
 * @OA\Schema(
 *   schema="ForbiddenError",
 *   type="object",
 *   required={"message"},
 *   @OA\Property(property="message", type="string", example="This action is unauthorized.")
 * )
 */
public function store(StoreProductRequest $request)
{
    $product = Product::create($request->validated());

    return (new ProductResource($product))
        ->response()
        ->setStatusCode(Response::HTTP_CREATED);
}

/**
 * @OA\Get(
 *   path="/api/products/{id}",
 *   summary="Get a single product by ID",
 *   tags={"Products"},
 *   @OA\Parameter(
 *     name="id", in="path", required=true, description="Product ID",
 *     @OA\Schema(type="integer")
 *   ),
 *   @OA\Response(
 *     response=200, description="OK",
 *     @OA\JsonContent(
 *       type="object",
 *       @OA\Property(property="data", ref="#/components/schemas/Product"),
 *       example={"data":{"id":1,"name":"Demo Shoe","description":"Nice product","price":79.99,"stock":25,"image_url":"https://picsum.photos/seed/1/400","created_at":"2025-09-23T20:42:34.495Z","updated_at":"2025-09-23T20:42:34.495Z"}}
 *     )
 *   ),
 *   @OA\Response(
 *     response=404, description="Not found",
 *     @OA\JsonContent(ref="#/components/schemas/NotFoundError")
 *   )
 * )
 */
public function show(Product $product)
{
    return new ProductResource($product);
}

/**
 * @OA\Patch(
 *   path="/api/products/{id}",
 *   summary="Update a product",
 *   tags={"Products"},
 *   @OA\Parameter(name="id", in="path", required=true, @OA\Schema(type="integer"), description="Product ID"),
 *   @OA\RequestBody(
 *     @OA\JsonContent(ref="#/components/schemas/ProductUpdate", example={"stock":40})
 *   ),
 *   @OA\Response(
 *     response=200, description="OK",
 *     @OA\JsonContent(
 *       type="object",
 *       @OA\Property(property="data", ref="#/components/schemas/Product"),
 *       example={"data":{"id":1,"name":"Demo Shoe","description":"Nice product","price":79.99,"stock":40,"image_url":"https://picsum.photos/seed/1/400","created_at":"2025-09-23T20:42:34.495Z","updated_at":"2025-09-23T21:00:12.000Z"}}
 *     )
 *   ),
 *   @OA\Response(response=404, description="Not found", @OA\JsonContent(ref="#/components/schemas/NotFoundError")),
 *   @OA\Response(response=422, description="Validation error", @OA\JsonContent(ref="#/components/schemas/ValidationError")),
 *   @OA\Response(response=401, description="Unauthenticated", @OA\JsonContent(ref="#/components/schemas/UnauthorizedError")),
 *   @OA\Response(response=403, description="Forbidden", @OA\JsonContent(ref="#/components/schemas/ForbiddenError"))
 * )
 */

public function update(UpdateProductRequest $request, Product $product)
{
    $product->update($request->validated());
    return new ProductResource($product);
}

/**
 * @OA\Delete(
 *   path="/api/products/{id}",
 *   summary="Delete a product",
 *   tags={"Products"},
 *   @OA\Parameter(name="id", in="path", required=true, @OA\Schema(type="integer")),
 *   @OA\Response(
 *     response=200, description="Deleted",
 *     @OA\JsonContent(ref="#/components/schemas/DeleteResult")
 *   ),
 *   @OA\Response(
 *     response=404, description="Not found",
 *     @OA\JsonContent(ref="#/components/schemas/NotFoundError")
 *   )
 * )
 */

public function destroy(Product $product)
{
    $id = $product->id;
    $product->delete();

    // JSON confirmation instead of 204
    return response()->json([
        'message' => 'Deleted successfully',
        'id'      => $id,
        'deleted' => true,
    ], 200);
}

}