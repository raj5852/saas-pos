import JsBarcode from 'jsbarcode'

function drawBarcodes(root = document) {
    if (! root?.querySelectorAll) {
        return
    }

    root.querySelectorAll('svg[data-barcode]').forEach((svg) => {
        const value = svg.dataset.barcode ?? ''

        svg.replaceChildren()

        if (value === '') {
            return
        }

        try {
            JsBarcode(svg, value, {
                format: 'CODE128',
                height: Number(window.__printBarcodeHeight || 28),
                displayValue: false,
                margin: 4,
                background: 'transparent',
                lineColor: '#111111',
                width: 1.4,
            })
        } catch {
            svg.replaceChildren()
        }

        svg.style.width = '100%'
        svg.style.height = 'auto'
    })
}

function register() {
    window.drawPrintBarcodes = () => drawBarcodes()
    window.Livewire.hook('morphed', ({ el }) => drawBarcodes(el))
    drawBarcodes()
}

function escapePrintHtml(value) {
    return String(value)
        .replaceAll('&', '&amp;')
        .replaceAll('<', '&lt;')
        .replaceAll('>', '&gt;')
        .replaceAll('"', '&quot;')
}

function barcodeMarkup(code, height) {
    if (code === '') {
        return ''
    }

    const svg = document.createElementNS('http://www.w3.org/2000/svg', 'svg')

    try {
        JsBarcode(svg, code, {
            format: 'CODE128',
            height,
            displayValue: false,
            margin: 4,
            background: 'transparent',
            lineColor: '#111111',
            width: 1.4,
        })
    } catch {
        return ''
    }

    svg.setAttribute('width', '100%')
    svg.style.width = '100%'
    svg.style.height = 'auto'

    return svg.outerHTML
}

function labelMarkup(label, data, height) {
    const parts = []

    if (data.show_name) {
        parts.push(`<p class="name">${escapePrintHtml(label.name)}</p>`)
    }

    if (data.show_barcode) {
        parts.push(barcodeMarkup(label.code, height))
    }

    if (data.show_code) {
        parts.push(`<p class="code">${escapePrintHtml(label.code || '—')}</p>`)
    }

    if (data.show_price) {
        parts.push(`<p class="price">${escapePrintHtml(label.price)}</p>`)
    }

    return `<div class="label">${parts.join('')}</div>`
}

function printDocument(data, height, fontSize) {
    const pages = []

    for (let index = 0; index < data.labels.length; index += data.per_sheet) {
        const labels = data.labels
            .slice(index, index + data.per_sheet)
            .map((label) => labelMarkup(label, data, height))
            .join('')

        pages.push(data.sticker
            ? `<section class="sheet">${labels}</section>`
            : `<section class="sheet"><div class="grid">${labels}</div></section>`)
    }

    return `<!DOCTYPE html>
<html>
<head>
<meta charset="utf-8">
<title>Print Barcode</title>
<style>
@page { size: ${data.page_size}; margin: 0; }
html, body { margin: 0; padding: 0; background: #fff; }
* { box-sizing: border-box; }
.sheet {
    width: ${data.page_width};
    height: ${data.page_height};
    display: flex;
    align-items: flex-start;
    justify-content: center;
    break-after: page;
    page-break-after: always;
    overflow: hidden;
}
.sheet:last-child { break-after: auto; page-break-after: auto; }
.grid {
    display: grid;
    grid-template-columns: repeat(${data.columns}, ${data.label_width});
    grid-auto-rows: ${data.label_height};
}
.label {
    width: ${data.label_width};
    height: ${data.label_height};
    display: flex;
    flex-direction: column;
    align-items: center;
    justify-content: center;
    overflow: hidden;
    text-align: center;
    color: #111;
}
.grid .label {
    border: 1px solid #111;
}
.name, .price { margin: 0; font-size: ${fontSize}; font-weight: 600; line-height: 1.1; max-width: 100%; }
.name { text-transform: uppercase; overflow: hidden; white-space: nowrap; }
.code { margin: 0; font-size: max(8px, calc(${fontSize} - 2px)); font-family: ui-monospace, monospace; letter-spacing: 0.14em; }
.label svg { width: 100%; height: auto; max-height: 55%; }
</style>
</head>
<body>
${pages.join('')}
<script>window.addEventListener('load', function () { window.print() })<\/script>
</body>
</html>`
}

window.openBarcodePrint = function () {
    const node = document.getElementById('barcode-print-data')

    if (! node) {
        return
    }

    let data

    try {
        data = JSON.parse(node.textContent ?? '')
    } catch {
        return
    }

    if (! data?.labels?.length) {
        return
    }

    const printWindow = window.open('', '_blank')

    if (! printWindow) {
        return
    }

    const height = Number(window.__printBarcodeHeight || 28)
    const root = document.getElementById('print-barcode-designer')
    const fontSize = root
        ? getComputedStyle(root).getPropertyValue('--barcode-font-size').trim() || '10px'
        : '10px'
    const safeHeight = Number.isInteger(height) && height >= 16 && height <= 80 ? height : 28
    const safeFont = /^\d+px$/.test(fontSize) ? fontSize : '10px'

    printWindow.document.open()
    printWindow.document.write(printDocument(data, safeHeight, safeFont))
    printWindow.document.close()
}

if (! window.__printBarcodeDraw) {
    window.__printBarcodeDraw = true

    if (window.Livewire) {
        register()
    } else {
        document.addEventListener('livewire:init', register)
    }
}
