"""Real browser checks and screenshots. Runs in a Playwright container: browser.py CONFIRM_URL, output in /out."""
import json, sys
from playwright.sync_api import sync_playwright
U = 'http://127.0.0.1:8088'; bad = []
def ok(n, c, x=''): print(('OK   ' if c else 'FAIL ') + n, x if not c else ''); c or bad.append(n)
CLOCK = "() => { const s = window.setTimeout; window.__t = []; window.setTimeout = (f, ms, ...a) => { window.__t.push(ms); return s(f, ms >= 10000 ? 50 : ms, ...a); }; }"
OPEN = "!!document.querySelector('dialog.itcmsgr-nl-popup[open]')"
with sync_playwright() as p:
    b = p.chromium.launch(); errs = []
    def ctx(w=1280, h=860, fast=True, **k):
        c = b.new_context(viewport={'width': w, 'height': h}, **k)
        if fast: c.add_init_script('(' + CLOCK + ')()')
        g = c.new_page(); g.on('pageerror', lambda e: 'Loading chunk' in str(e) or errs.append(str(e))); return g
    # --- popup
    g = ctx(); g.goto(U + '/shop/'); g.wait_for_timeout(700); ok('popup μετά τον χρόνο (15 δευτ.)', g.evaluate(OPEN) and 15000 in g.evaluate('__t'))
    ok('το focus είναι μέσα στο popup', g.evaluate("!!document.activeElement.closest('dialog')")); g.screenshot(path='/out/1-popup-desktop.png')
    for _ in range(12): g.keyboard.press('Tab')
    ok('το Tab δεν πάει στη σελίδα πίσω', g.evaluate("document.activeElement===document.body||!!document.activeElement.closest('dialog')"))
    g.keyboard.press('Escape'); ok('κλείνει με Escape', not g.evaluate(OPEN)); g.goto(U + '/'); g.wait_for_timeout(2600); ok('δεν ξανανοίγει μετά το κλείσιμο', not g.evaluate(OPEN))
    g.evaluate("localStorage.setItem('itcmsgr_nl', JSON.stringify({seen: Date.now() - 8*864e5}))"); g.goto(U + '/shop/'); g.wait_for_timeout(2600); ok('ξανανοίγει μετά από 7 ημέρες', g.evaluate(OPEN))
    g.click('.itcmsgr-nl-close'); ok('κλείνει με το ×', not g.evaluate(OPEN))
    g = ctx(fast=False); g.goto(U + '/shop/'); g.wait_for_timeout(2600); a = g.evaluate(OPEN); g.goto(U + '/'); g.wait_for_timeout(2600); ok('ανοίγει στη 2η σελίδα, όχι στην 1η', not a and g.evaluate(OPEN))
    g = ctx(fast=False); g.goto(U + '/shop/'); g.goto(U + '/lab-forms/'); g.locator('form.itcmsgr-nl-form .itcmsgr-nl-email').first.focus(); g.wait_for_timeout(2600); ok('δεν διακόπτει όποιον γράφει', not g.evaluate(OPEN))
    g = ctx(390, 780, is_mobile=True, has_touch=True); g.goto(U + '/shop/'); g.wait_for_timeout(700); r = g.evaluate("(()=>{const r=document.querySelector('dialog').getBoundingClientRect();return [r.left,r.width,r.top,r.bottom,innerHeight]})()")
    ok('κινητό: φύλλο κάτω, όχι όλη η οθόνη', g.evaluate(OPEN) and r[0] == 0 and r[2] >= 100 and abs(r[3] - r[4]) < 2, r); ok('κινητό: φαίνεται το κουμπί χωρίς κύλιση', g.evaluate("(()=>{const r=document.querySelector('dialog .itcmsgr-nl-submit').getBoundingClientRect();return r.bottom<=innerHeight})()")); g.screenshot(path='/out/2-popup-mobile.png')
    f = g.locator('dialog form'); f.locator('.itcmsgr-nl-email').fill('pop1@example.com'); f.locator('[name=agree]').check(); f.locator('.itcmsgr-nl-submit').click(); g.wait_for_selector('dialog form.is-done', timeout=9000); g.screenshot(path='/out/2b-popup-mobile-done.png')
    g.evaluate("sessionStorage.clear(); const m=JSON.parse(localStorage.itcmsgr_nl); m.seen=0; localStorage.itcmsgr_nl=JSON.stringify(m)"); g.goto(U + '/shop/'); g.wait_for_timeout(700); ok('μετά την εγγραφή δεν ξαναεμφανίζεται', not g.evaluate(OPEN))
    for path in ('/cart/', '/lab-classic/', '/my-account/'):
        g = ctx(); g.goto(U + path); ok('κανένα popup στο ' + path, g.locator('dialog.itcmsgr-nl-popup').count() == 0)
    # --- forms
    g = ctx(fast=False); g.goto(U + '/lab-forms/'); f = g.locator('main form.itcmsgr-nl-form'); w = f.nth(1); say = lambda x: x.locator('.itcmsgr-nl-response').inner_text()
    w.locator('.itcmsgr-nl-submit').click(); ok('κενό email: μήνυμα μόνο στη δική του φόρμα', 'έγκυρο email' in say(w) and say(f.nth(0)) == '')
    w.locator('.itcmsgr-nl-email').fill('br1@example.com'); w.locator('.itcmsgr-nl-submit').click(); ok('χωρίς τικ: μήνυμα', 'τσεκάρετε' in say(w)); ok('το τικ δεν είναι προεπιλεγμένο', not w.locator('[name=agree]').is_checked())
    w.locator('[name=agree]').check(); w.locator('.itcmsgr-nl-email').press('Enter'); g.wait_for_function("document.querySelectorAll('main form.itcmsgr-nl-form')[1].classList.contains('is-done')", timeout=9000); ok('εγγραφή με Enter', 'σύνδεσμο επιβεβαίωσης' in say(w))
    ok('το κρυφό πεδίο δεν φαίνεται', g.evaluate("document.querySelector('.itcmsgr-nl-hp').getBoundingClientRect().right<=0")); html = g.request.get(U + '/lab-forms/').text(); ok('η σελίδα (cache) δεν έχει κωδικούς μέσα', 'nonce' not in html[html.find('itcmsgr-nl-form'):html.find('</form>')])
    g.route('**/admin-ajax.php', lambda r: r.abort()); g.reload(); w = f.nth(0); w.locator('.itcmsgr-nl-email').fill('br2@example.com'); w.locator('[name=agree]').check(); w.locator('.itcmsgr-nl-submit').click(); g.wait_for_timeout(600); ok('χωρίς δίκτυο: μήνυμα και ενεργό κουμπί', say(w) != '' and w.locator('.itcmsgr-nl-submit').is_enabled())
    g.unroute('**/admin-ajax.php'); w.locator('.itcmsgr-nl-submit').click(); g.wait_for_timeout(4000); ok('μετά την επαναφορά: εγγραφή', 'is-done' in w.get_attribute('class'))
    for wd in (1280, 390):
        g = ctx(wd, 860, fast=False); g.goto(U + '/shop/'); ok(f'{wd}: χωρίς οριζόντια κύλιση', g.evaluate('document.documentElement.scrollWidth<=innerWidth')); x = g.locator('footer form.itcmsgr-nl-form').first
        if x.count(): x.scroll_into_view_if_needed(); g.wait_for_timeout(300); g.screenshot(path=f'/out/3-footer-{wd}.png')
        else: ok('φόρμα στο footer', False)
    # --- checkout consent
    g = ctx(1280, 1000, fast=False); g.goto(U + '/shop/'); g.locator('a.add_to_cart_button').first.click(); g.wait_for_timeout(2500); g.goto(U + '/lab-classic/'); g.wait_for_timeout(2500); x = g.locator('input[name=itcmsgr_newsletter_subscribe]'); ok('ταμείο: τικ, όχι προεπιλεγμένο', x.count() == 1 and not x.is_checked()); x.scroll_into_view_if_needed(); g.screenshot(path='/out/4-checkout.png')
    # --- confirmation and emails
    g = ctx(fast=False); g.goto(sys.argv[1]); g.screenshot(path='/out/5a-confirm-page.png'); g.click('.itcmsgr-nl-page__btn'); ok('επιβεβαίωση με το κουμπί', 'επιβεβαιώθηκε' in g.inner_text('.itcmsgr-nl-page'))
    g.goto(sys.argv[1]); ok('ξαναπατά τον σύνδεσμο: ήρεμο μήνυμα', 'επιβεβαιώθηκε' in g.inner_text('.itcmsgr-nl-page') and g.locator('.itcmsgr-nl-page__btn').count() == 0)
    # --- admin
    g = ctx(1280, 900, fast=False); g.goto(U + '/wp-login.php'); g.fill('#user_login', 'labadmin'); g.fill('#user_pass', open('/out/p').read().strip()); g.click('#wp-submit'); g.wait_for_load_state()
    for n, t in ((7, 'subscribers'), (8, 'help'), (9, 'popup'), (10, 'coupon'), (11, 'form'), (12, 'general')): g.goto(U + '/wp-admin/options-general.php?page=itcmsgr-newsletter&tab=' + t); g.screenshot(path=f'/out/{n}-admin-{t}.png', full_page=t in ('help', 'form'))
    ok('χωρίς σφάλματα JavaScript', not errs, errs); print('BROWSER', 'FAIL ' + str(bad) if bad else 'OK'); b.close()
