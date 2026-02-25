<?php

namespace App\Http\Controllers;

use App\Services\ImageKitService;
use Illuminate\Http\Request;

class ProductImageController extends Controller
{
    public function store(Request $request, ImageKitService $imageKit)
    {
        $request->validate([
            'image' => 'required|image|max:2048',
        ]);

        $result = $imageKit->upload($request->file('image'));

        // return response()->json([
        //     'message' => '✅ Image enregistrée avec succès',
        //     'url' => $result['url'],
        //     'file_id' => $result['fileId'],
        // ]);

        try {
            $result = $imageKit->upload($request->file('image'));

            return response()->json([
                'message' => '✅ Image enregistrée avec succès',
                'url'     => $result['url'] ?? null,
                'fileId'  => $result['fileId'] ?? null,
                'name'    => $result['name'] ?? null,
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'error'   => '❌ Upload ImageKit échoué',
                'details' => $e->getMessage(),
            ], 500);
        }
    }

    public function show()
    {

        return view('admin.products.store');
    }
}
