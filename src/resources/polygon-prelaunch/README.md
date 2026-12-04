# Polygon — strona prelaunch

Strona powitalna Polygon („Budujemy Twoją przestrzeń”) z animacją szklanej błyskawicy 3D, klikanymi fiszkami funkcji core i formularzem zapisu, który pojawia się w miejscu błyskawicy po jej wybuchu.

- **Podgląd:** otwórz `static/index.html` w przeglądarce (formularz w trybie demo — nic nie wysyła).
- **Wdrożenie w Laravelu:** pliki w `laravel/`, instrukcja krok po kroku w `CLAUDE.md` — najprościej uruchom Claude Code w katalogu projektu i poproś: „wdroż stronę prelaunch według CLAUDE.md z tej paczki”.

## Konfiguracja (atrybuty na `[data-pg-stage]`)

| Atrybut | Domyślnie | Opis |
|---|---|---|
| `data-progress` | `73` | Do ilu % napełnia się błyskawica przed pęknięciem |
| `data-form-seconds` | `15` | Ile sekund formularz stoi w miejscu błyskawicy |
| `data-loop` | `true` | `false` = po wybuchu formularz zostaje na stałe |

## Formularz

`POST` z polami `email` i `apps[]` (`simplyQ`, `smartBoard`, `simplyTry`, `elearning`, `service`, `planner`). Z JS: odpowiedź `201` = sukces, `422` = błędy przy polach. Bez JS: zwykły POST i przekierowanie z potwierdzeniem.

---
Projekt i realizacja: Simplysmart · © 2026 Polygon
