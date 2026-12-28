<?php

namespace Tests\Feature;

use App\Actions\Accounts\VerifySecondFactor;
use App\Enums\SecondFactorResult;
use App\Enums\TwoFactorEvent;
use App\Models\User;
use App\Notifications\TwoFactorChanged;
use Database\Factories\UserFactory;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\TestCase;

class VerifySecondFactorTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    protected function setUp(): void
    {
        parent::setUp();

        Notification::fake();
        $this->freezeSecond();
        $this->user = User::factory()->withTwoFactor()->create();
    }

    private function check(string $code, bool $acceptRecoveryCode = true): SecondFactorResult
    {
        return app(VerifySecondFactor::class)($this->user, $code, $acceptRecoveryCode);
    }

    #[TestWith([-2, SecondFactorResult::Refused])]
    #[TestWith([-1, SecondFactorResult::Accepted])]
    #[TestWith([0, SecondFactorResult::Accepted])]
    #[TestWith([1, SecondFactorResult::Accepted])]
    #[TestWith([2, SecondFactorResult::Refused])]
    public function test_the_clock_of_the_phone_may_be_slightly_off(int $steps, SecondFactorResult $expected): void
    {
        $this->assertSame($expected, $this->check($this->appCode(steps: $steps)));
    }

    public function test_a_code_works_once_and_makes_the_older_ones_useless(): void
    {
        $this->assertSame(SecondFactorResult::Accepted, $this->check(' '.chunk_split($this->appCode(), 3, ' ')));
        $this->assertSame(SecondFactorResult::Refused, $this->check($this->appCode()));
        $this->assertSame(SecondFactorResult::Refused, $this->check($this->appCode(steps: -1)));
        $this->assertSame(SecondFactorResult::Accepted, $this->check($this->appCode(steps: 1)));
    }

    public function test_a_recovery_code_works_once_however_it_is_typed(): void
    {
        $this->assertSame(SecondFactorResult::Refused, $this->check(UserFactory::RECOVERY_CODE, acceptRecoveryCode: false));
        $this->assertSame(SecondFactorResult::Accepted, $this->check('AAAA BBBB ccccdddd'));
        $this->assertSame(0, $this->user->refresh()->recoveryCodesLeft());
        $this->assertSame(SecondFactorResult::Refused, $this->check(UserFactory::RECOVERY_CODE));
    }

    public function test_five_wrong_codes_block_every_code_for_fifteen_minutes(): void
    {
        foreach (range(1, 4) as $attempt) {
            $this->assertSame(SecondFactorResult::Refused, $this->check('wrong'));
        }

        // A correct code does not give more tries.
        $this->assertSame(SecondFactorResult::Accepted, $this->check($this->appCode()));
        Notification::assertNothingSent();
        $this->assertSame(SecondFactorResult::Refused, $this->check('wrong'));

        $this->assertSame(SecondFactorResult::Blocked, $this->check($this->appCode(steps: 1)));
        $this->assertSame(SecondFactorResult::Blocked, $this->check(UserFactory::RECOVERY_CODE));
        Notification::assertSentToTimes($this->user, TwoFactorChanged::class, 1);
        Notification::assertSentTo($this->user, fn (TwoFactorChanged $sent): bool => $sent->event === TwoFactorEvent::Blocked);

        $this->travel(VerifySecondFactor::BLOCK_IN_SECONDS + 1)->seconds();
        $this->assertSame(SecondFactorResult::Accepted, $this->check(UserFactory::RECOVERY_CODE));
    }

    public function test_recovery_codes_still_work_when_the_application_key_is_lost(): void
    {
        DB::table('users')->update(['two_factor_secret' => 'unreadable']);

        $this->assertSame(SecondFactorResult::Refused, $this->check($this->appCode()));
        $this->assertSame(SecondFactorResult::Accepted, $this->check(UserFactory::RECOVERY_CODE));
    }

    public function test_an_account_without_it_accepts_no_code(): void
    {
        $this->user = User::factory()->create();

        $this->assertSame(SecondFactorResult::Refused, $this->check($this->appCode()));
        $this->assertSame(SecondFactorResult::Refused, $this->check(''));
    }
}
