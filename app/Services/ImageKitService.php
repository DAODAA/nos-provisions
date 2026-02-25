<?php

namespace App\Services;

use ImageKit\ImageKit;
use Exception;

class ImageKitService
{
    protected ImageKit $imageKit;

    public function __construct()
    {
        $this->imageKit = new ImageKit(
            config('services.imagekit.public_key'),
            config('services.imagekit.private_key'),
            config('services.imagekit.url_endpoint'),
        );
    }

    /**
     * Upload d'une image vers ImageKit
     */
    public function upload($file, string $folder = '/', ?string $fileName = null)
    {
        $fileName ??= uniqid('img_');

        try {
            $response = $this->imageKit->upload([
                'file'     => fopen($file->getRealPath(), 'r'),
                'fileName' => $fileName,
                'folder'   => $folder,
            ]);

            // ✅ CONVERSION SÛRE
            // return json_decode(json_encode($response), true);
            return (array) $response->result;
        } catch (Exception $e) {
            throw new Exception(
                'Erreur upload ImageKit : ' . $e->getMessage()
            );
        }
    }
}
