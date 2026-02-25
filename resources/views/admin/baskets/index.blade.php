@extends('admin.layout')

@section('title', 'Gestion des Paniers')

@section('content')
<div class="flex justify-between items-center mb-6">
    <h1 class="text-2xl font-bold text-gray-800">Gestion des Paniers</h1>
    <div class="flex space-x-4">
        <a href="{{ route('admin.baskets.create', ['type' => 'standard']) }}" class="bg-blue-600 text-white px-4 py-2 rounded-lg hover:bg-blue-700">
            <i class="fas fa-plus mr-2"></i>Nouveau Panier Standard
        </a>
        <a href="{{ route('admin.baskets.create', ['type' => 'complet']) }}" class="bg-green-600 text-white px-4 py-2 rounded-lg hover:bg-green-700">
            <i class="fas fa-plus mr-2"></i>Nouveau Panier Complet
        </a>
    </div>
</div>

<!-- Filtres -->
<div class="bg-white rounded-lg shadow p-6 mb-6">
    <form action="{{ route('admin.baskets.index') }}" method="GET" class="grid grid-cols-1 md:grid-cols-3 gap-4">
        <div>
            <label class="block text-sm font-medium text-gray-700 mb-2">Recherche</label>
            <input type="text" name="search" value="{{ request('search') }}" placeholder="Nom du panier..." 
                   class="w-full border border-gray-300 rounded-lg px-3 py-2 focus:outline-none focus:ring-2 focus:ring-blue-500">
        </div>
        <div>
            <label class="block text-sm font-medium text-gray-700 mb-2">Type</label>
            <select name="type" class="w-full border border-gray-300 rounded-lg px-3 py-2 focus:outline-none focus:ring-2 focus:ring-blue-500">
                <option value="">Tous les types</option>
                <option value="standard" {{ request('type') == 'standard' ? 'selected' : '' }}>Panier Standard</option>
                <option value="complet" {{ request('type') == 'complet' ? 'selected' : '' }}>Panier Complet</option>
            </select>
        </div>
        <div class="flex items-end">
            <button type="submit" class="bg-gray-600 text-white px-4 py-2 rounded-lg hover:bg-gray-700 w-full">
                <i class="fas fa-search mr-2"></i>Filtrer
            </button>
        </div>
    </form>
</div>

<!-- Tableau des paniers -->
<div class="bg-white rounded-lg shadow overflow-hidden">
    <div class="overflow-x-auto">
        <table class="min-w-full">
            <thead class="bg-gray-50">
                <tr>
                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Image</th>
                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Nom</th>
                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Type</th>
                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Produits inclus</th>
                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Prix</th>
                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Actions</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-200">
                @forelse($baskets as $basket)
                <tr>
                    <td class="px-6 py-4 whitespace-nowrap">
                        @if($basket->illustration)
                            <img src="/uploads/{{ $basket->illustration }}" 
                                alt="{{ $basket->name }}" 
                                class="w-12 h-12 object-cover rounded">
                        @else
                            <div class="w-12 h-12 bg-gray-200 rounded flex items-center justify-center">
                                <i class="fas fa-shopping-basket text-gray-400"></i>
                            </div>
                        @endif
                    </td>
                    <td class="px-6 py-4 whitespace-nowrap">
                        <div>
                            <div class="font-medium text-gray-900">{{ $basket->name }}</div>
                            <div class="text-sm text-gray-500">{{ Str::limit($basket->subtitle, 50) }}</div>
                        </div>
                    </td>
                    <td class="px-6 py-4 whitespace-nowrap">
                        <span class="px-2 py-1 text-xs rounded-full 
                            {{ $basket->category->name == 'PANIER_STANDARD' ? 'bg-blue-100 text-blue-800' : 'bg-green-100 text-green-800' }}">
                            {{ $basket->category->name == 'PANIER_STANDARD' ? 'Standard' : 'Complet' }}
                        </span>
                    </td>
                    <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">
                        {{ $basket->includedProducts->count() }} produits
                    </td>
                    <td class="px-6 py-4 whitespace-nowrap text-sm font-medium text-gray-900">
                        {{ number_format($basket->price, 0, ',', ' ') }} FCFA
                    </td>
                    <td class="px-6 py-4 whitespace-nowrap text-sm font-medium">
                        <div class="flex space-x-2">
                            <a href="{{ route('admin.baskets.edit', $basket) }}" 
                               class="text-blue-600 hover:text-blue-900" title="Modifier">
                                <i class="fas fa-edit"></i>
                            </a>
                            <button onclick="showBasketDetails({{ $basket->id }})"
                               class="text-purple-600 hover:text-purple-900" title="Voir composition">
                                <i class="fas fa-eye"></i>
                            </button>
                            <form action="{{ route('admin.baskets.destroy', $basket) }}" 
                                  method="POST" 
                                  onsubmit="return confirmDelete('Supprimer ce panier ?')">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="text-red-600 hover:text-red-900" title="Supprimer">
                                    <i class="fas fa-trash"></i>
                                </button>
                            </form>
                        </div>
                    </td>
                </tr>
                @empty
                <tr>
                    <td colspan="6" class="px-6 py-4 text-center text-gray-500">
                        Aucun panier trouvé
                    </td>
                </tr>
                @endforelse
            </tbody>
        </table>
    </div>
    
    @if($baskets->hasPages())
    <div class="px-6 py-4 border-t bg-gray-50">
        {{ $baskets->links() }}
    </div>
    @endif
</div>

<!-- Modal pour afficher la composition -->
<div id="basketDetailsModal" class="fixed inset-0 bg-gray-600 bg-opacity-50 hidden overflow-y-auto h-full w-full z-50">
    <div class="relative top-20 mx-auto p-5 border w-11/12 md:w-2/3 lg:w-1/2 shadow-lg rounded-md bg-white">
        <div class="flex justify-between items-center mb-4">
            <h3 class="text-lg font-medium text-gray-900">Composition du panier</h3>
            <button onclick="closeModal()" class="text-gray-400 hover:text-gray-500">
                <i class="fas fa-times"></i>
            </button>
        </div>
        <div id="basketDetailsContent">
            <!-- Les détails seront chargés ici -->
        </div>
    </div>
</div>

<script>
function showBasketDetails(basketId) {
    fetch(`/admin/baskets/${basketId}/composition`)
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                const basket = data.basket;
                const composition = data.composition;
                
                let html = `
                    <div class="mb-4">
                        <h4 class="font-semibold text-lg mb-2">${basket.name}</h4>
                        <p class="text-gray-600 mb-4">Prix: ${parseInt(basket.price).toLocaleString()} FCFA</p>
                    </div>
                    <div class="mb-4">
                        <h5 class="font-medium text-gray-700 mb-2">Produits inclus (${composition.length}):</h5>
                        <div class="space-y-2 max-h-96 overflow-y-auto">
                `;
                
                if (composition.length > 0) {
                    composition.forEach(item => {
                        html += `
                            <div class="flex items-center justify-between p-3 bg-gray-50 rounded">
                                <div class="flex items-center">
                                    <img src="/uploads/${item.illustration || 'default.png'}" 
                                         alt="${item.name}"
                                         class="w-10 h-10 object-cover rounded mr-3">
                                    <div>
                                        <div class="font-medium">${item.name}</div>
                                        <div class="text-sm text-gray-500">Quantité: ${item.quantity}</div>
                                    </div>
                                </div>
                                <div class="text-right">
                                    <div class="font-medium">${parseInt(item.price).toLocaleString()} FCFA</div>
                                    <div class="text-sm text-gray-500">Sous-total: ${parseInt(item.subtotal).toLocaleString()} FCFA</div>
                                </div>
                            </div>
                        `;
                    });
                } else {
                    html += `<p class="text-gray-500 text-center py-4">Aucun produit dans ce panier</p>`;
                }
                
                html += `
                        </div>
                    </div>
                    <div class="border-t pt-4">
                        <div class="flex justify-between items-center">
                            <span class="font-semibold">Total calculé:</span>
                            <span class="font-bold text-lg">${parseInt(data.summary.calculated_total).toLocaleString()} FCFA</span>
                        </div>
                        <div class="flex justify-between items-center mt-2">
                            <span class="font-semibold">Économies:</span>
                            <span class="font-bold text-green-600">${parseInt(data.summary.savings).toLocaleString()} FCFA</span>
                        </div>
                    </div>
                `;
                
                document.getElementById('basketDetailsContent').innerHTML = html;
                document.getElementById('basketDetailsModal').classList.remove('hidden');
            }
        })
        .catch(error => {
            console.error('Error:', error);
            alert('Erreur lors du chargement de la composition');
        });
}

function closeModal() {
    document.getElementById('basketDetailsModal').classList.add('hidden');
}

window.onclick = function(event) {
    const modal = document.getElementById('basketDetailsModal');
    if (event.target == modal) {
        closeModal();
    }
}
</script>
@endsection