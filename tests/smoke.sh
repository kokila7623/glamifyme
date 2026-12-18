#!/usr/bin/env bash
# End-to-end smoke test against a RUNNING server.
#   BASE=http://127.0.0.1:8099 ADMIN_USER=admin ADMIN_PASS=Admin12345 bash tests/smoke.sh
set -u
BASE="${BASE:-http://127.0.0.1:8099}"
ADMIN_USER="${ADMIN_USER:-admin}"
ADMIN_PASS="${ADMIN_PASS:-Admin12345}"
WORK=$(mktemp -d); trap 'rm -rf "$WORK"' EXIT
pass=0; fail=0
STATUS=0

check() { if [ "$2" -eq 0 ]; then echo "  PASS  $1"; pass=$((pass+1)); else echo "  FAIL  $1"; fail=$((fail+1)); fi; }
get()   { STATUS=$(curl -s -o "$WORK/body" -D "$WORK/headers" -w '%{http_code}' -c "$1" -b "$1" "$BASE$2"); }
post()  { local jar=$1 path=$2; shift 2; STATUS=$(curl -s -o "$WORK/body" -D "$WORK/headers" -w '%{http_code}' -c "$jar" -b "$jar" "$@" "$BASE$path"); }
token() { get "$1" "$2"; grep -o 'name="_csrf" value="[^"]*"' "$WORK/body" | head -1 | sed 's/.*value="//; s/"$//'; }
has()   { grep -qF -- "$1" "$WORK/body"; }
loc()   { grep -i '^location:' "$WORK/headers" | tr -d '\r' | sed 's/^[Ll]ocation: *//'; }
first_id() { grep -o 'name="id" value="[0-9]*"' "$WORK/body" | head -1 | sed 's/.*value="//; s/"$//'; }

R="$RANDOM$RANDOM"; U1="smoke$R"; U2="smoker$R"; PW="Glamify123"
TOM=$(date -d '+1 day' +%F)
J1="$WORK/u1"; J2="$WORK/u2"; JA="$WORK/anon"; JADM="$WORK/adm"; JBF="$WORK/bf"; JOR="$WORK/or"

echo "== Public pages =="
for p in / /about.php /salons.php "/salon.php?id=1" /login.php /register.php /admin/login.php; do
  get "$JA" "$p"; check "GET $p returns 200" $([ "$STATUS" = 200 ]; echo $?)
done
get "$JA" /salon.php?id=99999; check "unknown salon returns 404" $([ "$STATUS" = 404 ]; echo $?)
get "$JA" "/api/salons.php?q=jaya"; check "salon search API filters by area" $(has '"location":"Jayanagar"' && ! has 'Basavanagudi'; echo $?)
curl -s -D - -o /dev/null "$BASE/" | grep -qi 'content-security-policy'; check "Content-Security-Policy header present" $?

echo "== Pages that need login are protected =="
for p in /book.php /my-appointments.php /admin/ /admin/users.php /admin/salons.php /admin/appointments.php /admin/salon_form.php; do
  get "$JA" "$p"; check "$p redirects anonymous visitors" $([ "$STATUS" = 302 ]; echo $?)
done

echo "== Registration =="
T=$(token "$J1" /register.php)
post "$J1" /register.php --data-urlencode "username=$U1" --data-urlencode "email=$U1@example.com" --data-urlencode "password=$PW" --data-urlencode "confirm=$PW"
check "POST without CSRF token is rejected (419)" $([ "$STATUS" = 419 ]; echo $?)
post "$J1" /register.php --data-urlencode "_csrf=$T" --data-urlencode "username=$U1" --data-urlencode "email=$U1@example.com" --data-urlencode "password=$PW" --data-urlencode "confirm=$PW"
check "valid registration redirects (302)" $([ "$STATUS" = 302 ]; echo $?)
get "$J1" /salons.php; check "new user is logged in" $(has "Your account is ready" && has "Log out ($U1)"; echo $?)
T=$(token "$J2" /register.php)
post "$J2" /register.php --data-urlencode "_csrf=$T" --data-urlencode "username=$U1" --data-urlencode "email=other$R@example.com" --data-urlencode "password=$PW" --data-urlencode "confirm=$PW"
check "duplicate username rejected" $(has "already registered"; echo $?)
post "$J2" /register.php --data-urlencode "_csrf=$T" --data-urlencode "username=weak$R" --data-urlencode "email=weak$R@example.com" --data-urlencode "password=short" --data-urlencode "confirm=short"
check "weak password rejected" $(has "at least one letter"  || has "between 8 and 72"; echo $?)
post "$J2" /register.php --data-urlencode "_csrf=$T" --data-urlencode "username=$U2" --data-urlencode "email=$U2@example.com" --data-urlencode "password=$PW" --data-urlencode "confirm=$PW"
check "second user registers" $([ "$STATUS" = 302 ]; echo $?)

echo "== Login security =="
T=$(token "$JA" /login.php)
post "$JA" /login.php --data-urlencode "_csrf=$T" --data-urlencode "username=$U1" --data-urlencode "password=wrongpass1"
check "wrong password rejected" $(has "Invalid username or password"; echo $?)
post "$JA" /login.php --data-urlencode "_csrf=$T" --data-urlencode "username=' OR '1'='1" --data-urlencode "password=' OR '1'='1"
check "SQL injection login attempt fails" $(has "Invalid username or password"; echo $?)
T=$(token "$JOR" "/login.php?next=//evil.example")
post "$JOR" /login.php --data-urlencode "_csrf=$T" --data-urlencode "next=//evil.example" --data-urlencode "username=$U1" --data-urlencode "password=$PW"
check "open redirect blocked after login" $([ "$STATUS" = 302 ] && ! loc | grep -q evil; echo $?)

echo "== Booking =="
T=$(token "$J1" "/book.php?salon_id=1")
B=(--data-urlencode "_csrf=$T" --data-urlencode "phone=9876543210" --data-urlencode "salon_id=1" --data-urlencode "service_id=1" --data-urlencode "date=$TOM" --data-urlencode "time=10:00" --data-urlencode "people=2")
post "$J1" /book.php "${B[@]}" --data-urlencode "name=<script>alert(1)</script>"
check "script tag in name rejected" $(has "Please enter your name" && ! has "<script>alert"; echo $?)
post "$J1" /book.php "${B[@]}" --data-urlencode "name=Smoke Tester" --data-urlencode "date=2000-01-01"
check "past date rejected" $(has "cannot be in the past"; echo $?)
post "$J1" /book.php "${B[@]}" --data-urlencode "name=Smoke Tester"
check "valid booking redirects to My bookings" $([ "$STATUS" = 302 ] && loc | grep -q my-appointments; echo $?)
get "$J1" /my-appointments.php; check "booking is listed as Pending" $(has "Pending" && has "Naturals Salon"; echo $?)
get "$JA" "/api/availability.php?salon_id=1&date=$TOM"; check "availability API shows the taken slot" $(has '"booked":["10:00"]'; echo $?)
T=$(token "$J2" "/book.php?salon_id=1")
post "$J2" /book.php --data-urlencode "_csrf=$T" --data-urlencode "name=Other Person" --data-urlencode "phone=9123456780" --data-urlencode "salon_id=1" --data-urlencode "service_id=2" --data-urlencode "date=$TOM" --data-urlencode "time=10:00" --data-urlencode "people=1"
check "double booking of same slot prevented" $(has "just booked"; echo $?)
post "$J2" /book.php --data-urlencode "_csrf=$T" --data-urlencode "name=Other Person" --data-urlencode "phone=9123456780" --data-urlencode "salon_id=2" --data-urlencode "service_id=2" --data-urlencode "date=$TOM" --data-urlencode "time=10:00" --data-urlencode "people=1"
check "same time at a different salon is allowed" $([ "$STATUS" = 302 ]; echo $?)

echo "== Cancel (and ownership check) =="
get "$J1" /my-appointments.php; ID1=$(first_id)
T=$(token "$J2" /my-appointments.php)
post "$J2" /my-appointments.php --data-urlencode "_csrf=$T" --data-urlencode "id=$ID1"
get "$J2" /my-appointments.php; check "user cannot cancel someone else's booking" $(has "could not be cancelled"; echo $?)
T=$(token "$J1" /my-appointments.php)
post "$J1" /my-appointments.php --data-urlencode "_csrf=$T" --data-urlencode "id=$ID1"
get "$J1" /my-appointments.php; check "owner can cancel their booking" $(has "Cancelled"; echo $?)
get "$JA" "/api/availability.php?salon_id=1&date=$TOM"; check "cancelled slot becomes free again" $(has '"booked":[]'; echo $?)
T=$(token "$J1" "/book.php?salon_id=1")
post "$J1" /book.php --data-urlencode "_csrf=$T" --data-urlencode "name=Smoke Tester" --data-urlencode "phone=9876543210" --data-urlencode "salon_id=1" --data-urlencode "service_id=3" --data-urlencode "date=$TOM" --data-urlencode "time=11:30" --data-urlencode "people=1"
check "slot can be re-booked after cancellation" $([ "$STATUS" = 302 ]; echo $?)

echo "== Admin panel =="
get "$J1" /admin/; check "a normal user cannot open the admin panel" $([ "$STATUS" = 302 ]; echo $?)
T=$(token "$JADM" /admin/login.php)
post "$JADM" /admin/login.php --data-urlencode "_csrf=$T" --data-urlencode "username=$ADMIN_USER" --data-urlencode "password=wrong-password1"
check "wrong admin password rejected" $(has "Invalid username or password"; echo $?)
post "$JADM" /admin/login.php --data-urlencode "_csrf=$T" --data-urlencode "username=$ADMIN_USER" --data-urlencode "password=$ADMIN_PASS"
check "admin login succeeds" $([ "$STATUS" = 302 ]; echo $?)
get "$JADM" /admin/; check "dashboard shows statistics" $(has "Total users" && has "Appointments by status"; echo $?)
get "$JADM" /admin/users.php; check "users page lists users but never password hashes" $(has "$U1" && ! has '$2y$'; echo $?)
get "$JADM" /admin/appointments.php; check "appointments page lists bookings" $(has "Smoke Tester"; echo $?)
AID=$(first_id); T=$(token "$JADM" /admin/appointments.php)
post "$JADM" /admin/appointments.php --data-urlencode "_csrf=$T" --data-urlencode "id=$AID" --data-urlencode "status=confirmed"
get "$JADM" /admin/appointments.php; check "admin can confirm an appointment" $(has "marked as confirmed"; echo $?)
post "$JADM" /admin/appointments.php --data-urlencode "id=$AID" --data-urlencode "status=cancelled"
check "admin POST without CSRF token rejected" $([ "$STATUS" = 419 ]; echo $?)
T=$(token "$JADM" /admin/salon_form.php)
post "$JADM" /admin/salon_form.php --data-urlencode "_csrf=$T" --data-urlencode "name=Smoke Salon $R" --data-urlencode "location=Indiranagar" --data-urlencode "address=12 Test Road" --data-urlencode "phone=" --data-urlencode "image=../../etc/passwd"
check "salon image path traversal rejected" $(has "choose one of the available images"; echo $?)
post "$JADM" /admin/salon_form.php --data-urlencode "_csrf=$T" --data-urlencode "name=Smoke Salon $R" --data-urlencode "location=Indiranagar" --data-urlencode "address=12 Test Road" --data-urlencode "phone=" --data-urlencode "image=default.webp"
check "admin can add a salon" $([ "$STATUS" = 302 ]; echo $?)
get "$JA" "/api/salons.php?q=Smoke+Salon+$R"; check "new salon appears in public search" $(has '"count":1'; echo $?)
SID=$(grep -o '"id":[0-9]*' "$WORK/body" | head -1 | cut -d: -f2)
T=$(token "$JADM" /admin/salons.php)
post "$JADM" /admin/salons.php --data-urlencode "_csrf=$T" --data-urlencode "id=1"
get "$JADM" /admin/salons.php; check "salon with bookings cannot be deleted" $(has "cannot be deleted"; echo $?)
post "$JADM" /admin/salons.php --data-urlencode "_csrf=$T" --data-urlencode "id=$SID"
get "$JA" "/api/salons.php?q=Smoke+Salon+$R"; check "admin can delete an unused salon" $(has '"count":0'; echo $?)
get "$J1" /my-appointments.php; check "customer sees Confirmed status" $(has "Confirmed"; echo $?)
T=$(token "$JADM" /admin/salons.php)
post "$JADM" /admin/logout.php --data-urlencode "_csrf=$T"; get "$JADM" /admin/
check "admin logout ends the session" $([ "$STATUS" = 302 ]; echo $?)

echo "== Brute-force protection =="
T=$(token "$JBF" /login.php)
for i in 1 2 3 4 5; do post "$JBF" /login.php --data-urlencode "_csrf=$T" --data-urlencode "username=$U2" --data-urlencode "password=badpass$i"; done
post "$JBF" /login.php --data-urlencode "_csrf=$T" --data-urlencode "username=$U2" --data-urlencode "password=$PW"
check "account locked after 5 failed attempts (even with right password)" $(has "Too many failed attempts"; echo $?)

echo; echo "$pass passed, $fail failed"
[ "$fail" -eq 0 ]
