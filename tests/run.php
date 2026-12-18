<?php
declare(strict_types=1);
/** Dependency-free unit tests:  php tests/run.php */
require_once dirname(__DIR__) . '/src/helpers.php';
require_once dirname(__DIR__) . '/src/Validator.php';

$passed = 0;
$failed = 0;
function check(string $name, bool $ok): void
{
    global $passed, $failed;
    $ok ? $passed++ : $failed++;
    echo ($ok ? '  PASS  ' : '  FAIL  ') . $name . "\n";
}

$today = new DateTimeImmutable('2026-12-18');

// usernames / emails / passwords
check('valid username accepted', Validator::username('kokila_sk') === null);
check('short username rejected', Validator::username('ab') !== null);
check('username with spaces rejected', Validator::username('bad name') !== null);
check('valid email accepted', Validator::email('a@b.co') === null);
check('invalid email rejected', Validator::email('not-an-email') !== null);
check('strong password accepted', Validator::password('glamify123') === null);
check('short password rejected', Validator::password('a1') !== null);
check('letters-only password rejected', Validator::password('onlyletters') !== null);
check('digits-only password rejected', Validator::password('12345678') !== null);

// names / phones / people
check('name accepted', Validator::personName("Mary-Anne O'Neil") === null);
check('name with digits rejected', Validator::personName('R2D2') !== null);
check('valid mobile accepted', Validator::phone('9876543210') === null);
check('mobile starting with 1 rejected', Validator::phone('1234567890') !== null);
check('9-digit mobile rejected', Validator::phone('987654321') !== null);
check('people 1..10 accepted', Validator::people('1') === null && Validator::people('10') === null);
check('people 0 / 11 / text rejected', Validator::people('0') !== null && Validator::people('11') !== null && Validator::people('x') !== null);

// dates and slots
check('today accepted', Validator::date('2026-12-18', $today) === null);
check('yesterday rejected', Validator::date('2026-12-17', $today) !== null);
check('90 days ahead accepted', Validator::date('2027-03-18', $today) === null);
check('91 days ahead rejected', Validator::date('2027-03-19', $today) !== null);
check('impossible date rejected', Validator::date('2026-02-30', $today) !== null);
check('garbage date rejected', Validator::date('tomorrow', $today) !== null);
$slots = Validator::slots();
check('slot list starts 09:00 ends 19:30', $slots[0] === '09:00' && $slots[count($slots) - 1] === '19:30');
check('valid slot accepted', Validator::slot('10:30') === null);
check('off-grid slot rejected', Validator::slot('10:15') !== null);
check('past slot today rejected', Validator::notInPast('2026-12-18', '09:00', new DateTimeImmutable('2026-12-18 12:00')) !== null);
check('later slot today accepted', Validator::notInPast('2026-12-18', '15:00', new DateTimeImmutable('2026-12-18 12:00')) === null);

// open-redirect protection
check('relative path kept', Validator::safePath('/salons.php?q=a') === '/salons.php?q=a');
check('absolute URL blocked', Validator::safePath('https://evil.example') === '/');
check('protocol-relative URL blocked', Validator::safePath('//evil.example') === '/');
check('backslash trick blocked', Validator::safePath('/\\evil.example') === '/');
check('empty uses fallback', Validator::safePath('', '/home') === '/home');

// passwords are hashed, never stored as typed
$hash = password_hash('glamify123', PASSWORD_DEFAULT);
check('hash differs from password', $hash !== 'glamify123');
check('correct password verifies', password_verify('glamify123', $hash));
check('wrong password fails', !password_verify('wrong', $hash));

// output escaping
check('e() escapes HTML', e('<script>alert("x")</script>') === '&lt;script&gt;alert(&quot;x&quot;)&lt;/script&gt;');
check('format_time works', format_time('14:30:00') === '2:30 PM');

echo "\n$passed passed, $failed failed\n";
exit($failed === 0 ? 0 : 1);
