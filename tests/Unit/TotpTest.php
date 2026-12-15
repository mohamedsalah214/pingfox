<?php

namespace Tests\Unit;

use App\Auth\Totp;
use PHPUnit\Framework\TestCase;

class TotpTest extends TestCase
{
    /** Test vectors from RFC 6238, appendix B (SHA-1). */
    public function test_codes_match_the_rfc(): void
    {
        $secret = Totp::base32Encode('12345678901234567890');

        foreach ([59 => '94287082', 1111111109 => '07081804', 1234567890 => '89005924', 2000000000 => '69279037'] as $time => $code) {
            $this->assertSame($code, Totp::code($secret, Totp::step($time), 8));
        }
    }

    public function test_base32_round_trip(): void
    {
        $bytes = random_bytes(20);

        $this->assertSame($bytes, Totp::base32Decode(Totp::base32Encode($bytes)));
        $this->assertSame(32, strlen(Totp::newSecret()));
    }

    public function test_verify_accepts_neighbour_steps_and_refuses_reuse(): void
    {
        $secret = Totp::newSecret();
        $time = 1_800_000_000;
        $step = Totp::step($time);

        $this->assertSame($step, Totp::verify($secret, Totp::code($secret, $step), null, $time));
        $this->assertSame($step - 1, Totp::verify($secret, Totp::code($secret, $step - 1), null, $time));
        $this->assertNull(Totp::verify($secret, Totp::code($secret, $step - 2), null, $time));
        $this->assertNull(Totp::verify($secret, Totp::code($secret, $step), $step, $time), 'a used code is refused');
        $this->assertNull(Totp::verify($secret, '12345', null, $time));
        $this->assertSame($step, Totp::verify($secret, substr_replace(Totp::code($secret, $step), ' ', 3, 0), null, $time), 'spaces are ignored');
    }

    public function test_uri_for_authenticator_apps(): void
    {
        $uri = Totp::uri('JBSWY3DPEHPK3PXP', 'me@example.com', 'Pingfox');

        $this->assertStringStartsWith('otpauth://totp/Pingfox%3Ame%40example.com?', $uri);
        $this->assertStringContainsString('secret=JBSWY3DPEHPK3PXP', $uri);
        $this->assertStringContainsString('issuer=Pingfox', $uri);
    }
}
