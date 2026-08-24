<?php
namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Str;

class ProductController extends Controller
{
  private string $filePath;

  public function __construct()
  {
    $this->filePath = storage_path('app/products.json');
    if (!file_exists($this->filePath)) {
      file_put_contents($this->filePath, json_encode([]));
    }
  }

  private function readProducts(): array
  {
    $content = file_get_contents($this->filePath);
    return json_decode($content, true) ?? [];
  }

  private function validateProduct(Request $request): array
  {
    return $request->validate([
        'product_name' => ['required', 'string', 'max:255'],
        'quantity' => ['required', 'integer', 'min:0'],
        'price' => ['required', 'numeric', 'min:0'],
    ]);
  }

  private function writeProductsJson(array $products): void
  {
    file_put_contents(
      $this->filePath,
      json_encode(
        $products,
        JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE
      )
    );
  }

  public function index()
  {
    $products = $this->readProducts();
    usort($products, function ($a, $b) {
        return strcmp(
            $b['datetime_submitted'],
            $a['datetime_submitted']
        );
    });
    return response()->json($products);
  }

  public function addNewProduct(Request $request)
  {
    $validated = $this->validateProduct($request);

    $products = $this->readProducts();
    $product = [
        'id' => (string) Str::uuid(),
        'product_name' => $validated['product_name'],
        'quantity' => (int) $validated['quantity'],
        'price' => (float) $validated['price'],
        'datetime_submitted' => now()->format('Y-m-d H:i:s'),
    ];
    $products[] = $product;

    $this->writeProductsJson($products);

    return response()->json([
        'success' => true,
        'product' => $product,
    ], 201);
  }

  public function updateProduct(Request $request, string $id)
  {
    $validated = $this->validateProduct($request);

    $products = $this->readProducts();
    foreach ($products as &$product) {
      if ($product['id'] === $id) {
        $product['product_name'] = $validated['product_name'];
        $product['quantity'] = (int) $validated['quantity'];
        $product['price'] = (float) $validated['price'];

        $this->writeProductsJson($products);

        return response()->json([
            'success' => true,
            'product' => $product,
        ]);
      }
    }

    return response()->json([
        'success' => false,
        'message' => 'Product not found.',
    ], 404);
  }

  public function deleteProduct(string $id)
  {
    $productExists = false;

    $products = $this->readProducts();
    $products = array_filter(
      $products,
      function ($product) use ($id, &$productExists) {
        if ($product['id'] === $id) {
            $productExists = true;
            return false;
        }
        return true;
    });

    if (!$productExists) {
      return response()->json([
          'success' => false,
          'message' => 'Product not found.',
      ], 404);
    }

    $this->writeProductsJson(array_values($products));

    return response()->json([
        'success' => true,
        'message' => 'Product deleted successfully.',
    ]);
  }
}