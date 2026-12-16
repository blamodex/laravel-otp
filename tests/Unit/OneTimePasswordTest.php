<?php

declare(strict_types=1);

namespace Blamodex\Otp\Tests\Unit;

use Blamodex\Otp\Models\OneTimePassword;
use Blamodex\Otp\Services\OtpGenerator;
use Blamodex\Otp\Tests\TestCase;
use Blamodex\Otp\Tests\Fixtures\DummyOtpUser;
use Illuminate\Support\Carbon;

class OneTimePasswordTest extends TestCase
{
    /**
     * It returns true when the correct password is verified, and false otherwise.
     */
    public function test_is_valid_returns_true_for_correct_attempt()
    {
        $otp = new OneTimePassword();

        $otpData = app(OtpGenerator::class)->generate();
        $otp->password_hash = $otpData->passwordHash;

        $this->assertTrue($otp->isValid($otpData->password));
        $this->assertFalse($otp->isValid('wrong'));
    }

    /**
     * It sets the 'used_at' field when marked as used.
     */
    public function test_mark_as_used_sets_used_at()
    {
        $otp = OneTimePassword::create([
            'one_time_passwordable_id' => 1,
            'one_time_passwordable_type' => DummyOtpUser::class,
            'password_hash' => 'foo',
        ]);

        $this->assertNull($otp->used_at);

        $otp->markAsUsed();
        $this->assertNotNull($otp->fresh()->used_at);
    }

    /**
     * It sets 'expired_at' on all active OTPs for a model.
     */
    public function test_expire_all_for_sets_expired_at()
    {
        $user = DummyOtpUser::create();

        OneTimePassword::create([
            'one_time_passwordable_id' => $user->id,
            'one_time_passwordable_type' => DummyOtpUser::class,
            'password_hash' => 'foo',
        ]);

        OneTimePassword::expireAllFor($user);

        $this->assertNotNull(
            OneTimePassword::first()->fresh()->expired_at
        );
    }

    /**
     * It expires active OTPs that have a future expiry, which is how every
     * generated OTP is stored.
     */
    public function test_expire_all_for_expires_otps_with_a_future_expiry()
    {
        Carbon::setTestNow('2026-01-01 12:00:00');
        $user = DummyOtpUser::create();

        $otp = OneTimePassword::create([
            'one_time_passwordable_id' => $user->id,
            'one_time_passwordable_type' => DummyOtpUser::class,
            'password_hash' => 'foo',
            'expired_at' => now()->addMinutes(10),
        ]);

        OneTimePassword::expireAllFor($user);

        $this->assertTrue($otp->fresh()->expired_at->equalTo(now()));
        $this->assertNull(OneTimePassword::getCurrentFor($user));

        Carbon::setTestNow();
    }

    /**
     * It leaves used, already-expired, and other models' OTPs alone.
     */
    public function test_expire_all_for_only_touches_the_models_active_otps()
    {
        Carbon::setTestNow('2026-01-01 12:00:00');
        $user = DummyOtpUser::create();
        $other = DummyOtpUser::create();

        $used = OneTimePassword::create([
            'one_time_passwordable_id' => $user->id,
            'one_time_passwordable_type' => DummyOtpUser::class,
            'password_hash' => 'foo',
            'expired_at' => now()->addMinutes(10),
            'used_at' => now()->subMinute(),
        ]);
        $alreadyExpired = OneTimePassword::create([
            'one_time_passwordable_id' => $user->id,
            'one_time_passwordable_type' => DummyOtpUser::class,
            'password_hash' => 'foo',
            'expired_at' => now()->subHour(),
        ]);
        $othersActive = OneTimePassword::create([
            'one_time_passwordable_id' => $other->id,
            'one_time_passwordable_type' => DummyOtpUser::class,
            'password_hash' => 'foo',
            'expired_at' => now()->addMinutes(10),
        ]);

        OneTimePassword::expireAllFor($user);

        $this->assertTrue($used->fresh()->expired_at->equalTo(now()->addMinutes(10)));
        $this->assertTrue($alreadyExpired->fresh()->expired_at->equalTo(now()->subHour()));
        $this->assertTrue($othersActive->fresh()->expired_at->equalTo(now()->addMinutes(10)));

        Carbon::setTestNow();
    }

    /**
     * It excludes expired OTPs unless explicitly requested.
     */
    public function test_get_current_for_excludes_expired()
    {
        $user = DummyOtpUser::create();

        // Valid OTP
        $valid = OneTimePassword::create([
            'one_time_passwordable_id' => $user->getKey(),
            'one_time_passwordable_type' => $user->getMorphClass(),
            'password_hash' => 'foo',
            'expired_at' => now()->addMinute()->format('Y-m-d H:i:s'),
        ]);

        // Expired OTP
        OneTimePassword::create([
            'one_time_passwordable_id' => $user->getKey(),
            'one_time_passwordable_type' => $user->getMorphClass(),
            'password_hash' => 'foo',
            'expired_at' => now()->subMinute()->format('Y-m-d H:i:s'),
        ]);

        $fetched = OneTimePassword::getCurrentFor($user);
        $this->assertEquals($valid->id, $fetched->id);
    }
}
