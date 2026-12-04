# Listy

- [Lista](#list)
- [Lista z akcjami](#interactive)

Listy M3: pozycja co najmniej 56 px, element wiodący (ikona, avatar), treść w jednym do trzech wierszy i element końcowy. Linie między pozycjami: `.pg-list--divided`.

<a name="list"></a>
## Lista

```blade preview
<ul class="pg-list pg-list--divided">
    <li class="pg-list__item"><span class="pg-list__leading"><x-polygon::avatar initials="AN" color="#B45309" /></span><span class="pg-list__content"><span class="pg-list__headline">Anna Nowak</span><span class="pg-list__supporting">Księgowość</span></span><span class="pg-list__trailing">10:24</span></li>
    <li class="pg-list__item"><span class="pg-list__leading"><x-polygon::avatar initials="PW" color="#1D4ED8" /></span><span class="pg-list__content"><span class="pg-list__headline">Piotr Wiśniewski</span><span class="pg-list__supporting">Sprzedaż</span></span><span class="pg-list__trailing">wczoraj</span></li>
</ul>
```

<a name="interactive"></a>
## Lista z akcjami

Pozycja jako odnośnik albo przycisk ma warstwę stanu na całej szerokości.

```blade preview
<ul class="pg-list">
    <li><a class="pg-list__item" href="#interactive"><span class="pg-list__leading">{!! \Simplysmart\Polygon\Icons\LocalIconSets::get('lucide')?->svg('file-text', ['class' => 'pg-icon', 'aria-hidden' => 'true']) !!}</span><span class="pg-list__content"><span class="pg-list__headline">FV/2026/12/1</span><span class="pg-list__supporting">Sklep A · 1 230,00 zł</span></span></a></li>
    <li><a class="pg-list__item" href="#interactive"><span class="pg-list__leading">{!! \Simplysmart\Polygon\Icons\LocalIconSets::get('lucide')?->svg('file-text', ['class' => 'pg-icon', 'aria-hidden' => 'true']) !!}</span><span class="pg-list__content"><span class="pg-list__headline">FV/2026/12/2</span><span class="pg-list__supporting">Sklep B · 89,90 zł</span></span></a></li>
</ul>
```
