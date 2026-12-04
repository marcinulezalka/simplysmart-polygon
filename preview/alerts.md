# Alerty

- [Komunikaty](#component)
- [W treści dokumentacji](#markdown)

Komunikat w kolorze kontenera roli, z ikoną i tytułem — znaczenie nie samym kolorem. Komunikat po akcji ma `role="status"`, błąd — `role="alert"` (WCAG 4.1.3).

<a name="component"></a>
## Komunikaty

```blade preview
<div class="pg-demo pg-demo--column">
    <div class="pg-alert" role="status"><div><p class="pg-alert__title">Informacja</p><p>Nowa wersja cennika od 1 stycznia.</p></div></div>
    <div class="pg-alert pg-alert--success" role="status"><div><p class="pg-alert__title">Zapisano</p><p>Zmiany są widoczne dla zespołu.</p></div></div>
    <div class="pg-alert pg-alert--warning"><div><p class="pg-alert__title">Uwaga</p><p>Termin płatności mija jutro.</p></div></div>
    <div class="pg-alert pg-alert--danger" role="alert"><div><p class="pg-alert__title">Błąd</p><p>Nie udało się wysłać faktury.</p></div></div>
</div>
```

<a name="markdown"></a>
## W treści dokumentacji

Alerty piszemy jak na GitHubie: `> [!NOTE]`.

> [!NOTE]
> Informacja.

> [!TIP]
> Wskazówka.

> [!IMPORTANT]
> Ważne.

> [!WARNING]
> Ostrzeżenie.

> [!CAUTION]
> Niebezpieczeństwo.
