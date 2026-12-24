#!/bin/bash
# Browser tests and screenshots. Usage: tests/browser.sh [settings.php]
LAB="${LAB:-$PWD/.lab}"; cd "$LAB"; mkdir -p out; rm -f out/*; I=mcr.microsoft.com/playwright/python:v1.55.0-noble; podman image exists $I || podman pull -q $I; . ./env
[ -z "$1" ] || { podman cp "$1" itcmsgr-nl-wp:/var/www/html/s.php; ./wp eval-file /var/www/html/s.php 2>/dev/null; }
./wp eval 'global $wpdb; $wpdb->query("DELETE FROM {$wpdb->options} WHERE option_name LIKE \"%itcmsgr_nl_hit%\""); foreach(["cf@example.com","pop1@example.com","br1@example.com","br2@example.com"] as $m){ $r=ITCMSGR_NL_Store::by_email($m); if($r) ITCMSGR_NL_Store::delete($r->id);} ITCMSGR_NL_Signup::subscribe("cf@example.com","popup",ITCMSGR_NL_Options::text("form","terms_agree_content"));' 2>/dev/null
L=$(./wp eval 'echo ITCMSGR_NL_Mailer::url("confirm",ITCMSGR_NL_Store::by_email("cf@example.com")->confirmation_token);' 2>/dev/null); echo "$WPP" > out/p
run(){ podman run --rm --network=host --memory=1200m --ipc=host --security-opt label=disable -v "$LAB/tests:/t:ro" -v "$LAB/out:/out" $I sh -c "pip install -q --break-system-packages playwright==1.55.0 2>/dev/null; $1"; }
run "python3 /t/browser.py '$L'"; rm -f out/p
podman exec itcmsgr-nl-wp sh -c 'grep cf@example.com /var/www/html/wp-content/lab-mail.jsonl | tail -2' > out/mails.jsonl; run "python3 /t/mails.py"
