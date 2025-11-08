<?php

namespace App\Http\Controllers;

use App\Models\Product;
use App\Models\Supplier; //tambahin ini, karena ada suppliers
use Maatwebsite\Excel\Facades\Excel;
use Illuminate\Http\Request;
use App\Exports\ProductsExport;
use Spatie\Browsershot\Browsershot;

class ProductController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index(Request $request)
    {
        //Membuat query builder baru untuk model Product
        // $query = Product::query();
        $query = Product::with('supplier');
        // Cek apakah ada parameter 'search' di request
        if ($request->has('search') && $request->search != '') {
            // Melakukan pencarian berdasarkan nama produk atau informasi
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('product_name', 'like', '%' . $search . '%')
                    ->orWhere('unit', 'like', '%' . $search . '%')
                    ->orWhere('type', 'like', '%' . $search . '%')
                    ->orWhere('information', 'like', '%' . $search . '%')
                    ->orWhere('producer', 'like', '%' . $search . '%');
            });
        }

        $sortBy = $request->get('sort_by', 'id');
        $sortOrder = $request->get('sort_order', 'asc');

        $allowedSorts = ['id', 'product_name', 'unit', 'type', 'information', 'qty', 'producer', 'supplier_id'];
        if (!in_array($sortBy, $allowedSorts)) {
            $sortBy = 'id';
        }

        $query->orderBy($sortBy, $sortOrder);

        $data = $query->paginate(2)->appends($request->query());
        return view("masterdata.product-master.index-product", compact('data'));
        // return $data;

        // // $data = Product::all();
        // $data = Product::paginate(2);
        // return view("masterdata.product-master.index-product", compact('data'));
        // //return view('layouts-percobaan.app');
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create()
    {
        $suppliers = Supplier::all();
        return view("masterdata.product-master.create-product", compact('suppliers')); //ganti jd suppliers, sebelumnya data
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        $validasi_data = $request->validate([
            'product_name' => 'required|string|max:255',
            'unit' => 'required|string|max:50',
            'type' => 'required|string|max:50',
            'information' => 'nullable|string',
            'qty' => 'required|integer',
            'producer' => 'required|string|max:255',
            'supplier_id' => 'required|exists:suppliers,id',
        ]);

        // Simpan data ke database
        try {
            Product::create($validasi_data);

            // kirim pesan sukses ke view via session
            return redirect()
                ->route('product-index')
                ->with('alert', 'Produk berhasil ditambahkan!');
        } catch (\Exception $e) {
            return back()->with('alert', 'Gagal menambahkan produk!');
        }
        // Product::create($validasi_data);

        // return redirect()->back()->with('success', 'Product created successfully!');
    }

    /**
     * Display the specified resource.
     */
    public function show(string $id)
    {
        // Ada 2 cara menampilkan detail produk
        // Pakai find atau findOrFail
        $product = Product::findOrFail($id);
        return view('masterdata.product-master.detail-product', compact('product'));

        // Cara kedua
        // $product = Product::find($id);
        // if (!$product) {
        //     return redirect()->route('product-index')->with('error', 'Product not found!');
        // }
        // return view('product-detail', compact('product'));
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(string $id)
    {
        $product = Product::findOrFail($id);
        $suppliers = Supplier::all();
        return view('masterdata.product-master.edit-product', compact('product', 'suppliers'));
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, string $id)
    {
        $request->validate([
            'product_name' => 'required|string|max:255',
            'unit' => 'required|string|max:255',
            'type' => 'required|string|max:255',
            'information' => 'nullable|string',
            'qty' => 'required|integer|min:1',
            'producer' => 'required|string|max:255',
        ]);

        try {
            $product = Product::findOrFail($id);
            $product->update($request->all());

            return redirect()
                ->route('product-index')
                ->with('alert', 'Produk berhasil diperbarui!');
        } catch (\Exception $e) {
            return back()->with('alert', 'Gagal memperbarui produk!');
        }

        // $product = Product::findOrFail($id);
        // $product->update([
        //     'product_name' => $request->product_name,
        //     'unit' => $request->unit,
        //     'type' => $request->type,
        //     'information' => $request->information,
        //     'qty' => $request->qty,
        //     'producer' => $request->producer,
        // ]);

        // return redirect()->back()->with('success', 'Product updated successfully!');
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(string $id)
    {
        $deleted = Product::where('type', 'Makanan')->delete();
        if ($deleted) {
            return redirect()->back()->with('success', "$deleted products with type 'Makanan' deleted successfully!");
        }
        // $product = Product::find($id);
        // if ($product){
        //     $product->delete();
        //     return redirect()->back()->with('success', 'Product deleted successfully!');
        // }
        // return redirect()->back()->with('error', 'Product not found!');

    }

    public function exportExcel()
    {
        return Excel::download(new ProductsExport, 'products.xlsx');
    }

    public function exportPdf()
    {
        $products = Product::all();

        $firstDate = Product::min('created_at');
        $lastDate = Product::max('created_at');

        $periode = "Periode: " . date('d M Y', strtotime($firstDate)) . " s/d " . date('d M Y', strtotime($lastDate));

        $html = view('exports.product-pdf', compact('products', 'periode'))->render();

        $pdfPath = public_path('exports/products.pdf');
        Browsershot::html($html)
            ->format('A4')
            ->margins(10, 10, 10, 10)
            ->save($pdfPath);

        return response()->download($pdfPath);
    }

    public function exportJpg()
    {
        $products = Product::all();

        $firstDate = Product::min('created_at');
        $lastDate = Product::max('created_at');

        $periode = "Periode: " . date('d M Y', strtotime($firstDate)) . " s/d " . date('d M Y', strtotime($lastDate));

        $html = view('exports.product-pdf', compact('products', 'periode'))->render();

        $jpgPath = public_path('exports/products.jpg');
        Browsershot::html($html)
            ->windowSize(1200, 1600)
            ->save($jpgPath);

        return response()->download($jpgPath);
    }

}
