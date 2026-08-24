<?php
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\ProductController;

Route::view('/', 'products.index');

Route::get('/products', [ProductController::class, 'index']);

Route::post('/products', [ProductController::class, 'addNewProduct']);

Route::put('/products/{id}', [ProductController::class, 'updateProduct']);

Route::delete('/products/{id}', [ProductController::class, 'deleteProduct']);