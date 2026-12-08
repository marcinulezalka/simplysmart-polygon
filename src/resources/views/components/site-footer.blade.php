{{-- Stopka publicznych stron Polygon (strona startowa i dokumenty prawne — prelaunch/partials/footer, artykuły —
articles/layout): mapa strony w kolumnach (prawa autorskie z lewej, Polygon, kategorie artykułów z Articles\ArticleRegistry, dokumenty prawne
Prelaunch\LegalDocument) i duży znak simplysmart przycięty od dołu. Leży warstwę pod treścią: strona
w `.pg-site-sheet` przesuwa się nad nią do góry i ją odsłania (resources/scss/polygon/site-footer.scss); przy
`prefers-reduced-motion` stopka stoi zwyczajnie pod treścią. Slot `legal` dokłada pozycje do kolumny dokumentów
(np. przycisk „Ustawienia cookies” strony startowej). Teksty: lang `footer.*`. --}}
@props(['legal' => null])
@inject('articleRegistry', \Simplysmart\Polygon\Articles\ArticleRegistry::class)
@php
    use Simplysmart\Polygon\Http\Controllers\Articles\ListArticlesController;
    use Simplysmart\Polygon\Prelaunch\LegalDocument;

    $categories = $articleRegistry->categories();
    $current = static fn (string $route, array $parameters = []): string => url()->current() === route($route, $parameters) ? 'aria-current=page' : '';
@endphp
<footer {{ $attributes->class('pg-site-footer') }}>
    <div class="pg-site-footer__inner">
        <nav class="pg-site-footer__map" aria-label="{{ text('footer.aria') }}">
            <p class="pg-site-footer__copyright">{{ text('footer.copyright', ['year' => date('Y')]) }}</p>
            <section>
                <h2>{{ text('footer.sections.polygon') }}</h2>
                <ul>
                    <li><a href="{{ route('polygon.home') }}" {{ $current('polygon.home') }}>{{ text('footer.links.home') }}</a></li>
                </ul>
            </section>
            <section>
                <h2>{{ text('footer.sections.articles') }}</h2>
                <ul>
                    <li><a href="{{ route(ListArticlesController::INDEX_ROUTE) }}" {{ $current(ListArticlesController::INDEX_ROUTE) }}>{{ text('footer.links.articles') }}</a></li>
                    @foreach ($categories as $slug => $category)
                        <li><a href="{{ route(ListArticlesController::CATEGORY_ROUTE, ['category' => $slug]) }}" {{ $current(ListArticlesController::CATEGORY_ROUTE, ['category' => $slug]) }}>{{ $category['name'] }}</a></li>
                    @endforeach
                </ul>
            </section>
            <section>
                <h2>{{ text('footer.sections.legal') }}</h2>
                <ul>
                    @foreach (LegalDocument::cases() as $document)
                        <li><a href="{{ route($document->routeName()) }}" {{ $current($document->routeName()) }}>{{ $document->title() }}</a></li>
                    @endforeach
                    @if ($legal)
                        <li>{{ $legal }}</li>
                    @endif
                </ul>
            </section>
        </nav>
    </div>
    <div class="pg-site-footer__mark" aria-hidden="true"><x-polygon::simplysmart-logo style="display:block;width:100%;height:auto" /></div>
</footer>
