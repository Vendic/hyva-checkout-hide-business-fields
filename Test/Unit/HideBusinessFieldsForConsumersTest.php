<?php declare(strict_types=1);
/**
 * @copyright   Copyright (c) Vendic B.V https://vendic.nl/
 */

namespace Vendic\HyvaCheckoutHideBusinessFields\Test\Unit;

use Hyva\Checkout\Model\Form\EntityFieldInterface;
use Hyva\Checkout\Model\Form\EntityFormInterface;
use PHPUnit\Framework\TestCase;
use Vendic\HyvaCheckoutHideBusinessFields\Model\Config;
use Vendic\HyvaCheckoutHideBusinessFields\Model\Form\AddCustomerTypeRadioButtons;
use Vendic\HyvaCheckoutHideBusinessFields\Model\Form\HideBusinessFieldsForConsumers;

class HideBusinessFieldsForConsumersTest extends TestCase
{
    public function testBusinessFieldsAreClearedAfterEveryUpdateOfAConsumerAddress(): void
    {
        $listeners = [];
        $form = $this->createMock(EntityFormInterface::class);
        $form->method('registerModificationListener')->willReturnCallback(
            function (string $name, string $event, callable $listener) use (&$listeners, $form): EntityFormInterface {
                $listeners[$event][$name] = $listener;
                return $form;
            }
        );
        $config = $this->createMock(Config::class);
        $config->method('isEnabled')->willReturn(true);

        (new HideBusinessFieldsForConsumers($config, ['company', 'vat_id']))->apply($form);

        self::assertArrayHasKey('clearBusinessFieldsForConsumersOnUpdate', $listeners['form:updated'] ?? []);
    }

    public function testCompanySyncedAfterTheSwitchToConsumerIsCleared(): void
    {
        [$form, $fields] = $this->form(AddCustomerTypeRadioButtons::TYPE_CONSUMER, 'Late BV', 'NL000099998B57');

        $this->subject()->clearBusinessFieldsForConsumers($form);

        self::assertSame('', $fields['company']->getValue());
        self::assertSame('', $fields['vat_id']->getValue());
    }

    public function testBusinessAddressKeepsItsCompany(): void
    {
        [$form, $fields] = $this->form(AddCustomerTypeRadioButtons::TYPE_BUSINESS, 'Saved BV', 'NL000099998B57');

        $this->subject()->clearBusinessFieldsForConsumers($form);

        self::assertSame('Saved BV', $fields['company']->getValue());
        self::assertSame('NL000099998B57', $fields['vat_id']->getValue());
    }

    private function subject(): HideBusinessFieldsForConsumers
    {
        return new HideBusinessFieldsForConsumers($this->createMock(Config::class), ['company', 'vat_id']);
    }

    private function form(string $customerType, string $company, string $vatId): array
    {
        $fields = [
            AddCustomerTypeRadioButtons::FIELD_NAME => $this->field($customerType),
            'company' => $this->field($company),
            'vat_id' => $this->field($vatId),
        ];
        $form = $this->createMock(EntityFormInterface::class);
        $form->method('getField')->willReturnCallback(fn (string $name) => $fields[$name] ?? null);

        return [$form, $fields];
    }

    private function field(string $value): EntityFieldInterface
    {
        $field = $this->createMock(EntityFieldInterface::class);
        $field->method('getValue')->willReturnCallback(function () use (&$value) {
            return $value;
        });
        $field->method('setValue')->willReturnCallback(function ($newValue) use (&$value, $field) {
            $value = $newValue;
            return $field;
        });

        return $field;
    }
}
