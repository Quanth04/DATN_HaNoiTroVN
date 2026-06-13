<style>
    @page { size: A4; margin: 20mm; }
    * { box-sizing: border-box; }
    body {
        margin: 0;
        background: #eef2f7;
        color: #111;
        font-family: "Times New Roman", Times, serif;
        font-size: 14pt;
        line-height: 1.32;
    }
    .print-toolbar {
        position: sticky;
        top: 0;
        z-index: 10;
        display: flex;
        justify-content: center;
        gap: 10px;
        padding: 12px;
        background: rgba(255,255,255,.95);
        border-bottom: 1px solid #d6dde8;
    }
    .print-toolbar button,
    .print-toolbar a {
        border: 1px solid #cbd5e1;
        background: #fff;
        color: #0f172a;
        border-radius: 6px;
        padding: 8px 14px;
        font: 600 14px Arial, sans-serif;
        text-decoration: none;
        cursor: pointer;
    }
    .print-toolbar button { background: #16a34a; border-color: #16a34a; color: #fff; }
    .paper {
        width: 210mm;
        min-height: 297mm;
        margin: 18px auto;
        padding: 20mm;
        background: #fff;
        box-shadow: 0 10px 30px rgba(15, 23, 42, .13);
    }
    .center { text-align: center; }
    .national { font-weight: 700; text-transform: uppercase; }
    .subtitle { margin-top: 4px; font-weight: 700; }
    .dash { margin: 4px 0 16px; }
    .doc-title {
        margin: 18px 0 20px;
        text-align: center;
        font-size: 18pt;
        font-weight: 700;
        text-transform: uppercase;
    }
    p { margin: 5px 0; }
    .italic { font-style: italic; }
    .bold { font-weight: 700; }
    .section-title {
        margin: 12px 0 5px;
        font-weight: 700;
        text-transform: uppercase;
    }
    .line {
        display: inline-block;
        min-width: 130px;
        border-bottom: 1px dotted #333;
        line-height: 1;
        padding: 0 4px 1px;
    }
    .line.long { min-width: 330px; }
    .line.full { width: 100%; min-width: 0; }
    ul { margin: 6px 0 12px 26px; padding: 0; }
    li { margin: 3px 0; }
    .article-title {
        margin-top: 10px;
        font-size: 14pt;
        font-weight: 700;
        text-transform: uppercase;
    }
    .signature-row {
        display: grid;
        grid-template-columns: 1fr 1fr;
        gap: 70px;
        margin-top: 36px;
        text-align: center;
        font-weight: 700;
    }
    .signature-hint {
        display: block;
        margin-top: 6px;
        font-weight: 400;
        font-style: italic;
    }
    .signature-name {
        margin-top: 58px;
        font-weight: 400;
    }
    @media print {
        body { background: #fff; }
        .print-toolbar { display: none; }
        .paper {
            width: auto;
            min-height: auto;
            margin: 0;
            padding: 0;
            box-shadow: none;
            break-after: page;
            page-break-after: always;
        }
        .paper:last-child { break-after: auto; page-break-after: auto; }
    }
</style>
