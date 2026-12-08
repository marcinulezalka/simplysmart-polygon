{{-- Ikony artykułu (articles/show.blade.php, nad treścią i na jej końcu): udostępnij (okno z adresem do skopiowania,
#pg-article-share), LinkedIn, pobierz PDF i drukuj PDF (gdy pdfPath()). Ikony z resources/icons/lucide.json; nazwę
czynności niesie aria-label i title (WCAG 2.5.3, 4.1.2), cel ma 48 px (WCAG 2.5.8). $article, $url, $icon. --}}
<div class="pg-article__actions" role="group" aria-label="Udostępnij, pobierz i drukuj">
    <button type="button" class="pg-article__action" data-pg-article-share aria-haspopup="dialog" aria-controls="pg-article-share" aria-label="Udostępnij artykuł" title="Udostępnij artykuł">{!! $icon('share-2') !!}</button>
    <a class="pg-article__action" target="_blank" rel="noopener" href="https://www.linkedin.com/sharing/share-offsite/?url={{ rawurlencode($url) }}" aria-label="Udostępnij na LinkedIn (nowe okno)" title="Udostępnij na LinkedIn">{!! $icon('linkedin') !!}</a>
    @if ($article->pdfPath() !== null)
        <a class="pg-article__action" href="{{ asset($article->pdfPath()) }}" download aria-label="Pobierz checklistę PDF" title="Pobierz checklistę PDF">{!! $icon('download') !!}</a>
        <button type="button" class="pg-article__action" data-pg-article-print="{{ asset($article->pdfPath()) }}" aria-label="Drukuj checklistę PDF" title="Drukuj checklistę PDF">{!! $icon('printer') !!}</button>
    @endif
</div>
