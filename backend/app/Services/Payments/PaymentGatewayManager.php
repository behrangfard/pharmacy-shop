<?php

namespace App\Services\Payments;

/**
 * دسترسی به درایورهای پرداخت بر اساس `config/payment.php`.
 *
 * افزودن درگاه واقعی = یک کلاس با قرارداد PaymentGateway + یک ردیف در
 * `payment.gateways`. هیچ جای دیگری از کد لازم نیست تغییر کند.
 */
class PaymentGatewayManager
{
    /** @var array<string, PaymentGateway> */
    private array $instances = [];

    /**
     * همهٔ درایورهای ثبت‌شده (فعال و غیرفعال).
     *
     * @return array<string, PaymentGateway>
     */
    public function all(): array
    {
        $gateways = [];

        foreach ((array) config('payment.gateways', []) as $key => $settings) {
            $class = $settings['driver'] ?? null;

            if (! is_string($class) || ! class_exists($class)) {
                continue;
            }

            $gateways[(string) $key] = $this->instances[(string) $key]
                ??= new $class();
        }

        return $gateways;
    }

    /** درایور با کلید مشخص؛ بدون کلید، درایور پیش‌فرض `payment.gateway`. */
    public function resolve(?string $key = null): ?PaymentGateway
    {
        $key = $key !== null && $key !== ''
            ? $key
            : (string) config('payment.gateway', '');

        return $this->all()[$key] ?? null;
    }

    /**
     * درایوری که باید استفاده شود: پیش‌فرض اگر فعال باشد، وگرنه اولین فعال.
     * اگر هیچ درگاهی فعال نباشد null برمی‌گردد (یعنی پرداخت آنلاین خاموش است).
     *
     * @param  string|null  $requested  کلید درخواستی مشتری (مثلاً از بدنهٔ درخواست)
     */
    public function active(?string $requested = null): ?PaymentGateway
    {
        if ($requested !== null && $requested !== '') {
            $gateway = $this->resolve($requested);

            return $gateway !== null && $gateway->isEnabled() ? $gateway : null;
        }

        $default = $this->resolve();

        if ($default !== null && $default->isEnabled()) {
            return $default;
        }

        foreach ($this->all() as $gateway) {
            if ($gateway->isEnabled()) {
                return $gateway;
            }
        }

        return null;
    }

    /** آیا دست‌کم یک روش پرداخت آنلاین روی این نصب فعال است؟ */
    public function onlineEnabled(): bool
    {
        return $this->active() !== null;
    }

    /**
     * گزینه‌های قابل نمایش به مشتری.
     *
     * @return array<int, array{key: string, label: string}>
     */
    public function enabledOptions(): array
    {
        $options = [];

        foreach ($this->all() as $key => $gateway) {
            if ($gateway->isEnabled()) {
                $options[] = ['key' => $key, 'label' => $gateway->label()];
            }
        }

        return $options;
    }
}
