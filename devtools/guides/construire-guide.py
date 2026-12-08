#!/usr/bin/env python3
"""
Fabrique un guide utilisateur officiel MX-CONNECT (Word modifiable + PDF A4) à partir d'un texte source Markdown.

  python3 devtools/guides/construire-guide.py livraisons/guides-officiels/mutuelle/fr/livret-1.md \
      --sortie livraisons/guides-officiels/mutuelle/fr/MX-CONNECT-MUTUELLE-Livret-1-FR \
      --produit "MX-CONNECT MUTUELLE" --livret "Livret 1" --titre "Prise en main et mise en service" \
      --version 1.0 --date "08/12/2026" [--langue fr|en]

Étapes :
  1. couverture : page HTML rendue en image A4 par Chromium (Playwright) ;
  2. styles : gabarit Word dérivé de celui de pandoc (polices, couleurs, tableaux, encadrés) ;
  3. pandoc : Markdown → DOCX (marqueurs <!-- COUVERTURE --> et <!-- SOMMAIRE --> remplacés) ;
  4. mise en page : en-tête, pied de page numéroté, A4, première page sans en-tête ;
  5. LibreOffice (UNO) : mise à jour du sommaire, puis enregistrement du DOCX et export du PDF.

Encadrés dans le Markdown :  ::: {custom-style="Astuce"} … :::  (aussi « Attention », « BonASavoir », « Sante »).
Outils requis : pandoc, soffice (LibreOffice), node + playwright (Chromium préinstallé).
"""
import argparse, os, re, shutil, subprocess, sys, tempfile, time, zipfile, html

ICI = os.path.dirname(os.path.abspath(__file__))
RACINE = os.path.abspath(os.path.join(ICI, '..', '..'))
LOGO = os.path.join(RACINE, 'production', 'brand', 'mx-logo-full.png')

NAVY, BLEU, VERT = '0B2559', '0A5FB5', '2E9E4F'
POLICE = 'Calibri'

TXT = {
    'fr': {'guide': 'Guide utilisateur officiel', 'dev': 'Développé par ARAILD', 'appui': 'Avec l’appui technique de FENAMUSCAM',
           'version': 'Version', 'publie': 'Publication', 'sommaire': 'Sommaire', 'page': 'Page',
           'maj': 'Faites un clic droit sur le sommaire puis « Mettre à jour » si les numéros de page ne s’affichent pas.'},
    'en': {'guide': 'Official user guide', 'dev': 'Developed by ARAILD', 'appui': 'With the technical support of FENAMUSCAM',
           'version': 'Version', 'publie': 'Published', 'sommaire': 'Contents', 'page': 'Page',
           'maj': 'Right-click the table of contents and choose “Update field” if page numbers are missing.'},
}


# ---------------------------------------------------------------- 1. couverture
def couverture(dossier, a, t):
    logo = 'file://' + LOGO
    fen = os.path.join(RACINE, 'production', 'brand', 'fenamuscam-logo.png')
    fen_html = (f'<img src="file://{fen}" style="height:70px">' if os.path.exists(fen)
                else '<div class="fen">FENAMUSCAM</div>')
    page = f"""<!doctype html><html><head><meta charset="utf-8"><style>
@font-face{{font-family:I;src:local('Inter')}}
*{{box-sizing:border-box;margin:0;padding:0}} body{{width:794px;height:1123px;font-family:Inter,Calibri,sans-serif;position:relative;overflow:hidden;background:#fff}}
.top{{height:560px;display:flex;flex-direction:column;align-items:center;justify-content:center;gap:18px;
  background:radial-gradient(circle at 80% 10%,#e8f3ec 0,#fff 45%),#fff}}
.top img{{width:330px}}
.bar{{position:absolute;left:0;right:0;top:560px;height:10px;background:linear-gradient(90deg,#{VERT},#{BLEU})}}
.bot{{position:absolute;left:0;right:0;top:570px;bottom:0;background:#{NAVY};color:#fff;padding:54px 64px}}
.k{{font-size:15px;letter-spacing:.28em;text-transform:uppercase;color:#9fd6af;font-weight:600}}
h1{{font-size:44px;line-height:1.08;margin-top:14px;font-weight:800}}
.l{{margin-top:22px;font-size:22px;color:#cfe0ff;font-weight:600}}
.s{{margin-top:6px;font-size:26px;font-weight:700}}
.meta{{position:absolute;left:64px;right:64px;bottom:150px;display:flex;gap:40px;font-size:14px;color:#cfd8ea}}
.meta b{{display:block;color:#fff;font-size:17px;margin-top:2px}}
.foot{{position:absolute;left:64px;right:64px;bottom:44px;display:flex;align-items:center;justify-content:space-between;
  border-top:1px solid rgba(255,255,255,.25);padding-top:18px;font-size:14px;color:#e6ecf7}}
.fen{{border:1px dashed rgba(255,255,255,.6);padding:10px 16px;border-radius:8px;font-weight:700;letter-spacing:.06em}}
.dots{{position:absolute;right:-60px;top:610px;width:260px;height:260px;border-radius:50%;border:2px solid rgba(255,255,255,.08)}}
</style></head><body>
<div class="top"><img src="{logo}" alt=""></div><div class="bar"></div>
<div class="bot"><div class="dots"></div>
 <div class="k">{html.escape(t['guide'])}</div>
 <h1>{html.escape(a.produit)}</h1>
 <div class="l">{html.escape(a.livret)}</div>
 <div class="s">{html.escape(a.titre)}</div>
 <div class="meta"><div>{t['version']}<b>{html.escape(a.version)}</b></div><div>{t['publie']}<b>{html.escape(a.date)}</b></div></div>
 <div class="foot"><div><b style="font-size:16px">{html.escape(t['dev'])}</b><br>{html.escape(t['appui'])}</div>{fen_html}</div>
</div></body></html>"""
    src = os.path.join(dossier, 'couverture.html')
    open(src, 'w', encoding='utf-8').write(page)
    png = os.path.join(dossier, 'couverture.png')
    js = os.path.join(dossier, 'couverture.js')
    open(js, 'w').write(f"""const {{chromium}}=require('playwright');(async()=>{{const b=await chromium.launch();
const p=await b.newPage({{viewport:{{width:794,height:1123}},deviceScaleFactor:2}});
await p.goto('file://{src}');await p.waitForTimeout(300);await p.screenshot({{path:'{png}'}});await b.close();}})();""")
    subprocess.run(['node', js], check=True, cwd=dossier)
    return png


# ---------------------------------------------------------------- 2. styles
def style_par(sid, nom, rpr='', ppr='', base='Normal', suivant='BodyText'):
    return (f'<w:style w:type="paragraph" w:customStyle="1" w:styleId="{sid}"><w:name w:val="{nom}"/><w:basedOn w:val="{base}"/>'
            f'<w:next w:val="{suivant}"/><w:qFormat/><w:pPr>{ppr}</w:pPr><w:rPr>{rpr}</w:rPr></w:style>')


def encadre(sid, nom, fond, bord):
    ppr = (f'<w:pBdr><w:left w:val="single" w:sz="24" w:space="8" w:color="{bord}"/></w:pBdr>'
           f'<w:shd w:val="clear" w:color="auto" w:fill="{fond}"/><w:spacing w:before="60" w:after="60"/><w:ind w:left="200" w:right="120"/>')
    return style_par(sid, nom, '<w:sz w:val="20"/>', ppr, 'BodyText', 'BodyText')


def remplace_style(xml, sid, nouveau):
    motif = re.compile(r'<w:style [^>]*w:styleId="%s"[^>]*>.*?</w:style>' % re.escape(sid), re.S)
    if motif.search(xml):
        return motif.sub(lambda m: nouveau, xml, count=1)
    return xml.replace('</w:styles>', nouveau + '</w:styles>')


def titre_style(sid, nom, niveau, taille, couleur, avant, apres, saut=False):
    ppr = (('<w:pageBreakBefore/>' if saut else '') + '<w:keepNext/><w:keepLines/>'
           f'<w:spacing w:before="{avant}" w:after="{apres}"/><w:outlineLvl w:val="{niveau}"/>')
    rpr = f'<w:rFonts w:ascii="{POLICE}" w:hAnsi="{POLICE}" w:cs="{POLICE}"/><w:b/><w:bCs/><w:color w:val="{couleur}"/><w:sz w:val="{taille}"/><w:szCs w:val="{taille}"/>'
    return (f'<w:style w:type="paragraph" w:styleId="{sid}"><w:name w:val="{nom}"/><w:basedOn w:val="Normal"/><w:next w:val="BodyText"/>'
            f'<w:uiPriority w:val="9"/><w:qFormat/><w:pPr>{ppr}</w:pPr><w:rPr>{rpr}</w:rPr></w:style>')


def gabarit(dossier):
    ref = os.path.join(dossier, 'reference.docx')
    with open(ref, 'wb') as f:
        f.write(subprocess.run(['pandoc', '--print-default-data-file', 'reference.docx'], check=True, capture_output=True).stdout)
    x = os.path.join(dossier, 'ref')
    with zipfile.ZipFile(ref) as z:
        z.extractall(x)
    p = os.path.join(x, 'word', 'styles.xml')
    s = open(p, encoding='utf-8').read()
    s = re.sub(r'<w:rFonts w:asciiTheme="minorHAnsi"[^>]*/>', f'<w:rFonts w:ascii="{POLICE}" w:eastAsia="{POLICE}" w:hAnsi="{POLICE}" w:cs="{POLICE}"/>', s, count=1)
    s = s.replace('<w:sz w:val="24" />\n        <w:szCs w:val="24" />', '<w:sz w:val="21" />\n        <w:szCs w:val="21" />', 1)
    s = s.replace('<w:lang w:val="en-US"', '<w:lang w:val="fr-FR"', 1)
    s = s.replace('<w:spacing w:after="200" />', '<w:spacing w:after="120" w:line="264" w:lineRule="auto"/>', 1)
    s = remplace_style(s, 'Heading1', titre_style('Heading1', 'heading 1', 0, 36, NAVY, 0, 240, saut=True))
    s = remplace_style(s, 'Heading2', titre_style('Heading2', 'heading 2', 1, 28, BLEU, 360, 120))
    s = remplace_style(s, 'Heading3', titre_style('Heading3', 'heading 3', 2, 24, NAVY, 240, 80))
    s = remplace_style(s, 'Heading4', titre_style('Heading4', 'heading 4', 3, 22, VERT, 200, 60))
    s = remplace_style(s, 'Hyperlink', f'<w:style w:type="character" w:styleId="Hyperlink"><w:name w:val="Hyperlink"/><w:basedOn w:val="BodyTextChar"/><w:rPr><w:color w:val="{BLEU}"/><w:u w:val="single"/></w:rPr></w:style>')
    s = remplace_style(s, 'ImageCaption', style_par('ImageCaption', 'Image Caption', '<w:i/><w:color w:val="5B6475"/><w:sz w:val="18"/>', '<w:jc w:val="center"/><w:spacing w:before="40" w:after="200"/>', 'Caption'))
    s = remplace_style(s, 'TableCaption', style_par('TableCaption', 'Table Caption', '<w:i/><w:color w:val="5B6475"/><w:sz w:val="18"/>', '<w:spacing w:before="120" w:after="60"/>', 'Caption'))
    s = remplace_style(s, 'Compact', style_par('Compact', 'Compact', '<w:sz w:val="19"/>', '<w:spacing w:before="20" w:after="20" w:line="240" w:lineRule="auto"/>', 'BodyText', 'Compact'))
    tableau = (f'<w:style w:type="table" w:default="1" w:styleId="Table"><w:name w:val="Table"/><w:basedOn w:val="TableNormal"/><w:qFormat/>'
               '<w:pPr><w:spacing w:before="20" w:after="20"/></w:pPr><w:rPr><w:sz w:val="19"/></w:rPr>'
               '<w:tblPr><w:tblInd w:w="0" w:type="dxa"/><w:tblBorders>'
               '<w:top w:val="single" w:sz="4" w:color="C9D3E3"/><w:left w:val="single" w:sz="4" w:color="C9D3E3"/>'
               '<w:bottom w:val="single" w:sz="4" w:color="C9D3E3"/><w:right w:val="single" w:sz="4" w:color="C9D3E3"/>'
               '<w:insideH w:val="single" w:sz="4" w:color="C9D3E3"/><w:insideV w:val="single" w:sz="4" w:color="C9D3E3"/></w:tblBorders>'
               '<w:tblCellMar><w:top w:w="50" w:type="dxa"/><w:left w:w="100" w:type="dxa"/><w:bottom w:w="50" w:type="dxa"/><w:right w:w="100" w:type="dxa"/></w:tblCellMar></w:tblPr>'
               f'<w:tblStylePr w:type="firstRow"><w:rPr><w:b/><w:color w:val="FFFFFF"/></w:rPr><w:tcPr><w:shd w:val="clear" w:color="auto" w:fill="{NAVY}"/></w:tcPr></w:tblStylePr>'
               '</w:style>')
    s = remplace_style(s, 'Table', tableau)
    for sid, nom, fond, bord in [('Astuce', 'Astuce', 'EAF6EE', VERT), ('Attention', 'Attention', 'FDF0E6', 'E07B24'),
                                 ('BonASavoir', 'Bon à savoir', 'EAF1FC', BLEU), ('Sante', 'Données de santé', 'FBEAEA', 'C0392B'),
                                 ('Capture', 'Capture à insérer', 'F3F4F7', '9AA3B2')]:
        s = remplace_style(s, sid, encadre(sid, nom, fond, bord))
    for niv, ind in [(1, 0), (2, 220), (3, 440)]:
        gras = ('<w:b/><w:color w:val="%s"/>' % NAVY) if niv == 1 else ''
        s = remplace_style(s, f'TOC{niv}', f'<w:style w:type="paragraph" w:styleId="TOC{niv}"><w:name w:val="toc {niv}"/><w:basedOn w:val="Normal"/><w:next w:val="Normal"/>'
                           f'<w:uiPriority w:val="39"/><w:pPr><w:tabs><w:tab w:val="right" w:leader="dot" w:pos="9628"/></w:tabs><w:spacing w:before="{80 if niv == 1 else 20}" w:after="20"/><w:ind w:left="{ind}"/></w:pPr>'
                           f'<w:rPr>{gras}<w:sz w:val="{20 if niv > 1 else 21}"/></w:rPr></w:style>')
    open(p, 'w', encoding='utf-8').write(s)
    out = os.path.join(dossier, 'gabarit.docx')
    with zipfile.ZipFile(out, 'w', zipfile.ZIP_DEFLATED) as z:
        for base, _, fichiers in os.walk(x):
            for f in fichiers:
                full = os.path.join(base, f)
                z.write(full, os.path.relpath(full, x))
    return out


# ---------------------------------------------------------------- 3. pandoc
def source(md, dossier, cover, t):
    s = open(md, encoding='utf-8').read()
    img = ('\n```{=openxml}\n<w:p><w:pPr><w:jc w:val="center"/><w:spacing w:before="0" w:after="0"/></w:pPr></w:p>\n```\n\n'
           f'![]({cover}){{width=17cm}}\n\n'
           '```{=openxml}\n<w:p><w:r><w:br w:type="page"/></w:r></w:p>\n```\n')
    toc = ('\n```{=openxml}\n'
           f'<w:p><w:pPr><w:spacing w:before="0" w:after="240"/></w:pPr><w:r><w:rPr><w:b/><w:color w:val="{NAVY}"/><w:sz w:val="36"/></w:rPr><w:t>{t["sommaire"]}</w:t></w:r></w:p>'
           '<w:p><w:r><w:fldChar w:fldCharType="begin" w:dirty="true"/></w:r><w:r><w:instrText xml:space="preserve"> TOC \\o "1-2" \\h \\z \\u </w:instrText></w:r>'
           f'<w:r><w:fldChar w:fldCharType="separate"/></w:r><w:r><w:t>{t["maj"]}</w:t></w:r><w:r><w:fldChar w:fldCharType="end"/></w:r></w:p>'
           '\n```\n')
    base = os.path.dirname(md)
    for _ in range(3):   # parties communes : <!-- INCLURE ../../commun/fr/glossaire.md -->
        s = re.sub(r'<!-- INCLURE (\S+) -->', lambda m: open(os.path.join(base, m.group(1)), encoding='utf-8').read(), s)
    s = s.replace('<!-- SAUT -->', '\n```{=openxml}\n<w:p><w:r><w:br w:type="page"/></w:r></w:p>\n```\n')
    s = s.replace('<!-- COUVERTURE -->', img).replace('<!-- SOMMAIRE -->', toc)
    sortie = os.path.join(dossier, 'source.md')
    open(sortie, 'w', encoding='utf-8').write(s)
    return sortie


# ---------------------------------------------------------------- 4. en-tête / pied de page / A4
def mise_en_page(docx, a, t):
    tmp = docx + '.tmp'
    with zipfile.ZipFile(docx) as zin, zipfile.ZipFile(tmp, 'w', zipfile.ZIP_DEFLATED) as zout:
        for item in zin.infolist():
            data = zin.read(item.filename)
            if item.filename == 'word/document.xml':
                d = data.decode('utf-8')
                sect = ('<w:sectPr><w:headerReference w:type="default" r:id="rIdMxHead"/><w:footerReference w:type="default" r:id="rIdMxFoot"/>'
                        '<w:pgSz w:w="11906" w:h="16838"/><w:pgMar w:top="1300" w:right="1134" w:bottom="1200" w:left="1134" w:header="560" w:footer="520" w:gutter="0"/>'
                        '<w:titlePg/></w:sectPr>')
                d = re.sub(r'<w:sectPr\b.*?</w:sectPr>', '', d, flags=re.S)
                d = d.replace('</w:body>', sect + '</w:body>')
                if 'xmlns:r=' not in d[:2000]:
                    d = d.replace('<w:document ', '<w:document xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships" ', 1)
                data = d.encode('utf-8')
            elif item.filename == 'word/_rels/document.xml.rels':
                d = data.decode('utf-8').replace('</Relationships>',
                    '<Relationship Id="rIdMxHead" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/header" Target="header1.xml"/>'
                    '<Relationship Id="rIdMxFoot" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/footer" Target="footer1.xml"/></Relationships>')
                data = d.encode('utf-8')
            elif item.filename == '[Content_Types].xml':
                d = data.decode('utf-8').replace('</Types>',
                    '<Override PartName="/word/header1.xml" ContentType="application/vnd.openxmlformats-officedocument.wordprocessingml.header+xml"/>'
                    '<Override PartName="/word/footer1.xml" ContentType="application/vnd.openxmlformats-officedocument.wordprocessingml.footer+xml"/></Types>')
                data = d.encode('utf-8')
            zout.writestr(item, data)
        ns = 'xmlns:w="http://schemas.openxmlformats.org/wordprocessingml/2006/main" xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships"'
        tete = (f'<?xml version="1.0" encoding="UTF-8" standalone="yes"?><w:hdr {ns}><w:p><w:pPr>'
                f'<w:pBdr><w:bottom w:val="single" w:sz="6" w:space="4" w:color="{VERT}"/></w:pBdr><w:tabs><w:tab w:val="right" w:pos="9638"/></w:tabs></w:pPr>'
                f'<w:r><w:rPr><w:b/><w:color w:val="{NAVY}"/><w:sz w:val="17"/></w:rPr><w:t xml:space="preserve">{html.escape(a.produit)}</w:t></w:r>'
                f'<w:r><w:rPr><w:color w:val="5B6475"/><w:sz w:val="17"/></w:rPr><w:tab/><w:t xml:space="preserve">{html.escape(a.livret)} · {html.escape(a.titre)}</w:t></w:r></w:p></w:hdr>')
        pied = (f'<?xml version="1.0" encoding="UTF-8" standalone="yes"?><w:ftr {ns}><w:p><w:pPr><w:tabs><w:tab w:val="right" w:pos="9638"/></w:tabs></w:pPr>'
                f'<w:r><w:rPr><w:color w:val="5B6475"/><w:sz w:val="16"/></w:rPr><w:t xml:space="preserve">{html.escape(t["guide"])} · {t["version"]} {html.escape(a.version)} · {html.escape(a.date)} · {html.escape(t["dev"])}</w:t></w:r>'
                f'<w:r><w:rPr><w:color w:val="5B6475"/><w:sz w:val="16"/></w:rPr><w:tab/><w:t xml:space="preserve">{t["page"]} </w:t></w:r>'
                '<w:r><w:rPr><w:b/><w:sz w:val="16"/></w:rPr><w:fldChar w:fldCharType="begin"/></w:r><w:r><w:rPr><w:b/><w:sz w:val="16"/></w:rPr><w:instrText xml:space="preserve"> PAGE </w:instrText></w:r>'
                '<w:r><w:rPr><w:b/><w:sz w:val="16"/></w:rPr><w:fldChar w:fldCharType="separate"/></w:r><w:r><w:rPr><w:b/><w:sz w:val="16"/></w:rPr><w:t>1</w:t></w:r>'
                '<w:r><w:rPr><w:b/><w:sz w:val="16"/></w:rPr><w:fldChar w:fldCharType="end"/></w:r></w:p></w:ftr>')
        zout.writestr('word/header1.xml', tete)
        zout.writestr('word/footer1.xml', pied)
    os.replace(tmp, docx)


# ---------------------------------------------------------------- 5. LibreOffice
UNO = r'''
import sys, time, uno
from com.sun.star.beans import PropertyValue
def pv(n, v):
    p = PropertyValue(); p.Name = n; p.Value = v; return p
ctx = None
for _ in range(60):
    try:
        local = uno.getComponentContext()
        res = local.ServiceManager.createInstanceWithContext("com.sun.star.bridge.UnoUrlResolver", local)
        ctx = res.resolve("uno:socket,host=localhost,port=%(port)d;urp;StarOffice.ComponentContext"); break
    except Exception:
        time.sleep(0.5)
desk = ctx.ServiceManager.createInstanceWithContext("com.sun.star.frame.Desktop", ctx)
doc = desk.loadComponentFromURL(uno.systemPathToFileUrl(sys.argv[1]), "_blank", 0, (pv("Hidden", True),))
for i in range(doc.getDocumentIndexes().getCount()):
    doc.getDocumentIndexes().getByIndex(i).update()
doc.refresh()
for i in range(doc.getDocumentIndexes().getCount()):
    doc.getDocumentIndexes().getByIndex(i).update()
doc.storeToURL(uno.systemPathToFileUrl(sys.argv[2]), (pv("FilterName", "MS Word 2007 XML"),))
doc.storeToURL(uno.systemPathToFileUrl(sys.argv[3]), (pv("FilterName", "writer_pdf_Export"),))
doc.close(True)
try: desk.terminate()
except Exception: pass
'''


def libreoffice(docx, sortie_docx, sortie_pdf, dossier):
    port = 2002 + (os.getpid() % 500)
    script = os.path.join(dossier, 'uno_maj.py')
    open(script, 'w').write(UNO % {'port': port})
    profil = 'file://' + os.path.join(dossier, 'lo-profil')
    lo = subprocess.Popen(['soffice', '--headless', '--invisible', '--nologo', '--norestore', f'-env:UserInstallation={profil}',
                           f'--accept=socket,host=localhost,port={port};urp;'], stdout=subprocess.DEVNULL, stderr=subprocess.DEVNULL)
    try:
        subprocess.run(['python3', script, docx, sortie_docx, sortie_pdf], check=True, timeout=600)
    finally:
        time.sleep(1)
        lo.terminate()
        try:
            lo.wait(10)
        except Exception:
            lo.kill()


def main():
    ap = argparse.ArgumentParser()
    ap.add_argument('md')
    ap.add_argument('--sortie', required=True)
    ap.add_argument('--produit', required=True)
    ap.add_argument('--livret', required=True)
    ap.add_argument('--titre', required=True)
    ap.add_argument('--version', default='1.0')
    ap.add_argument('--date', required=True)
    ap.add_argument('--langue', default='fr', choices=['fr', 'en'])
    a = ap.parse_args()
    t = TXT[a.langue]
    md = os.path.abspath(a.md)
    dossier = tempfile.mkdtemp(prefix='guide-')
    cover = couverture(dossier, a, t)
    ref = gabarit(dossier)
    src = source(md, dossier, cover, t)
    brut = os.path.join(dossier, 'brut.docx')
    subprocess.run(['pandoc', src, '-o', brut, '--reference-doc', ref, '--resource-path', os.path.dirname(md),
                    '-f', 'markdown+pipe_tables+fenced_divs+raw_attribute+implicit_figures', '--metadata', f'lang={a.langue}'], check=True)
    mise_en_page(brut, a, t)
    sortie = os.path.abspath(a.sortie)
    os.makedirs(os.path.dirname(sortie), exist_ok=True)
    libreoffice(brut, sortie + '.docx', sortie + '.pdf', dossier)
    shutil.copy(cover, sortie + '-couverture.png')
    print('ok', sortie + '.docx', sortie + '.pdf')


if __name__ == '__main__':
    main()
