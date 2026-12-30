// Riquadro "Stampa proxy" della pagina delle carte di un mazzo (piano 53): sceglie le carte e scarica il PDF.
import { buildProxyPdf, PER_PAGE } from './proxy-pdf';

// pdf-lib legge solo JPEG e PNG: il resto (WebP) si converte passando da un canvas
async function loadImage(url) {
    const response = await fetch(url);
    if (!response.ok) throw new Error(`${response.status} ${url}`);

    const blob = await response.blob();
    const bytes = new Uint8Array(await blob.arrayBuffer());

    if (bytes[0] === 0xff && bytes[1] === 0xd8) return { bytes, type: 'jpg' };
    if (bytes[0] === 0x89 && bytes[1] === 0x50) return { bytes, type: 'png' };

    const bitmap = await createImageBitmap(blob);
    const canvas = document.createElement('canvas');
    canvas.width = bitmap.width;
    canvas.height = bitmap.height;
    const context = canvas.getContext('2d');
    context.fillStyle = '#fff';
    context.fillRect(0, 0, canvas.width, canvas.height);
    context.drawImage(bitmap, 0, 0);

    const jpeg = await new Promise((resolve) => canvas.toBlob(resolve, 'image/jpeg', 0.92));
    return { bytes: new Uint8Array(await jpeg.arrayBuffer()), type: 'jpg' };
}

// rarità stampate di default: comuni e non comuni si scelgono a mano
const DEFAULT_RARITIES = ['Rara', 'Leggendaria', 'Speciale'];

export default (rows, tokens, rarities, fileName) => ({
    rows,
    tokens,
    includeProxy: true,
    includeLoaned: true,
    includeReserved: true,
    selected: rarities.filter((rarity) => DEFAULT_RARITIES.includes(rarity)),
    manual: {}, // copie scelte a mano per carta: valgono al posto di quello che dicono i filtri
    tokenQty: {},
    busy: false,
    error: '',

    // copie da stampare di una carta: mancanti, impegnate altrove e prestate, meno i gruppi tolti.
    // `missing` comprende le impegnate (`reserved`); le proxy stanno prima sulle mancanti del tutto, poi sulle impegnate (come nella pagina)
    quantity(row) {
        const missing = row.missing - row.reserved;
        const proxyOnMissing = Math.min(row.proxy, missing);
        const proxyOnReserved = row.proxy - proxyOnMissing;

        let total = missing - (this.includeProxy ? 0 : proxyOnMissing);
        if (this.includeReserved) total += row.reserved - (this.includeProxy ? 0 : proxyOnReserved);
        if (this.includeLoaned) total += row.loaned;

        return Math.max(0, total);
    },

    // tutte le copie che non possiedi davvero (`missing` comprende già le impegnate altrove)
    fullQuantity(row) {
        return row.missing + row.loaned;
    },

    // copie che passano i filtri di gruppo e di rarità
    filteredQuantity(row) {
        return this.selected.includes(row.rarity) ? this.quantity(row) : 0;
    },

    // carte di cui i filtri lasciano fuori almeno una copia: si possono aggiungere una per una
    get leftOut() {
        return this.rows.filter((row) => this.filteredQuantity(row) < this.fullQuantity(row));
    },

    printQuantity(row) {
        return this.manual[row.id] ?? this.filteredQuantity(row);
    },

    // da 0 a tutte le copie che non possiedi
    setQuantity(row, value) {
        this.manual[row.id] = Math.min(this.fullQuantity(row), Math.max(0, parseInt(value, 10) || 0));
    },

    addAll() {
        this.leftOut.forEach((row) => this.setQuantity(row, this.fullQuantity(row)));
    },

    get deckItems() {
        return this.rows
            .map((row) => ({ images: row.images, quantity: this.printQuantity(row), name: row.name }))
            .filter((item) => item.quantity > 0);
    },

    get tokenItems() {
        return this.tokens
            .map((token) => ({ images: token.images, quantity: Math.min(99, Math.max(0, parseInt(this.tokenQty[token.key], 10) || 0)), name: token.name }))
            .filter((item) => item.quantity > 0);
    },

    get withoutImage() {
        return this.deckItems.filter((item) => item.images.length === 0).map((item) => item.name);
    },

    // le carte a due facce escono come due carte: tutte le copie del fronte e del retro, una di seguito all'altra
    get images() {
        return [...this.deckItems, ...this.tokenItems].flatMap((item) =>
            Array.from({ length: item.quantity }).flatMap(() => item.images));
    },

    get sheets() {
        return Math.ceil(this.images.length / PER_PAGE);
    },

    async download() {
        this.busy = true;
        this.error = '';

        try {
            const lib = await import('pdf-lib');
            const bytes = await buildProxyPdf(lib, this.images, loadImage);

            const url = URL.createObjectURL(new Blob([bytes], { type: 'application/pdf' }));
            const link = document.createElement('a');
            link.href = url;
            link.download = `${fileName}.pdf`;
            document.body.appendChild(link);
            link.click();
            link.remove();
            setTimeout(() => URL.revokeObjectURL(url), 1000);
        } catch (e) {
            console.error(e);
            this.error = 'PDF non creato: controlla la connessione e riprova.';
        } finally {
            this.busy = false;
        }
    },
});
