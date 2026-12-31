<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\SecureByDesign\Step04\ReadOnce\Normal\PlainPassword as NormalPassword;
use App\SecureByDesign\Step04\ReadOnce\Normal\PasswordHashService as NormalHashService;
use App\SecureByDesign\Step04\ReadOnce\Restricted\PlainPassword as RestrictedPassword;
use App\SecureByDesign\Step04\ReadOnce\Restricted\PasswordHashService as RestrictedHashService;
use Illuminate\Support\Facades\Hash;
use InvalidArgumentException;
use LogicException;
use ReflectionProperty;
use Error;
use Tests\TestCase;

class Step04ReadOnceTest extends TestCase
{
    private const PASSWORD = 'SamplePassword123!';

    public function test_normal_password_can_be_read_multiple_times(): void
    {
        $password = new NormalPassword(self::PASSWORD);

        $this->assertSame(self::PASSWORD, $password->value());
        $this->assertSame(self::PASSWORD, $password->value());
        $this->assertSame(self::PASSWORD, $password->value());
    }

    public function test_normal_password_can_be_hashed_multiple_times(): void
    {
        $password = new NormalPassword(self::PASSWORD);
        $service = new NormalHashService();

        $first = $service->hash($password);
        $second = $service->hash($password);

        $this->assertTrue(Hash::check(self::PASSWORD, $first));
        $this->assertTrue(Hash::check(self::PASSWORD, $second));
    }

    public function test_restricted_password_can_only_be_consumed_once(): void
    {
        $password = new RestrictedPassword(self::PASSWORD);

        $this->assertSame(
            self::PASSWORD,
            $password->consume()
        );

        $this->expectException(LogicException::class);
        $this->expectExceptionMessage(
            'Password has already been consumed'
        );

        $password->consume();
    }

    public function test_restricted_password_can_be_hashed_once(): void
    {
        $password = new RestrictedPassword(self::PASSWORD);
        $service = new RestrictedHashService();

        $hashed = $service->hash($password);

        $this->assertTrue(
            Hash::check(self::PASSWORD, $hashed)
        );

        $this->expectException(LogicException::class);

        $service->hash($password);
    }

    public function test_consumed_password_cannot_be_reinitialized(): void
    {
        $password = new RestrictedPassword(self::PASSWORD);

        $password->consume();

        try {
            $password->__construct('AnotherPassword456!');

            $this->fail('Password was reinitialized');
        } catch (LogicException $e) {
            $this->assertSame(
                'Password is already initialized',
                $e->getMessage()
            );
        }

        $this->expectException(LogicException::class);

        $password->consume();
    }

    public function test_normal_password_can_be_cloned(): void
    {
        $original = new NormalPassword(self::PASSWORD);

        $copied = clone $original;

        $this->assertNotSame($original, $copied);
        $this->assertSame(
            $original->value(),
            $copied->value()
        );
    }

    public function test_restricted_password_cannot_be_cloned(): void
    {
        $password = new RestrictedPassword(self::PASSWORD);

        $this->expectException(Error::class);

        $copied = clone $password;
    }

    public function test_shared_reference_cannot_consume_twice(): void
    {
        $password = new RestrictedPassword(self::PASSWORD);

        $shared = $password;

        $this->assertSame($password, $shared);

        $password->consume();

        $this->expectException(LogicException::class);

        $shared->consume();
    }

    public function test_normal_password_can_be_serialized(): void
    {
        $password = new NormalPassword(self::PASSWORD);

        $serialized = serialize($password);

        $this->assertStringContainsString(
            self::PASSWORD,
            $serialized
        );

        $restored = unserialize($serialized);

        $this->assertSame(
            self::PASSWORD,
            $restored->value()
        );
    }

    public function test_restricted_password_cannot_be_serialized(): void
    {
        $password = new RestrictedPassword(self::PASSWORD);

        $this->expectException(LogicException::class);
        $this->expectExceptionMessage(
            'Password serialization is prohibited'
        );

        serialize($password);
    }

    public function test_restricted_password_cannot_be_unserialized(): void
    {
        $class = RestrictedPassword::class;

        $payload = sprintf(
            'O:%d:"%s":0:{}',
            strlen($class),
            $class
        );

        $this->expectException(LogicException::class);
        $this->expectExceptionMessage(
            'Password unserialization is prohibited'
        );

        unserialize($payload);
    }

    public function test_debug_output_is_redacted(): void
    {
        $normal = new NormalPassword(self::PASSWORD);
        $restricted = new RestrictedPassword(self::PASSWORD);

        ob_start();
        var_dump($normal);
        $normalOutput = ob_get_clean();

        ob_start();
        var_dump($restricted);
        $restrictedOutput = ob_get_clean();

        $this->assertStringContainsString(
            self::PASSWORD,
            $normalOutput
        );

        $this->assertStringNotContainsString(
            self::PASSWORD,
            $restrictedOutput
        );

        $this->assertStringContainsString(
            '[REDACTED]',
            $restrictedOutput
        );
    }

    public function test_consumed_value_can_still_be_copied(): void
    {
        $password = new RestrictedPassword(self::PASSWORD);

        $raw = $password->consume();

        $copied = $raw;

        $this->assertSame(self::PASSWORD, $raw);
        $this->assertSame(self::PASSWORD, $copied);

        $recreated = new RestrictedPassword($raw);

        $this->assertSame(
            self::PASSWORD,
            $recreated->consume()
        );
    }

    public function test_reflection_can_bypass_read_once(): void
    {
        $password = new RestrictedPassword(self::PASSWORD);

        $reflection = new ReflectionProperty(
            RestrictedPassword::class,
            'value'
        );

        $this->assertSame(
            self::PASSWORD,
            $reflection->getValue($password)
        );

        $this->assertSame(
            self::PASSWORD,
            $password->consume()
        );

        $this->assertNull(
            $reflection->getValue($password)
        );
    }

    public function test_empty_password_is_rejected(): void
    {
        $this->expectException(InvalidArgumentException::class);

        new RestrictedPassword('');
    }
}