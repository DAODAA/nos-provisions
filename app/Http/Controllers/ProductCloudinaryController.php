<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Http\Controllers\Controller;
use CloudinaryLabs\CloudinaryLaravel\Facades\Cloudinary;


class ProductCloudinaryController extends Controller
{
    public function store(Request $request)
    {
        $request->validate([
            'image' => 'required|image|max:2048',
        ]);

        // dd(
        //     env('CLOUDINARY_URL'),
        //     config('cloudinary.cloud_url'),
        //     config('cloudinary')
        // );

        try {
            $result = $request->file('image')->storeOnCloudinary('products');

            return response()->json([
                'message' => '✅ Image enregistrée avec succès',
                'url'     => $result->getSecurePath(), // Récupère l'URL HTTPS
                'fileId'  => $result->getPublicId(),   // L'identifiant unique sur Cloudinary
                'name'    => $result->getOriginalFileName(),
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'error'   => '❌ Upload échoué',
                'details' => $e->getMessage(),
            ], 500);
        }
    }

    public function show()
    {

        return view('admin.products.cloudinary');
    }
}
