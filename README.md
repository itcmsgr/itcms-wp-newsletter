# ITCMS WP Newsletter

Newsletter signup for WordPress and WooCommerce, with double opt-in and proof of consent.

![Popup](docs/popup.png)

## What it does
1. A visitor enters an email address in a form or popup, or ticks the newsletter box at checkout.
2. The plugin sends a confirmation email. The address becomes active only after the visitor opens the link and presses the button.
3. If you wish, the new subscriber receives a welcome email with a personal WooCommerce coupon that works once and only with that address.
4. The site keeps the date, the source and the text the visitor agreed to, as proof of consent.
5. Anyone can unsubscribe at any time, from the link in the welcome email or the link under the form.

You manage the list in Settings > Newsletter and export it as CSV for the tool that sends your campaigns. **The plugin collects subscribers; it does not send bulk mail.**

## Τι κάνει (Ελληνικά)
Μαζεύει εγγραφές για newsletter σε WordPress και WooCommerce, με επιβεβαίωση και απόδειξη συγκατάθεσης.
1. Ο επισκέπτης γράφει το email του σε φόρμα ή popup, ή τσεκάρει το πεδίο newsletter στο ταμείο.
2. Λαμβάνει email επιβεβαίωσης. Η εγγραφή ενεργοποιείται μόνο όταν ανοίξει τον σύνδεσμο και πατήσει το κουμπί.
3. Προαιρετικά λαμβάνει email καλωσορίσματος με προσωπικό κουπόνι, για μία χρήση και μόνο με το δικό του email.
4. Κρατιούνται η ημερομηνία, η πηγή και το κείμενο που αποδέχτηκε.
5. Διαγράφεται όποτε θέλει, από τον σύνδεσμο στο email καλωσορίσματος ή από τον σύνδεσμο κάτω από τη φόρμα.

Η λίστα βρίσκεται στις Ρυθμίσεις > Newsletter και εξάγεται σε CSV. **Δεν στέλνει μαζικά email**, αυτό γίνεται με άλλο εργαλείο.

## Features
- Works on cached pages (LiteSpeed Cache, Cloudflare), without jQuery, any number of forms per page
- Popup by time or on the second page; never on cart, checkout and account pages, nor over somebody who is typing
- Bot protection: hidden field, signed time stamp, limits per visitor and per site
- One-click unsubscribe headers (RFC 8058)
- Personal coupon: amount, minimum order, expiry, first order only, not for products on sale
- Classic and block checkout, HPOS
- WordPress tools for exporting and erasing personal data
- Easy unsubscribe: a link in the welcome email and under every form, no login. Whoever lost the email asks for a new link at `/newsletter/unsubscribe/`
- Log: every event with time and IP, search, CSV export, automatic and manual clean-up of technical events
- One-click CSV export of the active subscribers, ready for Excel
- Consent registry: every request, confirmation and withdrawal stays in the history, with date, source and text
- Helper page: what is ready, shortcodes, test emails to yourself
- Greek translation included

| Emails | Settings |
|---|---|
| ![Welcome email](docs/email-welcome.png) | ![Helper](docs/admin-helper.png) |

## Requirements
**PHP 8.0 or newer**, for security: older versions receive no updates. WordPress 6.9 or newer. WooCommerce is optional; the rule for products on sale needs WooCommerce 11.1+.

## Installation
1. Download the ZIP of the latest release.
2. Plugins > Add New > Upload Plugin: choose the ZIP and press Install Now.
3. Activate.
4. Settings > Newsletter > Helper: see what is ready and what is missing.
5. Fill in the sender and the consent text, with a link to your privacy policy.
6. Press "Send me test emails".
7. Put the form on a page that is not in the menu and subscribe with your own address: email, button, welcome email, unsubscribe.
8. Put the form where you want it and purge the page cache.

### Εγκατάσταση (Ελληνικά)
Απαιτήσεις: **PHP 8.0 ή νεότερη** (για λόγους ασφαλείας) και WordPress 6.9 ή νεότερο.
1. Κατεβάστε το ZIP της τελευταίας έκδοσης.
2. Πρόσθετα > Προσθήκη νέου > Μεταφόρτωση προσθέτου: επιλέξτε το ZIP και πατήστε Εγκατάσταση.
3. Ενεργοποίηση.
4. Ρυθμίσεις > Newsletter > Βοηθός: δείτε τι είναι έτοιμο και τι λείπει.
5. Συμπληρώστε τον αποστολέα και το κείμενο συγκατάθεσης, με σύνδεσμο στην Πολιτική Απορρήτου.
6. Πατήστε «Στείλε μου δοκιμαστικά email».
7. Βάλτε τη φόρμα σε σελίδα που δεν είναι στο μενού και γραφτείτε με το δικό σας email: μήνυμα, κουμπί, καλωσόρισμα, απεγγραφή.
8. Βάλτε τη φόρμα στη θέση που θέλετε και καθαρίστε την cache των σελίδων.

### Permalinks and .htaccess
The confirmation and unsubscribe links need the WordPress permalinks (Settings > Permalinks, any choice except Plain). On Apache and LiteSpeed the standard WordPress rule must be in `.htaccess`; on nginx, the usual `try_files` rule. The plugin keeps its addresses in the database and **never changes the `.htaccess` file**. With Plain permalinks it also works, with longer addresses. If a confirmation link shows "Page not found", check this setting first.

### Μόνιμοι σύνδεσμοι και .htaccess
Οι σύνδεσμοι επιβεβαίωσης και διαγραφής χρειάζονται τους μόνιμους συνδέσμους του WordPress (Ρυθμίσεις > Μόνιμοι σύνδεσμοι, οποιαδήποτε επιλογή εκτός από «Απλό»). Σε Apache και LiteSpeed πρέπει να υπάρχει ο κανονικός κανόνας του WordPress στο `.htaccess`. Το plugin κρατά τις διευθύνσεις του στη βάση και **δεν αλλάζει ποτέ το `.htaccess`**. Με την επιλογή «Απλό» λειτουργεί επίσης, με μεγαλύτερες διευθύνσεις. Αν ο σύνδεσμος επιβεβαίωσης βγάζει «Η σελίδα δεν βρέθηκε», ελέγξτε πρώτα αυτή τη ρύθμιση.

## Shortcodes
- `[itcmsgr_print_the_subscription_block type="widget"]` compact form, optional `color="#ffffff"`
- `[itcmsgr_print_the_subscription_block]` form with title
- `[itcmsgr_subscription_manager]` panel for logged-in users

## Hooks
- `itcmsgr_nl_subscriber_confirmed`, `itcmsgr_nl_subscriber_unsubscribed`: actions, receive the subscriber row
- `itcmsgr_nl_show_popup`: filter, return false to hide the popup on a page

## Good to know
Some mail plugins replace the WordPress mailer and ignore the sender, Reply-To or List-Unsubscribe headers. Use the test emails of the Helper page to see what really arrives.

## Tests
`tests/up.sh` starts a private WordPress + WooCommerce in podman, on 127.0.0.1 only and with all emails captured. Then `tests/suite.sh` and `tests/browser.sh`. Copy the plugin to `$LAB/plugin` and `tests/` to `$LAB/tests` first. All data is synthetic.

## Status
3.0.0-rc1: release candidate.

## License
GPL-2.0-or-later. Made by [ITCMS](https://itcms.gr).
