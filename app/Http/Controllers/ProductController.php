<?php

namespace App\Http\Controllers;

use App\Exceptions\ProductHasTransactionsException;
use App\Http\Requests\StoreProductRequest;
use App\Http\Requests\UpdateProductRequest;
use App\Models\Product;
use App\Services\ProductService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ProductController extends Controller
{
    public function __construct(
        private readonly ProductService $productService,
    ) {}

    public function index(Request $request): View
    {
        $search = $request->query('search');
        $products = $this->productService->paginate(is_string($search) ? $search : null);

        return view('pages.products.index', [
            'products' => $products,
            'search' => is_string($search) ? $search : '',
        ]);
    }

    public function create(): View
    {
        return view('pages.products.create', [
            'generatedCode' => $this->productService->generateNextCode(),
        ]);
    }

    public function store(StoreProductRequest $request): RedirectResponse
    {
        $product = $this->productService->create(
            $request->validated(),
            $request->file('photo'),
        );

        return redirect()
            ->route('products.index')
            ->with('success', sprintf('Product "%s - %s" has been added.', $product->code, $product->name));
    }

    public function edit(Product $product): View
    {
        return view('pages.products.edit', [
            'product' => $product,
            'hasTransactions' => $this->productService->hasTransactions($product),
        ]);
    }

    public function update(UpdateProductRequest $request, Product $product): RedirectResponse
    {
        try {
            $this->productService->update(
                $product,
                $request->validated(),
                $request->file('photo'),
                $request->boolean('remove_photo'),
            );
        } catch (ProductHasTransactionsException $exception) {
            return back()
                ->withInput()
                ->with('error', $exception->getMessage());
        }

        return redirect()
            ->route('products.index')
            ->with('success', sprintf('Product "%s - %s" has been updated.', $product->code, $product->name));
    }

    public function destroy(Product $product): RedirectResponse
    {
        try {
            $code = $product->code;
            $this->productService->delete($product);
        } catch (ProductHasTransactionsException $exception) {
            return redirect()
                ->route('products.index')
                ->with('error', $exception->getMessage());
        }

        return redirect()
            ->route('products.index')
            ->with('success', sprintf('Product "%s" has been deleted.', $code));
    }
}
