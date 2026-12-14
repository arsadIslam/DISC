<style>
    @page { margin: 64pt 54pt 57pt; }

    body {
        margin: 0;
        color: #242235;
        font-family: "DejaVu Sans", sans-serif;
        font-size: 10pt;
        line-height: 1.45;
    }

    header, footer, section, article { display: block; }
    h1, h2, h3, p { margin: 0; }
    h1, h2, h3 { page-break-after: avoid; color: #201d31; }
    h1 { font-size: 33pt; line-height: 1.14; letter-spacing: -1.1pt; margin: 8pt 0 16pt; }
    h2 { font-size: 23pt; line-height: 1.2; letter-spacing: -.55pt; margin: 0 0 13pt; }
    h3 { font-size: 11pt; line-height: 1.3; margin: 0 0 4pt; }
    p { margin: 0 0 7pt; orphans: 2; widows: 2; }

    .report-header, .report-footer { position: fixed; right: 0; left: 0; color: #565565; }
    .report-header { top: -40pt; padding: 0 0 9pt; border-bottom: 1pt solid #d9d6e1; }
    .report-footer { bottom: -36pt; padding: 8pt 0 0; border-top: 1pt solid #d9d6e1; font-size: 8pt; }
    .brand { font-weight: bold; font-size: 12pt; color: #482994; }
    .running-label { float: right; margin-top: 3pt; font-size: 8pt; }

    .section-start { page-break-before: always; }
    .keep-together { page-break-inside: avoid; }
    .section-label {
        margin: 3pt 0 7pt;
        color: #482994;
        font-size: 8pt;
        font-weight: bold;
        letter-spacing: .8pt;
        text-transform: uppercase;
    }

    .cover { padding-top: 35pt; }
    .cover .profile-title { font-size: 25pt; margin-bottom: 8pt; }
    .cover-profile { margin-top: 31pt; padding: 16pt 18pt; border: 1pt solid #dfd9ee; border-left: 3pt solid #6436ca; background: #f8f6fc; }
    .cover-profile p:last-child { margin-bottom: 0; }
    .report-name { max-width: 100%; overflow-wrap: break-word; word-wrap: break-word; font-size: 13pt; line-height: 1.45; }
    .completion-date { margin-bottom: 0; }
    .muted { color: #545365; }
    .cover-tendencies { padding-top: 12pt; border-top: 1pt solid #e1dcea; }
    .short-label { font-weight: bold; }

    .score-summary { width: 100%; margin: 20pt 0 0; border-collapse: collapse; table-layout: fixed; }
    .score-summary td { width: 25%; padding: 11pt 7pt 10pt 9pt; border: 1pt solid #dedce5; vertical-align: top; }
    .score-summary .percent { display: block; font-size: 18pt; font-weight: bold; line-height: 1.25; }
    .score-summary .dimension-name { display: block; margin-bottom: 3pt; font-size: 7.7pt; color: #454356; }
    .score-summary .count { display: block; font-size: 8pt; color: #545365; }

    .tone-d { color: #9a342e; }
    .tone-i { color: #7c4b0d; }
    .tone-s { color: #255a48; }
    .tone-c { color: #31528e; }
    .chart { margin: 8pt 0 11pt; text-align: center; }
    .chart img { width: 242pt; height: 242pt; }
    .chart p { margin: 3pt 0 0; }
    .caption { color: #545365; font-size: 8.2pt; line-height: 1.4; }
    .scores { width: 100%; border-collapse: collapse; }
    .scores td { padding: 6pt 0; border-top: 1pt solid #e5e2eb; vertical-align: top; }
    .scores .score-value { width: 102pt; padding-left: 10pt; text-align: right; font-size: 9pt; white-space: nowrap; }
    .scores .dimension-description { margin: 1pt 0 4pt; font-size: 8.5pt; color: #545365; }
    .score-track { width: 100%; height: 4pt; background: #ebe8f1; }
    .score-fill { height: 4pt; }
    .score-fill.tone-d { background: #9a342e; }
    .score-fill.tone-i { background: #a16116; }
    .score-fill.tone-s { background: #32745a; }
    .score-fill.tone-c { background: #4265a7; }

    .evidence-group { margin: 0 0 9pt; }
    .evidence-group h3 { padding-top: 6pt; border-top: 1pt solid #e3dfea; margin-bottom: 3pt; }
    .observation { margin: 0 0 4pt; }
    .observation p { margin: 0; }
    .source { color: #565565; font-size: 8.1pt; }
    .strengths-title, .methodology-title, .recommendations { margin-top: 15pt; }
    .strength { margin-bottom: 6pt; }
    .strength p { margin-bottom: 2pt; }

    .advice-card, .exercise-card { padding: 7pt 0 6pt; border-top: 1pt solid #dcd8e7; }
    .exercise-card { line-height: 1.36; }
    .advice-card p, .exercise-card p { margin: 0 0 3pt; }
    .advice-card h3, .exercise-card h3 { color: #482994; }
    .reflection-line { margin: 9pt 0 1pt; border-bottom: 1pt solid #dcd8e7; }
    .methodology-note { margin-top: 10pt; padding: 9pt 11pt; border: 1pt solid #dfd9ee; background: #f8f6fc; }
    .methodology-note p { margin: 0; }
</style>
