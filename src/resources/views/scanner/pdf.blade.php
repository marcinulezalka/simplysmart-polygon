{{-- PDF skanu dokumentu (Scanner\ScannedDocument, dompdf): każde zdjęcie strony na osobnej kartce A4, dopasowane do pola
strony (marginesy 10 mm) z zachowaniem proporcji. Zmienna: $images — list<string> `data:` URI zdjęć JPEG. --}}
<!DOCTYPE html>
<html lang="pl">
<head>
    <meta charset="utf-8">
    <style>
        @page { margin: 10mm; }
        body { margin: 0; }
        .page { width: 100%; height: 276mm; text-align: center; page-break-after: always; }
        .page:last-child { page-break-after: auto; }
        .page img { max-width: 190mm; max-height: 276mm; }
    </style>
</head>
<body>
    @foreach ($images as $image)
        <div class="page"><img src="{{ $image }}" alt=""></div>
    @endforeach
</body>
</html>
