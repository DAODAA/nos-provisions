@extends('admin.layout')
@section('title', 'Stocker Image')

@section('content')
    <div class="max-w-4xl mx-auto">
        <div class="flex justify-between items-center mb-6">
            <h1 class="text-2xl font-bold text-gray-800">Upload Cloudinary</h1>
            <a href="{{ route('admin.products.index') }}"
                class="bg-gray-600 text-white px-4 py-2 rounded-lg hover:bg-gray-700">
                <i class="fas fa-arrow-left mr-2"></i>Retour à la liste
            </a>
        </div>
        <div class="bg-white rounded-lg shadow p-6">
            <form action="{{ route('upload-cloud-image') }}" method="POST" enctype="multipart/form-data">
                @csrf
                <input type="file" name="image" class="mb-4">
                <button type="submit"
                    class="bg-blue-600 text-white px-6 py-2 rounded-lg hover:bg-blue-700 transition duration-200 flex items-center">
                    <i class="fas fa-save mr-2"></i>Envoyer
                </button>
            </form>

            </form>
        </div>
    </div>
@endsection
