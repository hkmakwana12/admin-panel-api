<?php
// routes/api.php
use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\UserController;
use App\Http\Controllers\Api\ProductController;
use App\Http\Controllers\Api\OrderController;
use App\Http\Controllers\Api\CategoryController;
use App\Http\Controllers\Api\DashboardController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::post('/login', [AuthController::class, 'login']);

Route::middleware('auth:sanctum')->group(function () {
    // Auth
    Route::post('/logout', [AuthController::class, 'logout']);
    Route::get('/user', [AuthController::class, 'user']);

    // Dashboard
    Route::get('/dashboard/stats', [DashboardController::class, 'stats']);

    // Users
    Route::apiResource('users', UserController::class);
    Route::post('/users/bulk-actions', [UserController::class, 'bulkActions']);

    // Products
    Route::apiResource('products', ProductController::class);

    // Orders
    Route::apiResource('orders', OrderController::class);

    // Categories
    Route::apiResource('categories', CategoryController::class);

    // File Upload (for S3 presigned URLs)
    Route::post('/upload/sign', function (Request $request) {
        $request->validate([
            'filename' => 'required|string',
            'type' => 'required|string',
        ]);

        // Generate presigned URL logic here
        // This would integrate with your S3 setup
        return response()->json([
            'url' => 'https://your-bucket.s3.amazonaws.com/',
            'fields' => [
                'key' => 'uploads/' . uniqid() . '_' . $request->filename,
                'Content-Type' => $request->type,
            ],
        ]);
    });
});
