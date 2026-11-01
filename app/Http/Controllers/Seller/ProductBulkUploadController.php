<?php

namespace App\Http\Controllers\Seller;

use Illuminate\Http\Request;
use App\Models\Category;
use App\Models\Brand;
use Auth;
use App\Models\ProductsImport;
use PDF;
use Excel;
use Inertia\Inertia;

class ProductBulkUploadController extends Controller
{
    public function index()
    {
        if(Auth::user()->shop->verification_status){
            return Inertia::render('Seller/Products/Index', [
                'pageTitle' => translate('Bulk Products Upload'), 'mode' => 'bulk-upload',
                'products' => [], 'pagination' => ['links' => [], 'total' => 0], 'search' => '',
                'approvalEnabled' => false, 'createUrl' => route('seller.products.create'),
                'searchUrl' => route('seller.products'), 'routes' => [
                    'demoFile' => static_asset('download/product_bulk_demo.xlsx'),
                    'categoriesPdf' => route('seller.pdf.download_category'), 'brandsPdf' => route('seller.pdf.download_brand'),
                    'upload' => route('seller.bulk_product_upload'),
                ],
                'labels' => [
                    'products' => translate('Products'), 'bulkUpload' => translate('Bulk Products Upload'),
                    'downloadSkeleton' => translate('Download CSV'), 'downloadCategories' => translate('Download Category'),
                    'downloadBrands' => translate('Download Brand'), 'csv' => translate('CSV'),
                    'chooseFile' => translate('Choose File'), 'uploadCsv' => translate('Upload CSV'),
                    'uploadSteps' => [
                        translate('Download the skeleton file and fill it with data.'),
                        translate('You can download the example file to understand how the data must be filled.'),
                        translate('Once you have downloaded and filled the skeleton file, upload it in the form below and submit.'),
                        translate('After uploading products you need to edit them and set products images and choices.'),
                    ],
                    'referenceSteps' => [
                        translate('Category and Brand should be in numerical id.'),
                        translate('You can download the pdf to get Category and Brand id.'),
                    ],
                ],
            ]);
        }
        else{
            flash(translate('Your shop is not verified yet!'))->warning();
            return back();
        }
    }

    public function pdf_download_category()
    {
        $categories = Category::all();

        return PDF::loadView('backend.downloads.category',[
            'categories' => $categories,
        ], [], [])->download('category.pdf');
    }

    public function pdf_download_brand()
    {
        $brands = Brand::all();

        return PDF::loadView('backend.downloads.brand',[
            'brands' => $brands,
        ], [], [])->download('brands.pdf');
    }

    public function bulk_upload(Request $request)
    {
        if($request->hasFile('bulk_file')){
            $import = new ProductsImport;
            Excel::import($import, request()->file('bulk_file'));
        }
        
        return back();
    }

}
