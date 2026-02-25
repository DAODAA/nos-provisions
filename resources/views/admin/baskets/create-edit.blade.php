@extends('admin.layout')

@section('title', $isEdit ? 'Modifier le panier' : 'Nouveau Panier')

@section('content')
<div class="max-w-6xl mx-auto">
    <div class="flex justify-between items-center mb-6">
        <h1 class="text-2xl font-bold text-gray-800">
            {{ $isEdit ? 'Modifier le panier' : 'Créer un nouveau panier ' . ($type == 'standard' ? 'Standard' : 'Complet') }}
        </h1>
        <a href="{{ route('admin.baskets.index') }}" class="bg-gray-600 text-white px-4 py-2 rounded-lg hover:bg-gray-700">
            <i class="fas fa-arrow-left mr-2"></i>Retour à la liste
        </a>
    </div>

    <div class="bg-white rounded-lg shadow p-6">
        <form action="{{ $isEdit ? route('admin.baskets.update', $basket) : route('admin.baskets.store') }}" method="POST" enctype="multipart/form-data" id="basketForm">
            @csrf
            @if($isEdit)
                @method('PUT')
            @endif

            <div class="grid grid-cols-1 md:grid-cols-2 gap-6 mb-6">
                <!-- Informations de base -->
                <div class="md:col-span-2">
                    <h2 class="text-lg font-semibold mb-4 text-gray-800">Informations du panier</h2>
                </div>

                <!-- Nom du panier -->
                <div>
                    <label for="name" class="block text-sm font-medium text-gray-700 mb-2">Nom du panier *</label>
                    <input type="text" name="name" id="name" value="{{ old('name', $basket->name ?? '') }}"
                           class="w-full border border-gray-300 rounded-lg px-3 py-2 focus:outline-none focus:ring-2 focus:ring-blue-500"
                           required>
                </div>

                <!-- Sous-titre -->
                <div>
                    <label for="subtitle" class="block text-sm font-medium text-gray-700 mb-2">Sous-titre *</label>
                    <input type="text" name="subtitle" id="subtitle" value="{{ old('subtitle', $basket->subtitle ?? '') }}"
                           class="w-full border border-gray-300 rounded-lg px-3 py-2 focus:outline-none focus:ring-2 focus:ring-blue-500"
                           required>
                </div>

                <!-- Prix -->
                <div>
                    <label for="price" class="block text-sm font-medium text-gray-700 mb-2">Prix (FCFA) *</label>
                    <input type="number" name="price" id="price" value="{{ old('price', $basket->price ?? '') }}" min="0"
                           class="w-full border border-gray-300 rounded-lg px-3 py-2 focus:outline-none focus:ring-2 focus:ring-blue-500"
                           required>
                </div>

                <!-- Poids -->
                <div>
                    <label for="weight_kg" class="block text-sm font-medium text-gray-700 mb-2">Poids (kg)</label>
                    <input type="number" name="weight_kg" id="weight_kg" value="{{ old('weight_kg', $basket->weight_kg ?? 1) }}" min="0" step="0.1"
                           class="w-full border border-gray-300 rounded-lg px-3 py-2 focus:outline-none focus:ring-2 focus:ring-blue-500">
                </div>

                <!-- Type de panier (caché) -->
                <input type="hidden" name="category_id" value="{{ $category->id }}">

                <!-- Image du panier -->
                <div class="md:col-span-2">
                    <label for="illustration" class="block text-sm font-medium text-gray-700 mb-2">
                        {{ $isEdit ? 'Image du panier' : 'Image du panier *' }}
                    </label>
                    @if($isEdit && $basket->illustration)
                        <div class="mb-2">
                            <img src="/uploads/{{ $basket->illustration }}" 
                                 alt="{{ $basket->name }}" 
                                 class="w-32 h-32 object-cover rounded-lg border border-gray-300">
                            <p class="text-sm text-gray-500 mt-1">Image actuelle</p>
                        </div>
                    @endif
                    <input type="file" name="illustration" id="illustration" accept="image/*"
                           class="w-full border border-gray-300 rounded-lg px-3 py-2 focus:outline-none focus:ring-2 focus:ring-blue-500"
                           {{ $isEdit ? '' : 'required' }}>
                    <p class="text-sm text-gray-500 mt-1">Formats acceptés: JPEG, PNG, JPG, GIF. Taille max: 2MB</p>
                </div>

                <!-- Description -->
                <div class="md:col-span-2">
                    <label for="description" class="block text-sm font-medium text-gray-700 mb-2">Description *</label>
                    <textarea name="description" id="description" rows="4"
                              class="w-full border border-gray-300 rounded-lg px-3 py-2 focus:outline-none focus:ring-2 focus:ring-blue-500"
                              required>{{ old('description', $basket->description ?? '') }}</textarea>
                </div>
            </div>

            <!-- Section produits inclus -->
            <div class="mb-6">
                <div class="flex justify-between items-center mb-4">
                    <h2 class="text-lg font-semibold text-gray-800">Produits inclus dans le panier</h2>
                    <button type="button" onclick="addProductRow()" class="bg-blue-600 text-white px-4 py-2 rounded-lg hover:bg-blue-700">
                        <i class="fas fa-plus mr-2"></i>Ajouter un produit
                    </button>
                </div>

                <div id="products-container" class="space-y-4">
                    @if($isEdit && $basket->includedProducts->count() > 0)
                        @foreach($basket->includedProducts as $index => $product)
                            <div class="product-row bg-gray-50 p-4 rounded-lg">
                                <div class="grid grid-cols-1 md:grid-cols-4 gap-4">
                                    <div>
                                        <label class="block text-sm font-medium text-gray-700 mb-2">Produit</label>
                                        <select name="products[{{ $index }}][product_id]" class="product-select w-full border border-gray-300 rounded-lg px-3 py-2"
                                                onchange="updateProductPrice(this)" required>
                                            <option value="">Sélectionnez un produit</option>
                                            @foreach($products as $prod)
                                                <option value="{{ $prod->id }}" 
                                                    data-price="{{ $prod->price }}"
                                                    {{ $product->id == $prod->id ? 'selected' : '' }}>
                                                    {{ $prod->name }} - {{ number_format($prod->price, 0, ',', ' ') }} FCFA
                                                </option>
                                            @endforeach
                                        </select>
                                    </div>
                                    <div>
                                        <label class="block text-sm font-medium text-gray-700 mb-2">Quantité</label>
                                        <input type="number" name="products[{{ $index }}][quantity]" min="1" value="{{ $product->pivot->quantity }}"
                                               class="quantity-input w-full border border-gray-300 rounded-lg px-3 py-2"
                                               oninput="updateTotal()" required>
                                    </div>
                                    <div>
                                        <label class="block text-sm font-medium text-gray-700 mb-2">Poids (kg) optionnel</label>
                                        <input type="number" name="products[{{ $index }}][weight_kg]" min="0" step="0.1"
                                               value="{{ $product->pivot->weight_kg }}"
                                               class="w-full border border-gray-300 rounded-lg px-3 py-2">
                                    </div>
                                    <div class="flex items-end">
                                        <button type="button" onclick="removeProductRow(this)" class="bg-red-600 text-white px-4 py-2 rounded-lg hover:bg-red-700 w-full">
                                            <i class="fas fa-trash"></i> Supprimer
                                        </button>
                                    </div>
                                </div>
                                <div class="mt-2 product-price-info text-sm text-gray-600">
                                    Prix unitaire: <span class="unit-price">{{ number_format($product->price, 0, ',', ' ') }}</span> FCFA | 
                                    Sous-total: <span class="subtotal">{{ number_format($product->price * $product->pivot->quantity, 0, ',', ' ') }}</span> FCFA
                                </div>
                            </div>
                        @endforeach
                    @endif
                </div>

                <!-- Total du panier -->
                <div class="mt-6 pt-6 border-t">
                    <div class="flex justify-between items-center">
                        <span class="font-semibold text-lg">Total calculé:</span>
                        <span id="calculated-total" class="font-bold text-xl text-green-600">
                            @if($isEdit)
                                {{ number_format(collect($basket->includedProducts)->sum(function($p) { return $p->price * $p->pivot->quantity; }), 0, ',', ' ') }}
                            @else
                                0
                            @endif
                             FCFA
                        </span>
                    </div>
                    <p class="text-sm text-gray-500 mt-1">Ce total est calculé automatiquement à partir des produits inclus</p>
                </div>
            </div>

            <!-- Boutons d'action -->
            <div class="flex justify-end space-x-4 mt-8 pt-6 border-t border-gray-200">
                <a href="{{ route('admin.baskets.index') }}" 
                   class="bg-gray-500 text-white px-6 py-2 rounded-lg hover:bg-gray-600">
                    Annuler
                </a>
                <button type="submit" 
                        class="bg-green-600 text-white px-6 py-2 rounded-lg hover:bg-green-700 flex items-center">
                    <i class="fas fa-shopping-basket mr-2"></i>
                    {{ $isEdit ? 'Mettre à jour' : 'Créer le panier' }}
                </button>
            </div>
        </form>
    </div>
</div>

<!-- Template pour une ligne de produit -->
<template id="product-row-template">
    <div class="product-row bg-gray-50 p-4 rounded-lg">
        <div class="grid grid-cols-1 md:grid-cols-4 gap-4">
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-2">Produit</label>
                <select name="products[][product_id]" class="product-select w-full border border-gray-300 rounded-lg px-3 py-2"
                        onchange="updateProductPrice(this)" required>
                    <option value="">Sélectionnez un produit</option>
                    @foreach($products as $product)
                        <option value="{{ $product->id }}" data-price="{{ $product->price }}">
                            {{ $product->name }} - {{ number_format($product->price, 0, ',', ' ') }} FCFA
                        </option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-2">Quantité</label>
                <input type="number" name="products[][quantity]" min="1" value="1"
                       class="quantity-input w-full border border-gray-300 rounded-lg px-3 py-2"
                       oninput="updateTotal()" required>
            </div>
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-2">Poids (kg) optionnel</label>
                <input type="number" name="products[][weight_kg]" min="0" step="0.1"
                       class="w-full border border-gray-300 rounded-lg px-3 py-2">
            </div>
            <div class="flex items-end">
                <button type="button" onclick="removeProductRow(this)" class="bg-red-600 text-white px-4 py-2 rounded-lg hover:bg-red-700 w-full">
                    <i class="fas fa-trash"></i> Supprimer
                </button>
            </div>
        </div>
        <div class="mt-2 product-price-info text-sm text-gray-600 hidden">
            Prix unitaire: <span class="unit-price"></span> FCFA | 
            Sous-total: <span class="subtotal"></span> FCFA
        </div>
    </div>
</template>

<script>
let productRowIndex = {{ $isEdit && $basket->includedProducts->count() > 0 ? $basket->includedProducts->count() : 0 }};

function addProductRow() {
    const template = document.getElementById('product-row-template');
    const clone = template.content.cloneNode(true);
    
    // Remplacer les noms des champs avec l'index actuel
    const productSelect = clone.querySelector('.product-select');
    const quantityInput = clone.querySelector('.quantity-input');
    const weightInput = clone.querySelector('input[name="products[][weight_kg]"]');
    
    productSelect.name = `products[${productRowIndex}][product_id]`;
    quantityInput.name = `products[${productRowIndex}][quantity]`;
    weightInput.name = `products[${productRowIndex}][weight_kg]`;
    
    document.getElementById('products-container').appendChild(clone);
    productRowIndex++;
    updateTotal();
}

function removeProductRow(button) {
    button.closest('.product-row').remove();
    updateTotal();
}

function updateProductPrice(select) {
    const row = select.closest('.product-row');
    const priceInfo = row.querySelector('.product-price-info');
    const unitPriceSpan = row.querySelector('.unit-price');
    const subtotalSpan = row.querySelector('.subtotal');
    const quantityInput = row.querySelector('.quantity-input');
    
    const selectedOption = select.options[select.selectedIndex];
    const price = selectedOption.dataset.price || 0;
    const quantity = parseInt(quantityInput.value) || 1;
    
    if (price > 0) {
        unitPriceSpan.textContent = parseInt(price).toLocaleString();
        subtotalSpan.textContent = (price * quantity).toLocaleString();
        priceInfo.classList.remove('hidden');
    } else {
        priceInfo.classList.add('hidden');
    }
    
    updateTotal();
}

function updateTotal() {
    let total = 0;
    
    document.querySelectorAll('.product-row').forEach(row => {
        const select = row.querySelector('.product-select');
        const quantityInput = row.querySelector('.quantity-input');
        
        if (select && select.value) {
            const price = parseInt(select.options[select.selectedIndex].dataset.price) || 0;
            const quantity = parseInt(quantityInput.value) || 1;
            total += price * quantity;
        }
    });
    
    document.getElementById('calculated-total').textContent = total.toLocaleString() + ' FCFA';
    document.getElementById('price').value = total;
}

// Initialisation
document.addEventListener('DOMContentLoaded', function() {
    // Mettre à jour les prix pour les produits existants
    document.querySelectorAll('.product-select').forEach(select => {
        if (select.value) {
            updateProductPrice(select);
        }
    });
    
    // Ajouter une ligne vide si aucune ligne n'existe
    if (document.querySelectorAll('.product-row').length === 0) {
        addProductRow();
    }
    
    // Mettre à jour le total lors des changements
    document.getElementById('products-container').addEventListener('change', updateTotal);
    document.getElementById('products-container').addEventListener('input', updateTotal);
    
    // Validation du formulaire
    document.getElementById('basketForm').addEventListener('submit', function(e) {
        const productRows = document.querySelectorAll('.product-row');
        let hasProducts = false;
        
        productRows.forEach(row => {
            const select = row.querySelector('.product-select');
            if (select && select.value) {
                hasProducts = true;
            }
        });
        
        if (!hasProducts) {
            e.preventDefault();
            alert('Veuillez ajouter au moins un produit au panier.');
            return;
        }
        
        const price = document.getElementById('price').value;
        if (price < 0) {
            e.preventDefault();
            alert('Le prix ne peut pas être négatif.');
        }
    });
});

// Aperçu de l'image
document.getElementById('illustration').addEventListener('change', function(e) {
    const preview = document.createElement('img');
    preview.id = 'image-preview';
    preview.className = 'w-32 h-32 object-cover rounded-lg border border-gray-300 mt-2';
    
    if (this.files && this.files[0]) {
        const reader = new FileReader();
        
        reader.onload = function(e) {
            const existingPreview = document.getElementById('image-preview');
            if (existingPreview) {
                existingPreview.remove();
            }
            
            preview.src = e.target.result;
            document.getElementById('illustration').parentNode.appendChild(preview);
        }
        
        reader.readAsDataURL(this.files[0]);
    }
});
</script>
@endsection