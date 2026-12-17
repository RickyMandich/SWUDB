# 16 — Menu e pagina mazzi

Piano: [`implementationPlan-V-16-menuEPaginaMazzi.md`](../implementationPlan-V-16-menuEPaginaMazzi.md)

[← Torna al todo generale](../todo.md)

## 16 — Menu e pagina mazzi ✅ `implementationPlan-V-16-menuEPaginaMazzi.md` (2026-12-10)
- [x] Step 1 Link "Mazzi" e "Collezione" nel menu (desktop e mobile); amministrazione nel menu a tendina; menu a comparsa sotto `md` (768px) perché a 700px la barra si sovrapponeva al nome utente
- [x] Step 2 Pulsanti su ogni mazzo in `/mazzi`: Vedi, Modifica (solo i propri), Copia, Carte mancanti
- [x] Step 3 Visuale da telefono di `/mazzi` e degli header delle pagine dei mazzi
- [x] Step 4 Test
- [x] Fuori piano: gli interruttori della curva dei costi (Unità, Miglioria, Evento) non funzionavano, `@js` non è compilato negli attributi di un componente Blade (`decks/partials/statistics.blade.php`, test in `DeckStatisticsTest`)
- [x] Fuori piano (2026-12-11): quegli interruttori cambiavano colore ma non il grafico, che segnalava di essere pronto prima che fossero in ascolto; ora lo cercano al momento del clic (verificato con browser automatico; da pubblicare)
