<?php
namespace Tests\Validation;

use HexaGen\Core\I18n\Translator;
use HexaGen\Core\Validation\Validator;
use PHPUnit\Framework\TestCase;

final class ValidatorMessagesTest extends TestCase
{
    protected function tearDown(): void
    {
        Translator::setLocale('en');
    }

    private function errors(array $data, array $rules, array $messages = [], array $attributes = []): array
    {
        $validator = new Validator();
        $validator->validate($data, $rules, $messages, $attributes);
        return $validator->getErrors();
    }

    public function test_messages_are_english_by_default(): void
    {
        $errors = $this->errors(['email' => 'nope', 'age' => '3'], ['name' => 'required', 'email' => 'email', 'age' => 'min:18']);

        $this->assertSame(['The name field is required.'], $errors['name']);
        $this->assertSame(['The email field must be a valid email address.'], $errors['email']);
        $this->assertSame(['The age field must be at least 18.'], $errors['age']);
    }

    public function test_messages_follow_the_locale(): void
    {
        Translator::setLocale('es');
        $errors = $this->errors([], ['name' => 'required'], [], ['name' => 'nombre']);

        $this->assertSame(['El campo nombre es obligatorio.'], $errors['name']);
    }

    public function test_kernel_applies_app_locale(): void
    {
        \HexaGen\Core\Config::set('app.locale', 'es');
        try {
            (new \HexaGen\Core\Kernel())->boot();
            $this->assertSame('es', Translator::getLocale());
        } finally {
            \HexaGen\Core\Config::flush();
        }
    }

    public function test_custom_messages_win(): void
    {
        $errors = $this->errors([], ['name' => 'required'], ['name.required' => 'Tell us your :attribute.']);

        $this->assertSame(['Tell us your name.'], $errors['name']);
    }

    public function test_longer_placeholders_are_not_cut(): void
    {
        $errors = $this->errors(
            ['class' => 'first', 'code' => 'x'],
            ['class' => 'in:economy,business', 'code' => 'required_if:class,first|starts_with:AB,CD'],
        );

        $this->assertSame(['The class field must be one of: economy, business.'], $errors['class']);
        $this->assertSame(['The code field must start with one of: AB, CD.'], $errors['code']);
    }
}
