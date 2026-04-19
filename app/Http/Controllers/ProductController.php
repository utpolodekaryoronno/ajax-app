<?php

namespace App\Http\Controllers;

use App\Models\Product;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;
use Yajra\DataTables\Facades\DataTables;

class ProductController extends Controller
{
    // ============================================================
    // DataTable এর জন্য data পাঠাবে
    // ============================================================
    public function index(Request $request)
    {
        if ($request->ajax()) {
            $products = Product::latest()->get();

            return DataTables::of($products)
                ->addIndexColumn()
                ->addColumn('image_preview', function ($product) {
                    if ($product->image) {
                        return '<img src="' . asset('storage/' . $product->image) . '"
                                    width="50" height="50"
                                    class="rounded object-fit-cover">';
                    }
                    return '<span class="badge bg-secondary">No Image</span>';
                })
                ->addColumn('action', function ($product) {

                    $viewUrl   = route('products.show', $product->id);
                    $editData  = 'data-id="'          . $product->id . '"
                                data-name="'        . e($product->name) . '"
                                data-description="' . e($product->description) . '"
                                data-price="'       . $product->price . '"
                                data-image="'       . ($product->image ? asset('storage/' . $product->image) : '') . '"';

                    $deleteUrl = route('products.destroy', $product->id);

                    return '
                    <div class="dropdown">
                        <button class="btn btn-sm btn-secondary dropdown-toggle" type="button"
                            data-bs-toggle="dropdown" aria-expanded="false">
                            Action
                        </button>
                        <ul class="dropdown-menu">
                            <li>
                                <button class="dropdown-item btn-view"
                                    data-url="' . $viewUrl . '">
                                    <i class="fas fa-eye me-2 text-info"></i>View
                                </button>
                            </li>
                            <li>
                                <button class="dropdown-item btn-edit" ' . $editData . '>
                                    <i class="fas fa-edit me-2 text-warning"></i>Edit
                                </button>
                            </li>
                            <li><hr class="dropdown-divider"></li>
                            <li>
                                <button class="dropdown-item btn-delete"
                                    data-url="'          . $deleteUrl . '"
                                    data-title="আপনি কি নিশ্চিত?"
                                    data-text="এই পণ্যটি স্থায়ীভাবে মুছে যাবে!"
                                    data-confirm-text="হ্যাঁ, মুছুন!"
                                    data-cancel-text="বাতিল">
                                    <i class="fas fa-trash me-2 text-danger"></i>Delete
                                </button>
                            </li>
                        </ul>
                    </div>';
                })
                ->rawColumns(['image_preview', 'action'])
                ->make(true);
        }

        return view('products.index');
    }

    // ============================================================
    // নতুন product store করবে
    // ============================================================
    public function store(Request $request)
    {
        // ১. Validation চালাও — store এর জন্য image required
        $validationResult = $this->validateProduct($request, isUpdate: false);

        // ২. Validation fail হলে error response পাঠাও
        if ($validationResult !== true) {
            return $validationResult;
        }

        // ৩. Data prepare করো
        $data = $request->only(['name', 'description', 'price']);

        // ৪. Image upload করো
        if ($request->hasFile('image')) {
            $data['image'] = $this->uploadFile($request->file('image'));
        }

        // ৫. Database এ save করো
        $product = Product::create($data);

        return response()->json([
            'success' => true,
            'message' => 'পণ্য সফলভাবে যোগ করা হয়েছে!',
            'data'    => $product,
        ]);
    }

    // ============================================================
    // বিদ্যমান product update করবে
    // ============================================================
    public function update(Request $request, Product $product)
    {
        // ১. Validation চালাও — update এর জন্য image optional
        $validationResult = $this->validateProduct($request, isUpdate: true);

        // ২. Validation fail হলে error response পাঠাও
        if ($validationResult !== true) {
            return $validationResult;
        }

        // ৩. Data prepare করো
        $data = $request->only(['name', 'description', 'price']);

        // ৪. নতুন image আসলে পুরনোটা মুছে নতুনটা রাখো
        if ($request->hasFile('image')) {
            $this->deleteFile($product->image);
            $data['image'] = $this->uploadFile($request->file('image'));
        }

        // ৫. Database আপডেট করো
        $product->update($data);

        return response()->json([
            'success' => true,
            'message' => 'পণ্য সফলভাবে আপডেট করা হয়েছে!',
            'data'    => $product->fresh(),
        ]);
    }


    // ============================================================
    // Product show করবে
    // ============================================================
    public function show(Product $product)
    {
        return response()->json([
            'success' => true,
            'data'    => $product,
        ]);
    }

    // ============================================================
    // Product delete করবে
    // ============================================================
    public function destroy(Product $product)
    {
        $this->deleteFile($product->image);
        $product->delete();

        return response()->json([
            'success' => true,
            'message' => 'পণ্য সফলভাবে মুছে ফেলা হয়েছে!',
        ]);
    }

    // ============================================================
    //
    //   CUSTOM VALIDATION METHOD
    //   — store ও update উভয়ের জন্য একই method ব্যবহার হবে
    //   — isUpdate: true হলে image optional হয়ে যাবে
    //   — সফল হলে true, fail হলে JSON error response return করবে
    //
    // ============================================================
    private function validateProduct(Request $request, bool $isUpdate = false): true|\Illuminate\Http\JsonResponse
    {
        // -------------------------------------------------------
        // Validation Rules
        // -------------------------------------------------------
        $rules = [
            'name'        => 'required|string|max:255',
            'description' => 'nullable|string',
            'price'       => 'required|numeric|min:0',

            // Store এ image required, Update এ optional
            'image'       => ($isUpdate ? 'nullable' : 'required')
                             . '|image|mimes:jpeg,png,jpg,gif|max:2048',
        ];

        // -------------------------------------------------------
        // Custom Error Messages (বাংলায়)
        // -------------------------------------------------------
        $messages = [
            'name.required'   => 'পণ্যের নাম অবশ্যই দিতে হবে।',
            'name.max'        => 'পণ্যের নাম সর্বোচ্চ ২৫৫ অক্ষরের হতে হবে।',
            'price.required'  => 'মূল্য অবশ্যই দিতে হবে।',
            'price.numeric'   => 'মূল্য অবশ্যই সংখ্যা হতে হবে।',
            'price.min'       => 'মূল্য ০ এর কম হতে পারবে না।',
            'image.required'  => 'ছবি আপলোড করা আবশ্যক।',
            'image.image'     => 'আপলোড করা ফাইলটি ছবি হতে হবে।',
            'image.mimes'     => 'শুধুমাত্র jpeg, png, jpg, gif ফরম্যাট গ্রহণযোগ্য।',
            'image.max'       => 'ছবির সাইজ সর্বোচ্চ ২ MB হতে হবে।',
        ];

        // -------------------------------------------------------
        // Validator তৈরি করো এবং চালাও
        // -------------------------------------------------------
        $validator = Validator::make($request->all(), $rules, $messages);

        // -------------------------------------------------------
        // Validation fail হলে → প্রথম error টি JSON এ পাঠাও
        // -------------------------------------------------------
        if ($validator->fails()) {
            $errors     = $validator->errors()->toArray();

            // প্রথম field এর প্রথম error message নেওয়া হচ্ছে
            $firstError = array_values($errors)[0][0];

            return response()->json([
                'success' => false,
                'message' => $firstError,
                'errors'  => $errors,    // চাইলে সব errors ও পাঠানো হচ্ছে
            ], 422);
        }

        // -------------------------------------------------------
        // Validation pass হলে → true return করো
        // -------------------------------------------------------
        return true;
    }

    // ============================================================
    // File Upload Helper
    // ============================================================
    private function uploadFile($file, string $folder = 'products'): string
    {
        $filename = time() . '_' . $file->getClientOriginalName();
        return $file->storeAs($folder, $filename, 'public');
    }

    // ============================================================
    // File Delete Helper
    // ============================================================
    private function deleteFile(?string $path): void
    {
        if ($path && Storage::disk('public')->exists($path)) {
            Storage::disk('public')->delete($path);
        }
    }
}
