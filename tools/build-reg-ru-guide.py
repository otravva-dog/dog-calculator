from pathlib import Path
import re,html
root=Path(__file__).resolve().parents[1]
source=(root/'docs/MYSQL-REG-RU.md').read_text()
def inline(text):
 tokens=[]
 def code(match):
  tokens.append('<code>'+html.escape(match.group(1))+'</code>');return '\x00'+str(len(tokens)-1)+'\x00'
 text=re.sub(r'`([^`]+)`',code,text)
 text=html.escape(text)
 text=re.sub(r'\*\*([^*]+)\*\*',r'<strong>\1</strong>',text)
 text=re.sub(r'\[([^\]]+)\]\((https?://[^\s)]+)\)',lambda m:'<a href="'+html.escape(html.unescape(m[2]),quote=True)+'">'+m[1]+'</a>',text)
 return re.sub(r'\x00(\d+)\x00',lambda m:tokens[int(m[1])],text)
def render(text):
 lines=text.strip().splitlines();out=[];i=0;head=False
 while i<len(lines):
  s=lines[i].strip()
  if not s:i+=1;continue
  if s.startswith('```'):
   lang=s[3:];i+=1;code=[]
   while i<len(lines) and not lines[i].strip().startswith('```'):code.append(lines[i]);i+=1
   out.append('<pre><code data-lang="'+html.escape(lang)+'">'+html.escape('\n'.join(code))+'</code></pre>');i+=1;continue
  m=re.match(r'^(#{1,3}) (.*)$',s)
  if m:
   tag='h1' if not head else 'h2';head=True;out.append('<'+tag+'>'+inline(m[2])+'</'+tag+'>');i+=1;continue
  if s.startswith('|'):
   rows=[]
   while i<len(lines) and lines[i].strip().startswith('|'):
    cells=[c.strip() for c in lines[i].strip().strip('|').split('|')]
    if not all(re.fullmatch(r':?-+:?',c) for c in cells):rows.append(cells)
    i+=1
   out.append('<table><thead><tr>'+''.join('<th>'+inline(c)+'</th>' for c in rows[0])+'</tr></thead><tbody>'+''.join('<tr>'+''.join('<td>'+inline(c)+'</td>' for c in row)+'</tr>' for row in rows[1:])+'</tbody></table>');continue
  if re.match(r'^(\d+\. |[-*] )',s):
   ordered=bool(re.match(r'^\d+\. ',s));tag='ol' if ordered else 'ul';items=[]
   while i<len(lines) and re.match(r'^(\d+\. |[-*] )',lines[i].strip()):
    items.append(re.sub(r'^(\d+\. |[-*] )','',lines[i].strip()));i+=1
   out.append('<'+tag+'>'+''.join('<li>'+inline(v)+'</li>' for v in items)+'</'+tag+'>');continue
  parts=[s];i+=1
  while i<len(lines) and lines[i].strip() and not re.match(r'^(#|\||```|\d+\. |[-*] )',lines[i].strip()):parts.append(lines[i].strip());i+=1
  out.append('<p>'+inline(' '.join(parts))+'</p>')
 return '\n'.join(out)
style='''@font-face{font-family:Manrope;src:url('../fonts/manrope-latin.woff2') format('woff2');font-weight:200 800}@font-face{font-family:Manrope;src:url('../fonts/manrope-cyrillic.woff2') format('woff2');font-weight:200 800;unicode-range:U+0400-052F}*{box-sizing:border-box}@page{size:A4;margin:0}body{margin:0;color:#26292d;background:#fff;font-family:Manrope,sans-serif}.page{width:210mm;height:297mm;padding:15mm 18mm 13mm;display:flex;flex-direction:column;break-after:page}.page:last-child{break-after:auto}.brand{font-size:9.5pt;text-transform:uppercase;letter-spacing:.1em;color:#747b83;margin:0 0 6mm}.content{flex:none}h1{font-size:23pt;font-weight:500;line-height:1.22;margin:0 0 5mm;letter-spacing:-.025em}h2{font-size:16pt;font-weight:500;line-height:1.3;margin:5mm 0 3mm}p,li{font-size:12pt;line-height:1.5;margin:0 0 3mm}ul,ol{padding-left:6mm;margin:2mm 0 4mm}li{padding-left:1mm;margin-bottom:2.5mm}strong{font-weight:650}a{color:#344b52;text-underline-offset:2px}pre{font-family:'DejaVu Sans Mono',monospace;font-size:10pt;line-height:1.5;white-space:pre-wrap;overflow-wrap:anywhere;background:#f3f4f5;border-radius:2mm;padding:3mm 4mm;margin:3mm 0 4mm}pre code{font:inherit;padding:0;background:none;white-space:inherit}code{font-family:'DejaVu Sans Mono',monospace;font-size:.89em;overflow-wrap:anywhere}table{width:100%;border-collapse:collapse;margin:3mm 0 5mm;table-layout:fixed}td,th{font-size:11pt;line-height:1.4;text-align:left;padding:2.5mm 2mm;vertical-align:top;border-bottom:.3pt solid #dfe2e5;overflow-wrap:anywhere}th{font-weight:500;background:#f3f4f5}td:first-child,th:first-child{width:35%}.foot{margin-top:auto;padding-top:4mm;border-top:.3pt solid #dfe2e5;display:flex;justify-content:space-between;gap:10mm;font-size:9pt;color:#747b83}.foot span{white-space:nowrap}.content>*:last-child{margin-bottom:0}@media screen{body{background:#eceef0}.page{background:#fff;margin:16px auto;box-shadow:0 2px 12px #0001}}'''
pages=source.split('<!-- page -->')
body=''.join('<section class="page" id="page-'+str(i+1)+'"><p class="brand">Гавстрономия · REG.RU</p><div class="content">'+render(p)+'</div><footer class="foot"><span>Версия 33 · инструкция 2 · 29.11.2026</span><span>'+str(i+1)+' / '+str(len(pages))+'</span></footer></section>' for i,p in enumerate(pages))
output='<!doctype html><html lang="ru"><head><meta charset="utf-8"><title>REG.RU · Подробная инструкция · Гавстрономия</title><style>'+style+'</style></head><body>'+body+'</body></html>'
(root/'docs/REG-RU-v33.html').write_text(output)
print('Built',len(pages),'pages from one Markdown source.')
