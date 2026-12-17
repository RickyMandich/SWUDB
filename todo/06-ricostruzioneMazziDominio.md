# 06 — Mazzi, dominio

Piano: [`implementationPlan-V-06-ricostruzioneMazziDominio.md`](../implementationPlan-V-06-ricostruzioneMazziDominio.md)

[← Torna al todo generale](../todo.md)

## 06 — Mazzi, dominio (Fase 7a) ✅ `implementationPlan-V-06-ricostruzioneMazziDominio.md` (Step 7.1–7.5 applicati il 2026-10-09; restano da scrivere i test dei validator, 7.5bis)
- [x] 7.1 Enum `DeckFormat` + cast su `Deck`
- [x] 7.2 `Deck::leader()`/`base()` sostituite da `leaders()`/`baseCard()` (`belongsToMany` su `deck_cards` filtrate per `cards.type`)
- [x] 7.3 Validator per formato in `app/Services/DeckValidation/` (interfaccia `DeckFormatValidator`). Scostamenti dal piano, tutti voluti: il minimo di carte è controllato sulla somma delle copie escluse leader e base (50 per Premier/Eternal, 80 per Twin Suns; +10 se la base è `JTL24`, Data Vault); `unique_card` non limita le copie nel mazzo (solo quelle in gioco), quindi il limite è `max_copies ?? 3` ovunque tranne Twin Suns (`max_copies ?? 1`); Premier controlla la rotazione con `Expansion::validExpansions()` (ultime due rotazioni distinte, solo espansioni confermate) invece del TODO del piano
  - [x] 7.3.4 Twin Suns: l'allineamento dei leader non richiede nessuna colonna nuova (il TODO del piano è superato): `Card::secondaryAspect()` restituisce l'aspetto Eroismo/Malvagità e il validator dà errore se i due leader ne hanno due diversi (stesso aspetto, uno solo o nessuno = legale). Step 7.3.4 del piano riscritto di conseguenza (2026-10-09)
- [x] 7.4 `DeckFormatValidatorFactory`
- [x] 7.5 `DeckPolicy` (`view` accetta anche gli ospiti; scoperta in automatico da Laravel)
  - [x] 7.5bis Test Pest dei validator (piano 18, Step 1, 2026-12-10)
  - [x] 7.5ter `'JTL24'` (Data Vault) è scritto a mano nei tre validator: deciso il 2026-10-27 di lasciarlo così per ora
