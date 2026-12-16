{{-- Rejestr Produktów Leczniczych: stan ostatniej synchronizacji z „Synchronizuj teraz” ($canManage), wyszukiwarka (`q` —
nazwa, substancja, ATC, GTIN) i filtr stanu (`state`), tabela stronicowana. $sync: ?DictionarySyncState, $products:
LengthAwarePaginator<MedicinalProduct> (z `packages_count` — aktywne opakowania), $activeCount, $search, $state. --}}
@include('polygon::panel.dictionaries._sync-status', ['sync' => $sync, 'action' => $canManage ? route('polygon.dictionaries.medicinal-products.sync') : null])

<form class="pg-panel__filters" method="GET" role="search">
    <div class="pg-text-field">
        <input class="pg-text-field__input" id="medicines-search" type="search" name="q" value="{{ $search }}" maxlength="100" placeholder=" ">
        <label class="pg-text-field__label" for="medicines-search">{{ text('polygon::medicinal_products.search') }}</label>
    </div>
    <div class="pg-text-field pg-panel__filter-field">
        <select class="pg-text-field__input" id="medicines-state" name="state">
            <option value="">{{ text('polygon::panel.dictionaries.all') }}</option>
            <option value="{{ \Simplysmart\Polygon\Queries\Dictionaries\MedicinalProductList::ACTIVE }}" @selected($state === \Simplysmart\Polygon\Queries\Dictionaries\MedicinalProductList::ACTIVE)>{{ text('polygon::medicinal_products.active') }}</option>
            <option value="{{ \Simplysmart\Polygon\Queries\Dictionaries\MedicinalProductList::WITHDRAWN }}" @selected($state === \Simplysmart\Polygon\Queries\Dictionaries\MedicinalProductList::WITHDRAWN)>{{ text('polygon::medicinal_products.withdrawn') }}</option>
        </select>
        <label class="pg-text-field__label" for="medicines-state">{{ text('polygon::panel.dictionaries.state') }}</label>
    </div>
    <button class="pg-button pg-button--tonal" type="submit">{{ text('polygon::panel.dictionaries.search_action') }}</button>
</form>
<p class="pg-panel__count pg-body-medium" role="status">{{ text('polygon::medicinal_products.count', ['count' => local_number($products->total()), 'active' => local_number($activeCount)]) }}</p>

<div class="pg-table-wrap" tabindex="0" role="region" aria-label="{{ text('polygon::panel.dictionaries.tabs.medicinal-products') }}">
    <table class="pg-table">
        <thead>
            <tr>
                <th scope="col">{{ text('polygon::medicinal_products.name') }}</th>
                <th scope="col">{{ text('polygon::medicinal_products.common_name') }}</th>
                <th scope="col">{{ text('polygon::medicinal_products.strength_form') }}</th>
                <th scope="col">{{ text('polygon::medicinal_products.atc') }}</th>
                <th scope="col">{{ text('polygon::medicinal_products.holder') }}</th>
                <th scope="col">{{ text('polygon::medicinal_products.authorisation') }}</th>
                <th scope="col">{{ text('polygon::medicinal_products.packages') }}</th>
                <th scope="col">{{ text('polygon::panel.dictionaries.state') }}</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($products as $product)
                <tr>
                    <th scope="row">{{ $product->name }}</th>
                    <td>{{ $product->common_name }}</td>
                    <td>{{ collect([$product->strength, $product->form])->filter()->implode(', ') }}</td>
                    <td>@if ($product->atc_codes !== null)<code>{{ $product->atc_codes }}</code>@endif</td>
                    <td>{{ $product->marketing_authorisation_holder }}</td>
                    <td>{{ collect([$product->authorisation_number, $product->authorisation_validity])->filter()->implode(' · ') }}</td>
                    <td>{{ $product->packages->pluck(\Simplysmart\Polygon\Database\ColumnNames::NAME)->implode(', ') }}</td>
                    <td><span @class(['pg-badge', 'pg-badge--success' => $product->is_active])>{{ $product->is_active ? text('polygon::medicinal_products.active') : text('polygon::medicinal_products.withdrawn') }}</span></td>
                </tr>
            @empty
                <tr><td colspan="8">{{ text('polygon::medicinal_products.empty') }}</td></tr>
            @endforelse
        </tbody>
    </table>
</div>
@include('polygon::panel.pager', ['paginator' => $products])
