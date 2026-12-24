"""Pictures of the captured emails: reads /out/mails.jsonl."""
import json
from playwright.sync_api import sync_playwright
with sync_playwright() as p:
    b = p.chromium.launch(); g = b.new_page(viewport={'width': 640, 'height': 760})
    for name, line in zip(('5-email-confirmation', '6-email-welcome'), open('/out/mails.jsonl')):
        m = json.loads(line); print(m['subject'], '|', *[h for h in m['headers'] if h[:4] in ('From', 'Repl', 'List')], sep='\n   '); g.set_content(m['message']); g.screenshot(path=f'/out/{name}.png', full_page=True)
